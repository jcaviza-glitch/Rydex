<?php

declare(strict_types=1);

namespace Tests\Feature\Reservations;

use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Support\DateRange;
use App\Support\ReservationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReservationModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-04 10:00:00');
    }

    public function test_statuses_and_sources_have_labels(): void
    {
        $this->assertSame('No-show', ReservationStatus::NoShow->label());
        $this->assertSame('On rent', ReservationStatus::Ongoing->label());
        $this->assertSame('Walk-in', ReservationSource::WalkIn->label());
        $this->assertSame('Online', ReservationSource::Online->label());
        $this->assertSame([ReservationStatus::Pending, ReservationStatus::Confirmed, ReservationStatus::Ongoing], ReservationStatus::blocking());
    }

    public function test_codes_are_readable_and_unique(): void
    {
        $codes = collect(range(1, 200))->map(fn () => ReservationCode::generate());

        $codes->each(fn (string $code) => $this->assertMatchesRegularExpression('/^RX-[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{6}$/', $code));
        $this->assertSame(200, $codes->unique()->count());
    }

    public function test_factory_builds_a_consistent_reservation(): void
    {
        $reservation = Reservation::factory()->create([
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-12',
            'daily_rate' => 550,
        ])->fresh();

        $this->assertSame(3, $reservation->rental_days);
        $this->assertSame('1650.00', $reservation->base_amount);
        $this->assertSame('1650.00', $reservation->total_amount);
        $this->assertSame(ReservationStatus::Confirmed, $reservation->status);
        $this->assertMatchesRegularExpression('/^RX-/', $reservation->code);
    }

    public function test_factory_handover_times_follow_the_given_dates(): void
    {
        $completed = Reservation::factory()->completed()->create(['start_date' => '2026-11-22', 'end_date' => '2026-11-24']);

        $this->assertSame('2026-11-22', $completed->checked_out_at->toDateString());
        $this->assertSame('2026-11-24', $completed->returned_at->toDateString());
    }

    public function test_route_key_is_the_code(): void
    {
        $reservation = Reservation::factory()->create();

        $this->assertSame($reservation->code, $reservation->getRouteKey());
    }

    public function test_overdue_is_derived_from_ongoing_and_end_date(): void
    {
        $overdue = Reservation::factory()->ongoing()->create(['start_date' => '2026-11-28', 'end_date' => '2026-12-03']);
        $dueToday = Reservation::factory()->ongoing()->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-04']);
        $pastConfirmed = Reservation::factory()->create(['start_date' => '2026-11-20', 'end_date' => '2026-11-22']);

        $this->assertTrue($overdue->isOverdue());
        $this->assertFalse($dueToday->isOverdue());
        $this->assertFalse($pastConfirmed->isOverdue());
        $this->assertEquals([$overdue->id], Reservation::overdue()->pluck('id')->all());
    }

    public function test_overlapping_scope_treats_dates_as_inclusive(): void
    {
        $bike = Motorcycle::factory()->create();
        $existing = Reservation::factory()->for($bike)->create(['start_date' => '2026-12-10', 'end_date' => '2026-12-12']);

        $overlaps = fn (string $start, string $end) => Reservation::forMotorcycle($bike)
            ->overlapping(Carbon::parse($start), Carbon::parse($end))
            ->exists();

        $this->assertTrue($overlaps('2026-12-12', '2026-12-14'), 'touching on the last day');
        $this->assertTrue($overlaps('2026-12-08', '2026-12-10'), 'touching on the first day');
        $this->assertTrue($overlaps('2026-12-11', '2026-12-11'), 'inside');
        $this->assertTrue($overlaps('2026-12-01', '2026-12-31'), 'enclosing');
        $this->assertFalse($overlaps('2026-12-13', '2026-12-15'), 'adjacent after');
        $this->assertFalse($overlaps('2026-12-07', '2026-12-09'), 'adjacent before');
        $this->assertNotNull($existing);
    }

    public function test_date_ranges_read_naturally(): void
    {
        $this->assertSame('4–6 Dec 2026', DateRange::format(Carbon::parse('2026-12-04'), Carbon::parse('2026-12-06')));
        $this->assertSame('4 Dec 2026', DateRange::format(Carbon::parse('2026-12-04'), Carbon::parse('2026-12-04')));
        $this->assertSame('28 Nov – 2 Dec 2026', DateRange::format(Carbon::parse('2026-11-28'), Carbon::parse('2026-12-02')));
        $this->assertSame('30 Dec 2026 – 2 Jan 2027', DateRange::format(Carbon::parse('2026-12-30'), Carbon::parse('2027-01-02')));
    }
}
