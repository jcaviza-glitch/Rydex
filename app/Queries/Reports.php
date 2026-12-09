<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Reservation;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Printable reports over a date range (inclusive). Grouping by day happens in PHP for MySQL/SQLite parity;
 * the range is capped at a year by the request.
 */
class Reports
{
    /**
     * Money in and out per day, by method, for days with any activity.
     *
     * @return array{days: list<array<string, float|string>>, totals: array<string, float>}
     */
    public function revenue(CarbonInterface $from, CarbonInterface $to): array
    {
        $payments = Payment::whereDate('paid_at', '>=', $from->toDateString())
            ->whereDate('paid_at', '<=', $to->toDateString())
            ->get(['amount', 'method', 'paid_at']);

        $refunds = Refund::whereDate('refunded_at', '>=', $from->toDateString())
            ->whereDate('refunded_at', '<=', $to->toDateString())
            ->get(['amount', 'refunded_at']);

        $methods = array_map(fn (PaymentMethod $m) => $m->value, PaymentMethod::cases());
        $blank = array_fill_keys([...$methods, 'refunds'], 0.0);
        $byDay = [];

        foreach ($payments as $payment) {
            $day = Carbon::parse($payment->paid_at)->toDateString();
            $byDay[$day] ??= $blank;
            $byDay[$day][$payment->method->value] += (float) $payment->amount;
        }

        foreach ($refunds as $refund) {
            $day = Carbon::parse($refund->refunded_at)->toDateString();
            $byDay[$day] ??= $blank;
            $byDay[$day]['refunds'] += (float) $refund->amount;
        }

        ksort($byDay);

        $days = [];
        foreach ($byDay as $date => $amounts) {
            $received = array_sum(array_intersect_key($amounts, array_flip($methods)));
            $days[] = ['date' => $date] + array_map(fn ($v) => round($v, 2), $amounts) + ['net' => round($received - $amounts['refunds'], 2)];
        }

        $totals = [];
        foreach ([...$methods, 'refunds'] as $key) {
            $totals[$key] = round(array_sum(array_column($days, $key)), 2);
        }
        $totals['net'] = round(array_sum(array_column($days, 'net')), 2);
        $totals['received'] = round(array_sum(array_intersect_key($totals, array_flip($methods))), 2);

        return ['days' => $days, 'totals' => $totals];
    }

    /**
     * Reservations starting in the range. Cancelled bookings and no-shows are listed but not counted as rentals.
     *
     * @return array{reservations: Collection<int, Reservation>, totals: array<string, float|int>}
     */
    public function rentals(CarbonInterface $from, CarbonInterface $to): array
    {
        $reservations = Reservation::with(['customer', 'motorcycle'])
            ->withSum('payments', 'amount')
            ->withSum('refunds', 'amount')
            ->whereDate('start_date', '>=', $from->toDateString())
            ->whereDate('start_date', '<=', $to->toDateString())
            ->orderBy('start_date')
            ->orderBy('id')
            ->get();

        $didNotGoAhead = [ReservationStatus::Cancelled, ReservationStatus::NoShow];
        $rentals = $reservations->reject(fn (Reservation $r) => in_array($r->status, $didNotGoAhead, true));

        return [
            'reservations' => $reservations,
            'totals' => [
                'rentals' => $rentals->count(),
                'days' => (int) $rentals->sum('rental_days'),
                'charged' => round((float) $rentals->sum(fn (Reservation $r) => (float) $r->total_amount), 2),
                'collected' => round((float) $reservations->sum(fn (Reservation $r) => $r->paidAmount()), 2),
                'cancelled' => $reservations->count() - $rentals->count(),
            ],
        ];
    }
}
