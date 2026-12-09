<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Reservation;
use App\Models\User;
use App\Queries\Reports;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-04 10:00:00');
    }

    private function seedMoney(): void
    {
        Payment::factory()->create(['amount' => 500, 'method' => PaymentMethod::Cash, 'paid_at' => '2026-12-01 09:00']);
        Payment::factory()->create(['amount' => 300, 'method' => PaymentMethod::GCash, 'paid_at' => '2026-12-01 15:00']);
        Payment::factory()->create(['amount' => 1200, 'method' => PaymentMethod::Card, 'paid_at' => '2026-12-03 11:00']);
        Payment::factory()->create(['amount' => 200, 'method' => PaymentMethod::Cash, 'paid_at' => '2026-12-03 12:00']);
        Payment::factory()->create(['amount' => 9999, 'method' => PaymentMethod::Cash, 'paid_at' => '2026-11-30 12:00']);
        Refund::factory()->create(['amount' => 100, 'method' => PaymentMethod::Cash, 'refunded_at' => '2026-12-03 16:00']);
    }

    public function test_revenue_is_grouped_by_day_and_method_with_totals(): void
    {
        $this->seedMoney();

        $report = app(Reports::class)->revenue(Carbon::parse('2026-12-01'), Carbon::parse('2026-12-04'));

        $this->assertCount(2, $report['days']);
        $this->assertSame(['date' => '2026-12-01', 'cash' => 500.0, 'gcash' => 300.0, 'card' => 0.0, 'refunds' => 0.0, 'net' => 800.0], $report['days'][0]);
        $this->assertSame(['date' => '2026-12-03', 'cash' => 200.0, 'gcash' => 0.0, 'card' => 1200.0, 'refunds' => 100.0, 'net' => 1300.0], $report['days'][1]);
        $this->assertSame(['cash' => 700.0, 'gcash' => 300.0, 'card' => 1200.0, 'refunds' => 100.0, 'net' => 2100.0, 'received' => 2200.0], $report['totals']);
    }

    public function test_rentals_in_range_with_totals(): void
    {
        $ana = Customer::factory()->create(['full_name' => 'Ana Reyes']);
        $done = Reservation::factory()->completed()->for($ana)->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-02', 'daily_rate' => 500]);
        Payment::factory()->for($done)->create(['amount' => 1000]);
        Reservation::factory()->ongoing()->create(['start_date' => '2026-12-03', 'end_date' => '2026-12-05', 'daily_rate' => 600]);
        Reservation::factory()->cancelled()->create(['start_date' => '2026-12-02', 'end_date' => '2026-12-02', 'daily_rate' => 700]);
        Reservation::factory()->completed()->create(['start_date' => '2026-11-20', 'end_date' => '2026-11-21']);

        $report = app(Reports::class)->rentals(Carbon::parse('2026-12-01'), Carbon::parse('2026-12-04'));

        $this->assertCount(3, $report['reservations']);
        $this->assertSame($done->id, $report['reservations'][0]->id);
        $this->assertSame(2, $report['totals']['rentals'], 'cancelled bookings are listed but not counted as rentals');
        $this->assertSame(5, $report['totals']['days']);
        $this->assertSame(2800.0, $report['totals']['charged']);
        $this->assertSame(1000.0, $report['totals']['collected']);
        $this->assertSame(1, $report['totals']['cancelled']);
    }

    public function test_reports_page_defaults_to_this_month(): void
    {
        $this->seedMoney();

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('1 Dec 2026')
            ->assertSee('4 Dec 2026')
            ->assertSee('₱2,100.00')
            ->assertSee('Print')
            ->assertDontSee('₱9,999.00');
    }

    public function test_rentals_report_tab(): void
    {
        $reservation = Reservation::factory()->completed()->for(Customer::factory()->state(['full_name' => 'Ana Reyes']))
            ->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-02']);

        $this->actingAs(User::factory()->create())
            ->get(route('reports.index', ['report' => 'rentals', 'from' => '2026-12-01', 'to' => '2026-12-04']))
            ->assertOk()
            ->assertSee($reservation->code)
            ->assertSee('Ana Reyes')
            ->assertSee(ReservationStatus::Completed->label());
    }

    public function test_date_range_is_validated(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('reports.index', ['from' => '2026-12-04', 'to' => '2026-12-01']))
            ->assertSessionHasErrors(['to' => 'The end date must be on or after the start date.']);

        $this->get(route('reports.index', ['from' => '2025-01-01', 'to' => '2026-12-01']))
            ->assertSessionHasErrors(['to' => 'Choose a range of one year or less.']);
    }

    public function test_guests_cannot_see_reports(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
    }
}
