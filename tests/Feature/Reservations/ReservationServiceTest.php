<?php

declare(strict_types=1);

namespace Tests\Feature\Reservations;

use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Exceptions\ReservationException;
use App\Models\Customer;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReservationServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReservationService $service;

    private User $staff;

    private Motorcycle $bike;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        $this->service = app(ReservationService::class);
        $this->staff = User::factory()->create();
        $this->bike = Motorcycle::factory()->create(['plate_number' => 'NAB 1234', 'daily_rate' => 550]);
        $this->customer = Customer::factory()->create(['full_name' => 'Ana Reyes', 'license_expiry' => '2029-01-01']);
    }

    private function book(string $start, string $end, ReservationSource $source = ReservationSource::WalkIn, ?Motorcycle $bike = null): Reservation
    {
        return $this->service->create($this->customer, $bike ?? $this->bike, Carbon::parse($start), Carbon::parse($end), $source, $this->staff);
    }

    private function assertRefused(callable $action, string $message): void
    {
        try {
            $action();
        } catch (ReservationException $e) {
            $this->assertSame($message, $e->getMessage());

            return;
        }

        $this->fail('Expected the action to be refused with: '.$message);
    }

    // Create and pricing

    public function test_staff_bookings_start_confirmed_and_are_priced_from_the_rate(): void
    {
        $reservation = $this->book('2026-12-10', '2026-12-12');

        $this->assertSame(ReservationStatus::Confirmed, $reservation->status);
        $this->assertSame(ReservationSource::WalkIn, $reservation->source);
        $this->assertSame(3, $reservation->rental_days);
        $this->assertSame('550.00', $reservation->daily_rate);
        $this->assertSame('1650.00', $reservation->base_amount);
        $this->assertSame('1650.00', $reservation->total_amount);
        $this->assertSame($this->staff->id, $reservation->created_by);
        $this->assertMatchesRegularExpression('/^RX-[A-Z2-9]{6}$/', $reservation->code);
    }

    public function test_online_bookings_start_pending(): void
    {
        $reservation = $this->service->create($this->customer, $this->bike, Carbon::parse('2026-12-10'), Carbon::parse('2026-12-10'), ReservationSource::Online);

        $this->assertSame(ReservationStatus::Pending, $reservation->status);
        $this->assertNull($reservation->created_by);
        $this->assertSame(1, $reservation->rental_days);
    }

    public function test_later_rate_changes_do_not_alter_existing_reservations(): void
    {
        $reservation = $this->book('2026-12-10', '2026-12-11');

        $this->bike->update(['daily_rate' => 900]);

        $this->assertSame('550.00', $reservation->fresh()->daily_rate);
        $this->assertSame('1100.00', $reservation->fresh()->base_amount);
    }

    public function test_a_new_customer_can_be_created_with_the_booking(): void
    {
        $reservation = $this->service->create(
            ['full_name' => 'Benjie Cruz', 'phone' => '09998887777', 'email' => null, 'address' => 'Lapu-Lapu St.', 'license_number' => 'D12-34-000001', 'license_expiry' => '2028-01-01'],
            $this->bike, Carbon::parse('2026-12-10'), Carbon::parse('2026-12-11'), ReservationSource::WalkIn, $this->staff,
        );

        $this->assertSame('Benjie Cruz', $reservation->customer->full_name);
    }

    public function test_a_refused_booking_does_not_leave_a_new_customer_behind(): void
    {
        $this->book('2026-12-10', '2026-12-12');

        try {
            $this->service->create(
                ['full_name' => 'Benjie Cruz', 'phone' => '09998887777', 'email' => null, 'address' => 'Lapu-Lapu St.', 'license_number' => 'D12-34-000001', 'license_expiry' => '2028-01-01'],
                $this->bike, Carbon::parse('2026-12-11'), Carbon::parse('2026-12-11'), ReservationSource::WalkIn, $this->staff,
            );
        } catch (ReservationException) {
        }

        $this->assertDatabaseMissing('customers', ['license_number' => 'D12-34-000001']);
    }

    // Double-booking

    public function test_touching_dates_overlap(): void
    {
        $existing = $this->book('2026-12-10', '2026-12-12');

        $this->assertRefused(
            fn () => $this->book('2026-12-12', '2026-12-14'),
            "NAB 1234 is already booked for 10–12 Dec 2026 ({$existing->code}). Choose other dates or another motorcycle.",
        );
        $this->assertRefused(fn () => $this->book('2026-12-08', '2026-12-10'), "NAB 1234 is already booked for 10–12 Dec 2026 ({$existing->code}). Choose other dates or another motorcycle.");
    }

    public function test_adjacent_dates_do_not_overlap(): void
    {
        $this->book('2026-12-10', '2026-12-12');

        $this->assertSame(ReservationStatus::Confirmed, $this->book('2026-12-13', '2026-12-15')->status);
        $this->assertSame(ReservationStatus::Confirmed, $this->book('2026-12-07', '2026-12-09')->status);
    }

    public function test_pending_and_ongoing_reservations_block_the_dates(): void
    {
        Reservation::factory()->pending()->for($this->bike)->create(['start_date' => '2026-12-10', 'end_date' => '2026-12-12']);
        Reservation::factory()->ongoing()->for($this->bike)->create(['start_date' => '2026-12-03', 'end_date' => '2026-12-05']);

        $this->assertRefused(fn () => $this->book('2026-12-11', '2026-12-11'), $this->messageStartingWith('NAB 1234 is already booked for 10–12 Dec 2026'));
        $this->expectException(ReservationException::class);
        $this->book('2026-12-05', '2026-12-06');
    }

    public function test_cancelled_completed_and_no_show_reservations_free_the_dates(): void
    {
        Reservation::factory()->cancelled()->for($this->bike)->create(['start_date' => '2026-12-10', 'end_date' => '2026-12-12']);
        Reservation::factory()->for($this->bike)->create(['status' => ReservationStatus::NoShow, 'start_date' => '2026-12-10', 'end_date' => '2026-12-12']);

        $this->assertSame(ReservationStatus::Confirmed, $this->book('2026-12-10', '2026-12-12')->status);
    }

    public function test_another_motorcycle_can_be_booked_for_the_same_dates(): void
    {
        $this->book('2026-12-10', '2026-12-12');

        $other = Motorcycle::factory()->create();
        $this->assertSame($other->id, $this->book('2026-12-10', '2026-12-12', bike: $other)->motorcycle_id);
    }

    // Bookable motorcycles and dates

    public function test_motorcycles_in_maintenance_or_retired_cannot_be_booked(): void
    {
        $this->bike->update(['status' => 'maintenance']);
        $this->assertRefused(fn () => $this->book('2026-12-10', '2026-12-12'), 'NAB 1234 is in maintenance and cannot be booked.');

        $this->bike->update(['status' => 'retired']);
        $this->assertRefused(fn () => $this->book('2026-12-10', '2026-12-12'), 'NAB 1234 is retired and cannot be booked.');
    }

    public function test_start_date_cannot_be_in_the_past(): void
    {
        $this->assertRefused(fn () => $this->book('2026-12-03', '2026-12-05'), 'The start date cannot be in the past.');
        $this->assertSame('2026-12-04', $this->book('2026-12-04', '2026-12-05')->start_date->toDateString());
    }

    public function test_end_date_cannot_be_before_the_start_date(): void
    {
        $this->assertRefused(fn () => $this->book('2026-12-10', '2026-12-09'), 'The return date must be on or after the start date.');
    }

    public function test_reservations_are_limited_to_thirty_days(): void
    {
        $this->assertSame(30, $this->book('2026-12-10', '2027-01-08')->rental_days);
        $this->assertRefused(fn () => $this->book('2027-02-01', '2027-03-03'), 'A reservation can be at most 30 days. This one is 31.');
    }

    // Confirm, cancel, no-show

    public function test_pending_bookings_can_be_confirmed(): void
    {
        $reservation = $this->book('2026-12-10', '2026-12-12', ReservationSource::Online);

        $this->service->confirm($reservation);
        $this->assertSame(ReservationStatus::Confirmed, $reservation->fresh()->status);

        $this->assertRefused(fn () => $this->service->confirm($reservation->fresh()), 'Only pending bookings can be confirmed. This one is confirmed.');
    }

    public function test_a_booking_cannot_be_confirmed_once_the_motorcycle_is_unavailable(): void
    {
        $reservation = $this->book('2026-12-10', '2026-12-12', ReservationSource::Online);
        $this->bike->update(['status' => 'maintenance']);

        $this->assertRefused(fn () => $this->service->confirm($reservation), 'NAB 1234 is in maintenance and cannot be booked.');
    }

    public function test_pending_and_confirmed_bookings_can_be_cancelled_with_a_reason(): void
    {
        $pending = $this->book('2026-12-10', '2026-12-10', ReservationSource::Online);
        $confirmed = $this->book('2026-12-12', '2026-12-12');

        $this->service->cancel($pending, 'Customer did not answer calls.');
        $this->service->cancel($confirmed, 'Customer changed plans.');

        $this->assertSame(ReservationStatus::Cancelled, $pending->fresh()->status);
        $this->assertSame('Customer did not answer calls.', $pending->fresh()->cancelled_reason);
        $this->assertSame(ReservationStatus::Cancelled, $confirmed->fresh()->status);
    }

    public function test_cancelling_needs_a_reason_and_the_right_status(): void
    {
        $reservation = $this->book('2026-12-10', '2026-12-10');
        $this->assertRefused(fn () => $this->service->cancel($reservation, '  '), 'Give a reason for cancelling.');

        $ongoing = Reservation::factory()->ongoing()->create();
        $this->assertRefused(fn () => $this->service->cancel($ongoing, 'Oops'), 'Only pending or confirmed bookings can be cancelled. This one is on rent.');
    }

    public function test_confirmed_bookings_not_picked_up_can_be_marked_no_show(): void
    {
        $missed = Reservation::factory()->for($this->bike)->create(['start_date' => '2026-12-02', 'end_date' => '2026-12-05']);

        $this->service->markNoShow($missed);

        $this->assertSame(ReservationStatus::NoShow, $missed->fresh()->status);
    }

    public function test_no_show_only_after_the_start_date_and_only_for_confirmed(): void
    {
        $today = $this->book('2026-12-04', '2026-12-05');
        $this->assertRefused(fn () => $this->service->markNoShow($today), 'A booking can be marked as a no-show only after its start date has passed.');

        $pending = Reservation::factory()->pending()->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-02']);
        $this->assertRefused(fn () => $this->service->markNoShow($pending), 'Only confirmed bookings can be marked as a no-show. This one is pending.');
    }

    // Check-out

    public function test_confirmed_booking_starting_today_can_be_checked_out(): void
    {
        $reservation = $this->book('2026-12-04', '2026-12-06');

        $this->service->checkOut($reservation, 12500, $this->staff);

        $reservation->refresh();
        $this->assertSame(ReservationStatus::Ongoing, $reservation->status);
        $this->assertSame(12500, $reservation->odometer_out);
        $this->assertSame($this->staff->id, $reservation->checked_out_by);
        $this->assertSame('2026-12-04 10:00:00', $reservation->checked_out_at->format('Y-m-d H:i:s'));
    }

    public function test_check_out_waits_for_the_start_date(): void
    {
        $reservation = $this->book('2026-12-10', '2026-12-12');

        $this->assertRefused(fn () => $this->service->checkOut($reservation, 100, $this->staff), 'This booking starts on 10 Dec 2026. It can be checked out from that day.');
    }

    public function test_only_confirmed_bookings_can_be_checked_out(): void
    {
        $pending = $this->book('2026-12-04', '2026-12-05', ReservationSource::Online);

        $this->assertRefused(fn () => $this->service->checkOut($pending, 100, $this->staff), 'Only confirmed bookings can be checked out. This one is pending.');
    }

    public function test_a_booking_whose_dates_have_passed_cannot_be_checked_out(): void
    {
        $missed = Reservation::factory()->for($this->bike)->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-03']);

        $this->assertRefused(fn () => $this->service->checkOut($missed, 100, $this->staff), 'This booking ended on 3 Dec 2026. Mark it as a no-show instead.');
    }

    public function test_licence_must_not_be_expired_on_the_return_date(): void
    {
        $this->customer->update(['license_expiry' => '2026-12-05']);
        $reservation = $this->book('2026-12-04', '2026-12-06');

        $this->assertRefused(
            fn () => $this->service->checkOut($reservation, 100, $this->staff),
            "Ana Reyes's licence expires on 5 Dec 2026, before the return date (6 Dec 2026). Update the licence details or shorten the rental first.",
        );
    }

    public function test_licence_expiring_on_the_return_date_is_accepted(): void
    {
        $this->customer->update(['license_expiry' => '2026-12-06']);
        $reservation = $this->book('2026-12-04', '2026-12-06');

        $this->service->checkOut($reservation, 100, $this->staff);

        $this->assertSame(ReservationStatus::Ongoing, $reservation->fresh()->status);
    }

    public function test_a_motorcycle_in_maintenance_cannot_be_checked_out(): void
    {
        $reservation = $this->book('2026-12-04', '2026-12-06');
        $this->bike->update(['status' => 'maintenance']);

        $this->assertRefused(fn () => $this->service->checkOut($reservation, 100, $this->staff), 'NAB 1234 is in maintenance and cannot be checked out.');
    }

    public function test_a_motorcycle_still_out_on_an_overdue_rental_cannot_be_checked_out_again(): void
    {
        $late = Reservation::factory()->ongoing()->for($this->bike)->create(['start_date' => '2026-11-30', 'end_date' => '2026-12-03']);
        $next = Reservation::factory()->for($this->bike)->for($this->customer)->create(['start_date' => '2026-12-04', 'end_date' => '2026-12-05']);

        $this->assertRefused(fn () => $this->service->checkOut($next, 100, $this->staff), "NAB 1234 is still out on {$late->code}. Record that return first.");
    }

    // Return

    public function test_on_time_return_charges_the_base_amount_plus_damage(): void
    {
        $reservation = Reservation::factory()->ongoing()->for($this->bike)->create([
            'start_date' => '2026-12-02', 'end_date' => '2026-12-04', 'daily_rate' => 550, 'odometer_out' => 12500,
        ]);

        $this->service->recordReturn($reservation, 12740, $this->staff, 'Scratch on left mirror.', '300');

        $reservation->refresh();
        $this->assertSame(ReservationStatus::Completed, $reservation->status);
        $this->assertSame(0, $reservation->late_days);
        $this->assertSame('0.00', $reservation->late_fee);
        $this->assertSame('300.00', $reservation->damage_fee);
        $this->assertSame('1950.00', $reservation->total_amount);
        $this->assertSame(12740, $reservation->odometer_in);
        $this->assertSame('Scratch on left mirror.', $reservation->return_condition);
        $this->assertSame($this->staff->id, $reservation->returned_by);
        $this->assertNotNull($reservation->returned_at);
    }

    public function test_late_return_adds_a_fee_per_late_day(): void
    {
        $reservation = Reservation::factory()->ongoing()->for($this->bike)->create([
            'start_date' => '2026-11-29', 'end_date' => '2026-12-02', 'daily_rate' => 550, 'odometer_out' => 100,
        ]);

        $this->service->recordReturn($reservation, 500, $this->staff);

        $reservation->refresh();
        $this->assertSame(2, $reservation->late_days);
        $this->assertSame('1100.00', $reservation->late_fee);
        $this->assertSame('3300.00', $reservation->total_amount, '4 days × 550 + 2 late days × 550');
    }

    public function test_late_fee_uses_the_configured_multiplier(): void
    {
        config(['rental.late_fee_multiplier' => 1.5]);
        $reservation = Reservation::factory()->ongoing()->for($this->bike)->create([
            'start_date' => '2026-12-01', 'end_date' => '2026-12-03', 'daily_rate' => 500, 'odometer_out' => 100,
        ]);

        $this->service->recordReturn($reservation, 200, $this->staff);

        $this->assertSame('750.00', $reservation->fresh()->late_fee);
    }

    public function test_odometer_cannot_go_backwards(): void
    {
        $reservation = Reservation::factory()->ongoing()->for($this->bike)->create(['odometer_out' => 12500, 'start_date' => '2026-12-03', 'end_date' => '2026-12-05']);

        $this->assertRefused(
            fn () => $this->service->recordReturn($reservation, 12000, $this->staff),
            'The odometer reading (12,000 km) cannot be lower than at check-out (12,500 km).',
        );
    }

    public function test_only_motorcycles_on_rent_can_be_returned(): void
    {
        $reservation = $this->book('2026-12-04', '2026-12-05');

        $this->assertRefused(fn () => $this->service->recordReturn($reservation, 100, $this->staff), 'Only motorcycles on rent can be returned. This booking is confirmed.');
    }

    public function test_damage_fee_cannot_be_negative(): void
    {
        $reservation = Reservation::factory()->ongoing()->for($this->bike)->create(['odometer_out' => 100, 'start_date' => '2026-12-03', 'end_date' => '2026-12-05']);

        $this->assertRefused(fn () => $this->service->recordReturn($reservation, 200, $this->staff, null, '-50'), 'The damage fee cannot be negative.');
    }

    // Walk-in

    public function test_walk_in_rental_is_booked_and_checked_out_at_once(): void
    {
        $reservation = $this->service->walkIn($this->customer, $this->bike, Carbon::parse('2026-12-06'), 8800, $this->staff);

        $this->assertSame(ReservationStatus::Ongoing, $reservation->status);
        $this->assertSame('2026-12-04', $reservation->start_date->toDateString());
        $this->assertSame(3, $reservation->rental_days);
        $this->assertSame(8800, $reservation->odometer_out);
    }

    public function test_a_walk_in_refused_at_check_out_leaves_no_booking_behind(): void
    {
        $this->customer->update(['license_expiry' => '2026-12-04']);

        try {
            $this->service->walkIn($this->customer, $this->bike, Carbon::parse('2026-12-06'), 8800, $this->staff);
        } catch (ReservationException) {
        }

        $this->assertSame(0, Reservation::count());
    }

    private function messageStartingWith(string $prefix): string
    {
        $existing = Reservation::whereDate('start_date', '2026-12-10')->firstOrFail();

        return "{$prefix} ({$existing->code}). Choose other dates or another motorcycle.";
    }
}
