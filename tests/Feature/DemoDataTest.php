<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\LicenceStatus;
use App\Enums\MotorcycleStatus;
use App\Enums\ReservationStatus;
use App\Models\Customer;
use App\Models\MaintenanceLog;
use App\Models\Motorcycle;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Reservation;
use App\Models\User;
use App\Queries\DashboardMetrics;
use App\Services\ReservationService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use RuntimeException;
use Tests\TestCase;

/**
 * The demo data must look real and hold together: the same rules the app enforces must hold in the seed.
 */
class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_fleet_and_customers_match_the_brief(): void
    {
        $this->assertSame(15, Motorcycle::count());
        $this->assertSame(2, Motorcycle::where('status', MotorcycleStatus::Maintenance)->count());
        $this->assertSame(1, Motorcycle::where('status', MotorcycleStatus::Retired)->count());

        $this->assertSame(30, Customer::count());
        $statuses = Customer::all()->map(fn (Customer $c) => $c->licenceStatus());
        $this->assertSame(3, $statuses->filter(fn ($s) => $s === LicenceStatus::Expired)->count());
        $this->assertSame(3, $statuses->filter(fn ($s) => $s === LicenceStatus::Expiring)->count());
    }

    public function test_today_has_every_situation_staff_need_to_practise(): void
    {
        $metrics = app(DashboardMetrics::class);

        $this->assertSame(1, $metrics->overdue()->count());
        $this->assertSame(1, $metrics->returnsToday()->count());
        $this->assertSame(2, $metrics->pickUpsToday()->count());
        $this->assertSame(4, $metrics->pendingCount());
        $this->assertGreaterThanOrEqual(3, Reservation::where('status', ReservationStatus::Confirmed)->whereDate('start_date', '>', today())->count());
        $this->assertGreaterThanOrEqual(2, Reservation::where('status', ReservationStatus::Cancelled)->count());
        $this->assertGreaterThanOrEqual(2, Reservation::where('status', ReservationStatus::NoShow)->count());
        $this->assertGreaterThanOrEqual(1, Refund::count());
        $this->assertGreaterThanOrEqual(3, Reservation::where('late_days', '>', 0)->count());

        // One booking starting yesterday was never picked up: it can be marked as a no-show.
        $this->assertSame(1, Reservation::where('status', ReservationStatus::Confirmed)->whereDate('start_date', '<', today())->count());
    }

    public function test_history_covers_about_six_months_with_payments(): void
    {
        $completed = Reservation::where('status', ReservationStatus::Completed)->get();

        $this->assertGreaterThan(100, $completed->count());
        $this->assertTrue($completed->min('start_date')->lte(today()->subMonths(5)));
        $this->assertGreaterThan(0, (float) Payment::whereDate('paid_at', '>=', today()->startOfMonth())->sum('amount'));
        $this->assertGreaterThan(0, MaintenanceLog::whereNotNull('completed_on')->count());
    }

    public function test_no_motorcycle_is_double_booked(): void
    {
        $blocking = Reservation::blocking()->get()->groupBy('motorcycle_id');

        foreach ($blocking as $bookings) {
            $sorted = $bookings->sortBy('start_date')->values();
            for ($i = 1; $i < $sorted->count(); $i++) {
                $this->assertTrue(
                    $sorted[$i]->start_date->gt($sorted[$i - 1]->end_date),
                    "{$sorted[$i]->code} overlaps {$sorted[$i - 1]->code}",
                );
            }
        }

        // Past rentals on the same bike never overlap either.
        foreach (Reservation::whereIn('status', [ReservationStatus::Completed, ReservationStatus::Ongoing])->get()->groupBy('motorcycle_id') as $rentals) {
            $sorted = $rentals->sortBy('start_date')->values();
            for ($i = 1; $i < $sorted->count(); $i++) {
                $previousBack = $sorted[$i - 1]->returned_at?->copy()->startOfDay() ?? $sorted[$i - 1]->end_date;
                $this->assertTrue($sorted[$i]->start_date->gt($previousBack), "{$sorted[$i]->code} starts before the bike was back");
            }
        }
    }

    public function test_money_adds_up(): void
    {
        foreach (Reservation::withSum('payments', 'amount')->withSum('refunds', 'amount')->get() as $r) {
            $this->assertSame($r->rental_days, (int) $r->start_date->diffInDays($r->end_date) + 1, $r->code);
            $this->assertEqualsWithDelta((float) $r->base_amount, $r->rental_days * (float) $r->daily_rate, 0.001, $r->code);
            $this->assertEqualsWithDelta((float) $r->total_amount, (float) $r->base_amount + (float) $r->late_fee + (float) $r->damage_fee, 0.001, $r->code);
            $this->assertEqualsWithDelta((float) $r->late_fee, $r->late_days * (float) $r->daily_rate, 0.001, $r->code);
            $this->assertLessThanOrEqual((float) $r->total_amount + 0.001, $r->receivedAmount(), "{$r->code} is overpaid");
            $this->assertGreaterThanOrEqual(0, $r->paidAmount(), "{$r->code} refunded more than paid");
            if ($r->status === ReservationStatus::Completed) {
                $this->assertGreaterThanOrEqual($r->odometer_out, $r->odometer_in, $r->code);
            }
        }
    }

    public function test_maintenance_state_matches_the_logs(): void
    {
        foreach (Motorcycle::all() as $bike) {
            $open = $bike->maintenanceLogs()->open()->count();
            $this->assertSame($bike->status === MotorcycleStatus::Maintenance ? 1 : 0, $open, $bike->plate_number);
        }
    }

    public function test_the_expired_licence_pick_up_is_refused_at_check_out(): void
    {
        $blocked = app(DashboardMetrics::class)->pickUpsToday()
            ->first(fn (Reservation $r) => $r->customer->license_expiry->lt($r->end_date));

        $this->assertNotNull($blocked, 'one pick-up today should fail the licence check');
        $this->expectExceptionMessageMatches('/licence expires on .* before the return date/');
        app(ReservationService::class)->checkOut($blocked, 1000, User::first());
    }

    public function test_nothing_is_dated_in_the_future_that_should_not_be(): void
    {
        $this->assertSame(0, Reservation::where('created_at', '>', now())->count());
        $this->assertSame(0, Payment::where('paid_at', '>', now())->count());
        $this->assertSame(0, Refund::where('refunded_at', '>', now())->count());
        $this->assertSame(0, Reservation::where('returned_at', '>', now())->count());
    }

    public function test_events_happen_in_order(): void
    {
        foreach (Reservation::with('refunds')->whereIn('status', [ReservationStatus::Cancelled, ReservationStatus::NoShow])->get() as $r) {
            $this->assertTrue($r->updated_at->gt($r->created_at), "{$r->code} is cancelled the moment it was booked");
            foreach ($r->refunds as $refund) {
                $this->assertTrue($refund->refunded_at->gte($r->updated_at), "{$r->code} was refunded before it was cancelled");
            }
        }
    }

    public function test_seeding_again_gives_the_same_amount_of_data(): void
    {
        $before = [Motorcycle::count(), Customer::count(), Reservation::count(), Payment::count()];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($before, [Motorcycle::count(), Customer::count(), Reservation::count(), Payment::count()]);
    }

    public function test_demo_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        $this->app->make(DemoSeeder::class)->setContainer($this->app)->__invoke();
    }
}
