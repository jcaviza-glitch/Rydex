<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Support\DateRange;
use Carbon\CarbonInterface;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One record follows a rental from booking to return.
 */
#[Fillable([
    'code', 'customer_id', 'motorcycle_id', 'start_date', 'end_date', 'status', 'source',
    'daily_rate', 'rental_days', 'base_amount',
    'checked_out_at', 'odometer_out', 'returned_at', 'odometer_in', 'return_condition',
    'late_days', 'late_fee', 'damage_fee', 'total_amount', 'cancelled_reason',
    'created_by', 'checked_out_by', 'returned_by',
])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    public const TABS = ['all', 'pending', 'upcoming', 'on_rent', 'overdue', 'completed', 'cancelled'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => ReservationStatus::class,
            'source' => ReservationSource::class,
            'daily_rate' => 'decimal:2',
            'rental_days' => 'integer',
            'base_amount' => 'decimal:2',
            'checked_out_at' => 'datetime',
            'returned_at' => 'datetime',
            'odometer_out' => 'integer',
            'odometer_in' => 'integer',
            'late_days' => 'integer',
            'late_fee' => 'decimal:2',
            'damage_fee' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Motorcycle, $this> */
    public function motorcycle(): BelongsTo
    {
        return $this->belongsTo(Motorcycle::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function checkedOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }

    /** @return BelongsTo<User, $this> */
    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /**
     * Money taken in, before refunds.
     */
    public function receivedAmount(): float
    {
        return $this->sumOf('payments');
    }

    public function refundedAmount(): float
    {
        return $this->sumOf('refunds');
    }

    /**
     * What the customer has paid and kept paid: payments minus refunds. Balance and payment status use this.
     */
    public function paidAmount(): float
    {
        return round($this->receivedAmount() - $this->refundedAmount(), 2);
    }

    /**
     * Sum of a money relation. Uses withSum('<relation>', 'amount') or the loaded relation when present,
     * so lists avoid N+1 queries.
     */
    private function sumOf(string $relation): float
    {
        $key = "{$relation}_sum_amount";

        if (array_key_exists($key, $this->attributes)) {
            return round((float) $this->attributes[$key], 2);
        }

        if ($this->relationLoaded($relation)) {
            return round((float) $this->{$relation}->sum('amount'), 2);
        }

        return round((float) $this->{$relation}()->sum('amount'), 2);
    }

    public function balance(): float
    {
        return round((float) $this->total_amount - $this->paidAmount(), 2);
    }

    public function paymentStatus(): PaymentStatus
    {
        $paid = $this->paidAmount();

        return match (true) {
            $paid <= 0 => PaymentStatus::Unpaid,
            $paid >= (float) $this->total_amount => PaymentStatus::Paid,
            default => PaymentStatus::Partial,
        };
    }

    public function isOverdue(): bool
    {
        return $this->status === ReservationStatus::Ongoing && $this->end_date->lt(today());
    }

    /**
     * Late days and fee if the motorcycle comes back on the given day (today by default).
     *
     * @return array{days: int, fee: float}
     */
    public function lateChargeOn(?CarbonInterface $returnDate = null): array
    {
        $returnDate = ($returnDate ?? today())->copy()->startOfDay();
        $days = max(0, (int) $this->end_date->diffInDays($returnDate, false));
        $fee = round($days * (float) $this->daily_rate * (float) config('rental.late_fee_multiplier'), 2);

        return ['days' => $days, 'fee' => $fee];
    }

    public function period(): string
    {
        return DateRange::format($this->start_date, $this->end_date);
    }

    /**
     * Dates already held on each motorcycle within a window, for availability hints.
     *
     * @param  list<int>  $motorcycleIds
     * @return array<int, list<array{start: string, end: string, label: string}>>
     */
    public static function bookedRanges(array $motorcycleIds, CarbonInterface $from, CarbonInterface $to): array
    {
        return self::query()
            ->whereIn('motorcycle_id', $motorcycleIds)
            ->overlapping($from, $to)
            ->orderBy('start_date')
            ->get(['motorcycle_id', 'start_date', 'end_date'])
            ->groupBy('motorcycle_id')
            ->map(fn ($reservations) => $reservations->map(fn (self $r) => [
                'start' => $r->start_date->toDateString(),
                'end' => $r->end_date->toDateString(),
                'label' => $r->period(),
            ])->values()->all())
            ->all();
    }

    // Scopes

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forMotorcycle(Builder $query, Motorcycle|int $motorcycle): void
    {
        $query->where('motorcycle_id', $motorcycle instanceof Motorcycle ? $motorcycle->id : $motorcycle);
    }

    /**
     * Reservations that hold the motorcycle (pending, confirmed or on rent).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function blocking(Builder $query): void
    {
        $query->whereIn('status', ReservationStatus::blocking());
    }

    /**
     * Blocking reservations whose dates overlap [start, end], both inclusive.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function overlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): void
    {
        $query->blocking()
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString());
    }

    /**
     * Pending or confirmed bookings that have not ended yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->whereIn('status', [ReservationStatus::Pending, ReservationStatus::Confirmed])
            ->whereDate('end_date', '>=', today()->toDateString());
    }

    /**
     * Still in play: on rent (even if overdue) or booked and not yet over. Soonest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->upcoming()->orWhere('status', ReservationStatus::Ongoing))
            ->orderBy('start_date');
    }

    /**
     * Completed rentals, most recent return first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function rentalHistory(Builder $query): void
    {
        $query->where('status', ReservationStatus::Completed)->orderByDesc('returned_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        $query->where('status', ReservationStatus::Ongoing)
            ->whereDate('end_date', '<', today()->toDateString());
    }

    /**
     * Code, customer name or plate contains the term.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term) {
            $query->whereLike('code', "%{$term}%")
                ->orWhereHas('customer', fn (Builder $q) => $q->whereLike('full_name', "%{$term}%"))
                ->orWhereHas('motorcycle', fn (Builder $q) => $q->whereLike('plate_number', "%{$term}%"));
        });
    }

    /**
     * One tab of the reservations list, in the order that suits it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function tab(Builder $query, string $tab): void
    {
        $today = today()->toDateString();

        match ($tab) {
            'pending' => $query->where('status', ReservationStatus::Pending)->orderBy('start_date'),
            'upcoming' => $query->where('status', ReservationStatus::Confirmed)->orderBy('start_date'),
            'on_rent' => $query->where('status', ReservationStatus::Ongoing)->whereDate('end_date', '>=', $today)->orderBy('end_date'),
            'overdue' => $query->overdue()->orderBy('end_date'),
            'completed' => $query->where('status', ReservationStatus::Completed)->orderByDesc('returned_at'),
            'cancelled' => $query->whereIn('status', [ReservationStatus::Cancelled, ReservationStatus::NoShow])->orderByDesc('updated_at'),
            default => $query->orderByDesc('start_date')->orderByDesc('id'),
        };
    }
}
