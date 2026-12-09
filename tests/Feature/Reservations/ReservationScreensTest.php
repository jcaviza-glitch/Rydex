<?php

declare(strict_types=1);

namespace Tests\Feature\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Customer;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReservationScreensTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Motorcycle $bike;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        $this->staff = User::factory()->create();
        $this->bike = Motorcycle::factory()->create(['plate_number' => 'NAB 1234', 'brand' => 'Honda', 'model' => 'Click 125i', 'daily_rate' => 550]);
        $this->customer = Customer::factory()->create(['full_name' => 'Ana Reyes', 'license_expiry' => '2029-01-01']);
    }

    private function reservation(array $attributes = [], ?string $state = null): Reservation
    {
        $factory = Reservation::factory()->for($this->bike)->for($this->customer);

        return ($state ? $factory->{$state}() : $factory)->create($attributes);
    }

    // List

    public function test_guests_cannot_see_reservations(): void
    {
        $this->get(route('reservations.index'))->assertRedirect(route('login'));
    }

    public function test_tabs_show_the_right_reservations(): void
    {
        $other = fn () => Motorcycle::factory()->create();

        $pending = Reservation::factory()->pending()->create(['start_date' => '2026-12-10', 'end_date' => '2026-12-11']);
        $upcoming = Reservation::factory()->create(['start_date' => '2026-12-12', 'end_date' => '2026-12-13']);
        $onRent = Reservation::factory()->ongoing()->create(['start_date' => '2026-12-03', 'end_date' => '2026-12-06']);
        $overdue = Reservation::factory()->ongoing()->create(['start_date' => '2026-11-28', 'end_date' => '2026-12-02']);
        $completed = Reservation::factory()->completed()->create(['start_date' => '2026-11-01', 'end_date' => '2026-11-03']);
        $cancelled = Reservation::factory()->cancelled()->create();
        $noShow = Reservation::factory()->create(['status' => ReservationStatus::NoShow, 'start_date' => '2026-11-20', 'end_date' => '2026-11-21']);
        $other();

        $this->actingAs($this->staff);
        $expect = [
            'pending' => [$pending],
            'upcoming' => [$upcoming],
            'on_rent' => [$onRent],
            'overdue' => [$overdue],
            'completed' => [$completed],
            'cancelled' => [$cancelled, $noShow],
        ];
        $all = [$pending, $upcoming, $onRent, $overdue, $completed, $cancelled, $noShow];

        foreach ($expect as $tab => $shown) {
            $response = $this->get(route('reservations.index', ['tab' => $tab]))->assertOk();

            foreach ($all as $reservation) {
                in_array($reservation, $shown, true)
                    ? $response->assertSee($reservation->code)
                    : $response->assertDontSee($reservation->code);
            }
        }

        $response = $this->get(route('reservations.index'));
        foreach ($all as $reservation) {
            $response->assertSee($reservation->code);
        }
    }

    public function test_reservations_can_be_searched_by_code_customer_or_plate(): void
    {
        $mine = $this->reservation();
        $theirs = Reservation::factory()->create();

        $this->actingAs($this->staff);
        $this->get(route('reservations.index', ['q' => $mine->code]))->assertSee($mine->code)->assertDontSee($theirs->code);
        $this->get(route('reservations.index', ['q' => 'reyes']))->assertSee($mine->code)->assertDontSee($theirs->code);
        $this->get(route('reservations.index', ['q' => 'nab 12']))->assertSee($mine->code)->assertDontSee($theirs->code);
    }

    public function test_overdue_rentals_are_flagged_in_the_list(): void
    {
        $this->reservation(['start_date' => '2026-11-28', 'end_date' => '2026-12-02'], 'ongoing');

        $this->actingAs($this->staff)->get(route('reservations.index'))->assertSee('Overdue');
    }

    // New reservation

    public function test_the_form_offers_only_bookable_motorcycles(): void
    {
        Motorcycle::factory()->maintenance()->create(['plate_number' => 'MNT 0001']);
        Motorcycle::factory()->retired()->create(['plate_number' => 'RET 0001']);

        $this->actingAs($this->staff)
            ->get(route('reservations.create'))
            ->assertOk()
            ->assertSee('NAB 1234')
            ->assertDontSee('MNT 0001')
            ->assertDontSee('RET 0001');
    }

    public function test_staff_can_book_for_an_existing_customer(): void
    {
        $response = $this->actingAs($this->staff)->post(route('reservations.store'), [
            'customer_mode' => 'existing',
            'customer_id' => $this->customer->id,
            'motorcycle_id' => $this->bike->id,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-12',
        ]);

        $reservation = Reservation::sole();
        $response->assertRedirect(route('reservations.show', $reservation))
            ->assertSessionHas('success', "Booked {$reservation->code} for Ana Reyes.");
        $this->assertSame(ReservationStatus::Confirmed, $reservation->status);
        $this->assertSame('1650.00', $reservation->total_amount);
    }

    public function test_staff_can_book_for_a_new_customer(): void
    {
        $this->actingAs($this->staff)->post(route('reservations.store'), [
            'customer_mode' => 'new',
            'new_customer' => [
                'full_name' => 'Benjie Cruz',
                'phone' => '+63 999 888 7777',
                'email' => '',
                'address' => 'Lapu-Lapu St.',
                'license_number' => 'd12-34-000001',
                'license_expiry' => '2028-05-01',
            ],
            'motorcycle_id' => $this->bike->id,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-10',
        ])->assertSessionHasNoErrors();

        $customer = Customer::where('full_name', 'Benjie Cruz')->sole();
        $this->assertSame('09998887777', $customer->phone);
        $this->assertSame('D12-34-000001', $customer->license_number);
        $this->assertSame($customer->id, Reservation::sole()->customer_id);
    }

    public function test_new_customer_details_are_validated(): void
    {
        $this->actingAs($this->staff)->post(route('reservations.store'), [
            'customer_mode' => 'new',
            'new_customer' => ['full_name' => '', 'phone' => '123'],
            'motorcycle_id' => $this->bike->id,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-10',
        ])->assertSessionHasErrors([
            'new_customer.full_name' => 'Enter the customer\'s full name.',
            'new_customer.phone' => 'Enter a Philippine mobile number, e.g. 0917 123 4567.',
        ]);
    }

    public function test_booking_form_requires_a_customer_motorcycle_and_dates(): void
    {
        $this->actingAs($this->staff)->post(route('reservations.store'), ['customer_mode' => 'existing'])
            ->assertSessionHasErrors([
                'customer_id' => 'Choose a customer.',
                'motorcycle_id' => 'Choose a motorcycle.',
                'start_date' => 'Choose the start date.',
                'end_date' => 'Choose the return date.',
            ]);
    }

    public function test_a_refused_booking_returns_to_the_form_with_the_reason(): void
    {
        $existing = $this->reservation(['start_date' => '2026-12-10', 'end_date' => '2026-12-12']);

        $this->actingAs($this->staff)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'customer_mode' => 'existing',
                'customer_id' => $this->customer->id,
                'motorcycle_id' => $this->bike->id,
                'start_date' => '2026-12-11',
                'end_date' => '2026-12-11',
            ])
            ->assertRedirect(route('reservations.create'))
            ->assertSessionHas('error', "NAB 1234 is already booked for 10–12 Dec 2026 ({$existing->code}). Choose other dates or another motorcycle.")
            ->assertSessionHasInput('start_date', '2026-12-11');

        $this->assertSame(1, Reservation::count());
    }

    public function test_walk_in_rental_goes_out_straight_away(): void
    {
        $this->actingAs($this->staff)->get(route('reservations.create', ['walk_in' => 1]))
            ->assertOk()->assertSee('Walk-in rental')->assertSee('Odometer');

        $response = $this->post(route('reservations.store'), [
            'walk_in' => '1',
            'customer_mode' => 'existing',
            'customer_id' => $this->customer->id,
            'motorcycle_id' => $this->bike->id,
            'end_date' => '2026-12-06',
            'odometer_out' => '12500',
        ]);

        $reservation = Reservation::sole();
        $response->assertRedirect(route('reservations.show', $reservation))
            ->assertSessionHas('success', 'NAB 1234 is out with Ana Reyes, due back 6 Dec 2026.');
        $this->assertSame(ReservationStatus::Ongoing, $reservation->status);
        $this->assertSame('2026-12-04', $reservation->start_date->toDateString());
    }

    public function test_walk_in_needs_an_odometer_reading(): void
    {
        $this->actingAs($this->staff)->post(route('reservations.store'), [
            'walk_in' => '1',
            'customer_mode' => 'existing',
            'customer_id' => $this->customer->id,
            'motorcycle_id' => $this->bike->id,
            'end_date' => '2026-12-06',
        ])->assertSessionHasErrors(['odometer_out' => 'Enter the odometer reading.']);
    }

    // Detail and actions

    public function test_detail_page_shows_the_booking_and_pricing(): void
    {
        $reservation = $this->reservation(['start_date' => '2026-12-10', 'end_date' => '2026-12-12']);

        $this->actingAs($this->staff)->get(route('reservations.show', $reservation))
            ->assertOk()
            ->assertSee($reservation->code)
            ->assertSee('Ana Reyes')
            ->assertSee('Honda Click 125i')
            ->assertSee('10–12 Dec 2026')
            ->assertSee('₱1,650.00')
            ->assertSee('Confirmed');
    }

    public function test_pending_booking_can_be_confirmed(): void
    {
        $reservation = $this->reservation(['start_date' => '2026-12-10', 'end_date' => '2026-12-12'], 'pending');

        $this->actingAs($this->staff)->get(route('reservations.show', $reservation))->assertSee('Confirm booking');

        $this->post(route('reservations.confirm', $reservation))
            ->assertRedirect(route('reservations.show', $reservation))
            ->assertSessionHas('success', "{$reservation->code} is confirmed.");
        $this->assertSame(ReservationStatus::Confirmed, $reservation->fresh()->status);
    }

    public function test_cancel_needs_a_reason(): void
    {
        $reservation = $this->reservation();

        $this->actingAs($this->staff)->post(route('reservations.cancel', $reservation), ['cancelled_reason' => ''])
            ->assertSessionHasErrors(['cancelled_reason' => 'Give a reason for cancelling.']);

        $this->post(route('reservations.cancel', $reservation), ['cancelled_reason' => 'Customer changed plans.'])
            ->assertSessionHas('success', "{$reservation->code} is cancelled.");
        $this->assertSame(ReservationStatus::Cancelled, $reservation->fresh()->status);
    }

    public function test_check_out_from_the_detail_page(): void
    {
        $reservation = $this->reservation(['start_date' => '2026-12-04', 'end_date' => '2026-12-06']);

        $this->actingAs($this->staff)->get(route('reservations.show', $reservation))->assertSee('Check out');

        $this->post(route('reservations.check-out', $reservation), ['odometer_out' => '12500'])
            ->assertSessionHas('success', 'NAB 1234 is out with Ana Reyes, due back 6 Dec 2026.');
        $this->assertSame(ReservationStatus::Ongoing, $reservation->fresh()->status);
    }

    public function test_a_refused_check_out_explains_why(): void
    {
        $reservation = $this->reservation(['start_date' => '2026-12-10', 'end_date' => '2026-12-12']);

        $this->actingAs($this->staff)->post(route('reservations.check-out', $reservation), ['odometer_out' => '100'])
            ->assertSessionHas('error', 'This booking starts on 10 Dec 2026. It can be checked out from that day.');
    }

    public function test_return_from_the_detail_page(): void
    {
        $reservation = $this->reservation(['start_date' => '2026-11-30', 'end_date' => '2026-12-03', 'odometer_out' => 12500], 'ongoing');

        $this->actingAs($this->staff)->get(route('reservations.show', $reservation))
            ->assertSee('Overdue')
            ->assertSee('Record return')
            ->assertSee('₱550.00');

        $this->post(route('reservations.return', $reservation), ['odometer_in' => '12800', 'damage_fee' => '', 'return_condition' => 'Clean.'])
            ->assertSessionHas('success', 'NAB 1234 is back. Total due: ₱2,750.00.');

        $this->assertSame(ReservationStatus::Completed, $reservation->fresh()->status);
    }

    public function test_return_validates_the_inputs(): void
    {
        $reservation = $this->reservation(['odometer_out' => 100, 'start_date' => '2026-12-03', 'end_date' => '2026-12-05'], 'ongoing');

        $this->actingAs($this->staff)->post(route('reservations.return', $reservation), ['odometer_in' => '', 'damage_fee' => '-5'])
            ->assertSessionHasErrors([
                'odometer_in' => 'Enter the odometer reading.',
                'damage_fee' => 'The damage fee cannot be negative.',
            ]);
    }

    public function test_missed_booking_can_be_marked_no_show(): void
    {
        $reservation = $this->reservation(['start_date' => '2026-12-02', 'end_date' => '2026-12-05']);

        $this->actingAs($this->staff)->get(route('reservations.show', $reservation))->assertSee('Mark as no-show');

        $this->post(route('reservations.no-show', $reservation))
            ->assertSessionHas('success', "{$reservation->code} is marked as a no-show.");
        $this->assertSame(ReservationStatus::NoShow, $reservation->fresh()->status);
    }

    // Related pages

    public function test_motorcycle_page_lists_upcoming_bookings_and_rental_history(): void
    {
        $upcoming = $this->reservation(['start_date' => '2026-12-10', 'end_date' => '2026-12-12']);
        $past = $this->reservation(['start_date' => '2026-11-01', 'end_date' => '2026-11-03'], 'completed');

        $this->actingAs($this->staff)->get(route('motorcycles.show', $this->bike))
            ->assertSee('Upcoming bookings')
            ->assertSee($upcoming->code)
            ->assertSee('Rental history')
            ->assertSee($past->code)
            ->assertSee(route('reservations.create', ['motorcycle' => $this->bike->id]), false);
    }

    public function test_customer_page_lists_their_bookings(): void
    {
        $reservation = $this->reservation();

        $this->actingAs($this->staff)->get(route('customers.show', $this->customer))
            ->assertSee('Bookings')
            ->assertSee($reservation->code)
            ->assertSee(route('reservations.create', ['customer' => $this->customer->id]), false);
    }
}
