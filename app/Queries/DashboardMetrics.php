<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\MotorcycleStatus;
use App\Enums\ReservationStatus;
use App\Models\Motorcycle;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Reservation;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Every number on the dashboard. Grouping by month or day is done in PHP so the same code runs on MySQL and
 * SQLite without raw date functions; the volumes of a single rental shop make that cheap.
 */
class DashboardMetrics
{
    /** Rows shown in each dashboard list before "View all". */
    public const LIST_LIMIT = 6;

    /**
     * @return array{available: int, on_rent: int, maintenance: int}
     */
    public function fleet(): array
    {
        $onRent = fn (Builder $q) => $q->where('status', ReservationStatus::Ongoing);

        return [
            'available' => Motorcycle::where('status', MotorcycleStatus::Available)->whereDoesntHave('reservations', $onRent)->count(),
            'on_rent' => Motorcycle::whereHas('reservations', $onRent)->count(),
            'maintenance' => Motorcycle::where('status', MotorcycleStatus::Maintenance)->count(),
        ];
    }

    /**
     * Confirmed bookings starting today, waiting to be checked out.
     *
     * @return Collection<int, Reservation>
     */
    public function pickUpsToday(): Collection
    {
        return Reservation::with(['customer', 'motorcycle'])
            ->where('status', ReservationStatus::Confirmed)
            ->whereDate('start_date', today()->toDateString())
            ->orderBy('id')
            ->get();
    }

    /**
     * Rentals due back today.
     *
     * @return Collection<int, Reservation>
     */
    public function returnsToday(): Collection
    {
        return Reservation::with(['customer', 'motorcycle'])
            ->where('status', ReservationStatus::Ongoing)
            ->whereDate('end_date', today()->toDateString())
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, Reservation>
     */
    public function overdue(): Collection
    {
        return Reservation::with(['customer', 'motorcycle'])->overdue()->orderBy('end_date')->get();
    }

    /**
     * Oldest requests first: they have waited longest for a call back.
     *
     * @return Collection<int, Reservation>
     */
    public function pendingOnline(): Collection
    {
        return Reservation::with(['customer', 'motorcycle'])
            ->where('status', ReservationStatus::Pending)
            ->orderBy('created_at')
            ->limit(self::LIST_LIMIT)
            ->get();
    }

    public function pendingCount(): int
    {
        return Reservation::where('status', ReservationStatus::Pending)->count();
    }

    /**
     * Payments received this month minus refunds given this month.
     */
    public function revenueThisMonth(): float
    {
        return $this->netRevenue(today()->startOfMonth(), today()->endOfMonth());
    }

    /**
     * Net revenue per month for the last 12 months, oldest first.
     *
     * @return list<array{key: string, label: string, value: float}>
     */
    public function monthlyRevenue(): array
    {
        $first = today()->startOfMonth()->subMonths(11);

        $payments = $this->sumByKey(Payment::whereDate('paid_at', '>=', $first->toDateString())->get(['amount', 'paid_at']), 'paid_at', 'Y-m');
        $refunds = $this->sumByKey(Refund::whereDate('refunded_at', '>=', $first->toDateString())->get(['amount', 'refunded_at']), 'refunded_at', 'Y-m');

        $months = [];
        for ($month = $first->copy(); $month->lte(today()); $month->addMonth()) {
            $key = $month->format('Y-m');
            $months[] = [
                'key' => $key,
                'label' => $month->format('M Y'),
                'value' => round(($payments[$key] ?? 0) - ($refunds[$key] ?? 0), 2),
            ];
        }

        return $months;
    }

    /**
     * Reservations starting this year, counted per status (every status present, zero when none).
     *
     * @return array<string, int>
     */
    public function reservationsByStatus(): array
    {
        $counts = [];

        foreach (ReservationStatus::cases() as $status) {
            $counts[$status->value] = Reservation::where('status', $status)
                ->whereYear('start_date', today()->year)
                ->count();
        }

        return $counts;
    }

    /**
     * The five motorcycles with the most rental days this year (on rent or completed rentals).
     *
     * @return list<array{id: int, name: string, plate: string, days: int}>
     */
    public function topMotorcycles(int $limit = 5): array
    {
        return Motorcycle::query()
            ->withSum(['reservations as rental_days_this_year' => fn (Builder $q) => $q
                ->whereIn('status', [ReservationStatus::Ongoing, ReservationStatus::Completed])
                ->whereYear('start_date', today()->year)], 'rental_days')
            ->orderByDesc('rental_days_this_year')
            ->orderBy('plate_number')
            ->limit($limit)
            ->get()
            ->filter(fn (Motorcycle $m) => (int) $m->rental_days_this_year > 0)
            ->map(fn (Motorcycle $m) => [
                'id' => $m->id,
                'name' => $m->name(),
                'plate' => $m->plate_number,
                'days' => (int) $m->rental_days_this_year,
            ])
            ->values()
            ->all();
    }

    /**
     * Share of the active fleet (everything not retired) out on rent each day of the last 30 days.
     * A bike counts from its check-out day to its return day, or to today while still out.
     *
     * @return list<array{date: string, label: string, on_rent: int, percent: float}>
     */
    public function utilisation(int $days = 30): array
    {
        $from = today()->subDays($days - 1);
        $fleetSize = Motorcycle::where('status', '!=', MotorcycleStatus::Retired)->count();

        $rentals = Reservation::query()
            ->whereIn('status', [ReservationStatus::Ongoing, ReservationStatus::Completed])
            ->whereDate('start_date', '<=', today()->toDateString())
            ->where(fn (Builder $q) => $q
                ->where('status', ReservationStatus::Ongoing)
                ->orWhereDate('returned_at', '>=', $from->toDateString()))
            ->get(['motorcycle_id', 'status', 'start_date', 'checked_out_at', 'returned_at'])
            ->map(fn (Reservation $r) => [
                'bike' => $r->motorcycle_id,
                'from' => ($r->checked_out_at ?? $r->start_date)->toDateString(),
                'to' => $r->status === ReservationStatus::Ongoing ? today()->toDateString() : $r->returned_at->toDateString(),
            ]);

        $series = [];
        for ($day = $from->copy(); $day->lte(today()); $day->addDay()) {
            $date = $day->toDateString();
            $onRent = $rentals->filter(fn ($r) => $r['from'] <= $date && $r['to'] >= $date)->pluck('bike')->unique()->count();

            $series[] = [
                'date' => $date,
                'label' => $day->format('j M'),
                'on_rent' => $onRent,
                'percent' => $fleetSize > 0 ? round($onRent / $fleetSize * 100, 1) : 0.0,
            ];
        }

        return $series;
    }

    // Helpers

    private function netRevenue(CarbonInterface $from, CarbonInterface $to): float
    {
        $received = (float) Payment::whereDate('paid_at', '>=', $from->toDateString())->whereDate('paid_at', '<=', $to->toDateString())->sum('amount');
        $refunded = (float) Refund::whereDate('refunded_at', '>=', $from->toDateString())->whereDate('refunded_at', '<=', $to->toDateString())->sum('amount');

        return round($received - $refunded, 2);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Model>  $rows
     * @return array<string, float>
     */
    private function sumByKey(\Illuminate\Support\Collection $rows, string $dateColumn, string $format): array
    {
        return $rows
            ->groupBy(fn ($row) => Carbon::parse($row->{$dateColumn})->format($format))
            ->map(fn ($group) => (float) $group->sum('amount'))
            ->all();
    }
}
