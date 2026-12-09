<?php

declare(strict_types=1);

namespace Tests\Feature\Dashboard;

use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Models\Motorcycle;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Reservation;
use App\Models\User;
use App\Queries\DashboardMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardMetricsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-04 10:00:00');
    }

    private function metrics(): DashboardMetrics
    {
        return app(DashboardMetrics::class);
    }

    public function test_fleet_counts_split_available_on_rent_and_maintenance(): void
    {
        $bikes = Motorcycle::factory()->count(5)->create();
        Motorcycle::factory()->maintenance()->create();
        Motorcycle::factory()->retired()->create();
        Reservation::factory()->ongoing()->for($bikes[0])->create(['start_date' => '2026-12-03', 'end_date' => '2026-12-06']);
        Reservation::factory()->for($bikes[1])->create(['start_date' => '2026-12-10', 'end_date' => '2026-12-11']);

        $this->assertSame(['available' => 4, 'on_rent' => 1, 'maintenance' => 1], $this->metrics()->fleet());
    }

    public function test_todays_work_counts_and_lists(): void
    {
        $pickUp = Reservation::factory()->create(['start_date' => '2026-12-04', 'end_date' => '2026-12-05']);
        Reservation::factory()->create(['start_date' => '2026-12-05', 'end_date' => '2026-12-06']);
        $returning = Reservation::factory()->ongoing()->create(['start_date' => '2026-12-02', 'end_date' => '2026-12-04']);
        $overdue = Reservation::factory()->ongoing()->create(['start_date' => '2026-11-28', 'end_date' => '2026-12-01']);
        $pending = Reservation::factory()->pending()->create(['start_date' => '2026-12-20', 'end_date' => '2026-12-21']);

        $metrics = $this->metrics();

        $this->assertEquals([$pickUp->id], $metrics->pickUpsToday()->pluck('id')->all());
        $this->assertEquals([$returning->id], $metrics->returnsToday()->pluck('id')->all());
        $this->assertEquals([$overdue->id], $metrics->overdue()->pluck('id')->all());
        $this->assertEquals([$pending->id], $metrics->pendingOnline()->pluck('id')->all());
        $this->assertSame(1, $metrics->pendingCount());
    }

    public function test_revenue_this_month_is_payments_minus_refunds(): void
    {
        Payment::factory()->create(['amount' => 1500, 'paid_at' => '2026-12-01 09:00']);
        Payment::factory()->create(['amount' => 700, 'paid_at' => '2026-12-04 08:00']);
        Payment::factory()->create(['amount' => 9999, 'paid_at' => '2026-11-30 23:00']);
        Refund::factory()->create(['amount' => 200, 'refunded_at' => '2026-12-03 10:00']);

        $this->assertSame(2000.0, $this->metrics()->revenueThisMonth());
    }

    public function test_monthly_revenue_covers_twelve_months_ending_this_month(): void
    {
        Payment::factory()->create(['amount' => 1000, 'paid_at' => '2026-12-02 10:00']);
        Payment::factory()->create(['amount' => 400, 'paid_at' => '2026-10-15 10:00']);
        Payment::factory()->create(['amount' => 300, 'paid_at' => '2026-10-20 10:00']);
        Payment::factory()->create(['amount' => 5000, 'paid_at' => '2025-12-31 10:00']);
        Refund::factory()->create(['amount' => 100, 'refunded_at' => '2026-10-21 10:00']);

        $months = $this->metrics()->monthlyRevenue();

        $this->assertCount(12, $months);
        $this->assertSame('Jan 2026', $months[0]['label']);
        $this->assertSame('Dec 2026', $months[11]['label']);
        $this->assertSame(1000.0, $months[11]['value']);
        $this->assertSame(600.0, $months[9]['value']);
        $this->assertSame(0.0, $months[0]['value']);
    }

    public function test_reservations_by_status_this_year(): void
    {
        Reservation::factory()->count(2)->pending()->create(['start_date' => '2026-12-20', 'end_date' => '2026-12-21']);
        Reservation::factory()->completed()->create(['start_date' => '2026-06-01', 'end_date' => '2026-06-02']);
        Reservation::factory()->completed()->create(['start_date' => '2025-06-01', 'end_date' => '2025-06-02']);
        Reservation::factory()->cancelled()->create(['start_date' => '2026-07-01', 'end_date' => '2026-07-01']);

        $byStatus = $this->metrics()->reservationsByStatus();

        $this->assertSame(2, $byStatus[ReservationStatus::Pending->value]);
        $this->assertSame(1, $byStatus[ReservationStatus::Completed->value]);
        $this->assertSame(1, $byStatus[ReservationStatus::Cancelled->value]);
        $this->assertSame(0, $byStatus[ReservationStatus::Ongoing->value]);
    }

    public function test_top_motorcycles_by_rental_days_this_year(): void
    {
        [$a, $b, $c] = Motorcycle::factory()->count(3)->create()->all();
        Reservation::factory()->completed()->for($a)->create(['start_date' => '2026-03-01', 'end_date' => '2026-03-05']); // 5 days
        Reservation::factory()->completed()->for($b)->create(['start_date' => '2026-04-01', 'end_date' => '2026-04-02']); // 2
        Reservation::factory()->completed()->for($b)->create(['start_date' => '2026-05-01', 'end_date' => '2026-05-07']); // 7
        Reservation::factory()->cancelled()->for($c)->create(['start_date' => '2026-12-10', 'end_date' => '2026-12-30']); // ignored
        Reservation::factory()->completed()->for($c)->create(['start_date' => '2025-05-01', 'end_date' => '2025-05-20']); // last year

        $top = $this->metrics()->topMotorcycles();

        $this->assertSame([$b->id, $a->id], array_column($top, 'id'));
        $this->assertSame([9, 5], array_column($top, 'days'));
    }

    public function test_fleet_utilisation_per_day_for_the_last_30_days(): void
    {
        [$a, $b] = Motorcycle::factory()->count(2)->create()->all();
        Motorcycle::factory()->retired()->create();
        // Out 1–3 Dec and returned on the 3rd.
        Reservation::factory()->completed()->for($a)->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-03']);
        // Out since 3 Dec, still on rent.
        Reservation::factory()->ongoing()->for($b)->create(['start_date' => '2026-12-03', 'end_date' => '2026-12-08']);

        $days = collect($this->metrics()->utilisation())->keyBy('date');

        $this->assertCount(30, $days);
        $this->assertSame(0.0, $days['2026-11-30']['percent']);
        $this->assertSame(50.0, $days['2026-12-01']['percent']);
        $this->assertSame(100.0, $days['2026-12-03']['percent']);
        $this->assertSame(50.0, $days['2026-12-04']['percent']);
    }

    public function test_dashboard_page_shows_the_numbers(): void
    {
        Motorcycle::factory()->count(3)->create();
        Reservation::factory()->ongoing()->create(['start_date' => '2026-11-28', 'end_date' => '2026-12-01']);
        Payment::factory()->create(['amount' => 2500, 'method' => PaymentMethod::Cash, 'paid_at' => '2026-12-02 10:00']);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Available now')
            ->assertSee('Overdue')
            ->assertSee('₱2,500.00')
            ->assertSee('Monthly revenue')
            ->assertSee('Fleet utilisation')
            ->assertDontSee('No motorcycles yet');
    }
}
