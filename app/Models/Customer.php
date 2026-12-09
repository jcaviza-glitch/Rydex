<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LicenceStatus;
use App\Support\PhoneNumber;
use Carbon\CarbonInterface;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['full_name', 'phone', 'email', 'address', 'license_number', 'license_expiry', 'notes'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'license_expiry' => 'date',
        ];
    }

    /** @return HasMany<Reservation, $this> */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * Status of the licence on a given day (today by default).
     */
    public function licenceStatus(?CarbonInterface $on = null): LicenceStatus
    {
        $on = ($on ?? today())->copy()->startOfDay();

        return match (true) {
            $this->license_expiry->lt($on) => LicenceStatus::Expired,
            $this->license_expiry->lte($on->copy()->addDays(LicenceStatus::WARNING_DAYS)) => LicenceStatus::Expiring,
            default => LicenceStatus::Valid,
        };
    }

    /**
     * "0917 123 4567" for an 11-digit mobile number; anything else as stored.
     */
    public function formattedPhone(): string
    {
        return PhoneNumber::format($this->phone);
    }

    /**
     * What the booking form's customer picker needs to show and check.
     *
     * @return array<string, mixed>
     */
    public function toPickerArray(): array
    {
        $licence = $this->licenceStatus();

        return [
            'id' => $this->id,
            'name' => $this->full_name,
            'phone' => $this->formattedPhone(),
            'licence' => $this->license_number,
            'expiry' => $this->license_expiry->toDateString(),
            'expiryLabel' => $this->license_expiry->format('j M Y'),
            'licenceStatus' => $licence->label(),
            'licenceTone' => $licence->tone(),
        ];
    }

    /**
     * "Expires in 10 days", "Expires today", "This licence expired on 20 Nov 2026".
     */
    public function licenceExpiryNote(): string
    {
        $days = (int) today()->diffInDays($this->license_expiry, false);

        return match (true) {
            $days < 0 => 'This licence expired on '.$this->license_expiry->format('j M Y').'.',
            $days === 0 => 'Expires today.',
            $days === 1 => 'Expires tomorrow.',
            $days <= LicenceStatus::WARNING_DAYS => "Expires in {$days} days.",
            default => 'Valid until '.$this->license_expiry->format('j M Y').'.',
        };
    }

    /**
     * The customer list: search and licence status from the query string, sorted by name.
     *
     * @param  Builder<self>  $query
     * @param  array{q?: ?string, licence?: ?string}  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query->search($filters['q'] ?? null)
            ->licence($filters['licence'] ?? null)
            ->orderBy('full_name');
    }

    /**
     * Name, phone (spaces and dashes ignored) or licence number contains the term.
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

        $digits = preg_replace('/[\s\-]/', '', $term);

        $query->where(function (Builder $query) use ($term, $digits) {
            $query->whereLike('full_name', "%{$term}%")
                ->orWhereLike('phone', "%{$digits}%")
                ->orWhereLike('license_number', "%{$term}%");
        });
    }

    /**
     * Filter by licence status as of today.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function licence(Builder $query, LicenceStatus|string|null $status): void
    {
        $status = is_string($status) ? LicenceStatus::tryFrom($status) : $status;
        $today = today()->toDateString();
        $warningEnd = today()->addDays(LicenceStatus::WARNING_DAYS)->toDateString();

        match ($status) {
            LicenceStatus::Expired => $query->whereDate('license_expiry', '<', $today),
            LicenceStatus::Expiring => $query->whereDate('license_expiry', '>=', $today)->whereDate('license_expiry', '<=', $warningEnd),
            LicenceStatus::Valid => $query->whereDate('license_expiry', '>', $warningEnd),
            null => null,
        };
    }
}
