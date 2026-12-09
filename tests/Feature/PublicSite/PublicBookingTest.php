<?php

declare(strict_types=1);

namespace Tests\Feature\PublicSite;

use App\Enums\MotorcycleType;
use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Models\Customer;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PublicBookingTest extends TestCase
{
    use RefreshDatabase;

    private Motorcycle $bike;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        RateLimiter::clear('public-booking');
        $this->bike = Motorcycle::factory()->create([
            'plate_number' => 'NAB 1234', 'brand' => 'Honda', 'model' => 'Click 125i',
            'type' => MotorcycleType::Scooter, 'daily_rate' => 550,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return array_merge([
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-12',
            'full_name' => 'Ana Reyes',
            'phone' => '0917 123 4567',
            'email' => 'ana@example.test',
            'license_number' => 'n01-23-456789',
            'license_expiry' => '2029-01-01',
            'website' => '',
        ], $overrides);
    }

    // Landing and fleet

    public function test_home_lists_only_bookable_motorcycles(): void
    {
        Motorcycle::factory()->maintenance()->create(['model' => 'Workshop Special']);
        Motorcycle::factory()->retired()->create(['model' => 'Old Timer']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Click 125i')
            ->assertSee('₱550.00')
            ->assertSee(route('fleet.show', $this->bike))
            ->assertDontSee('Workshop Special')
            ->assertDontSee('Old Timer')
            ->assertDontSee('NAB 1234');
    }

    public function test_home_fleet_can_be_filtered_by_type(): void
    {
        Motorcycle::factory()->create(['model' => 'Ninja 400', 'type' => MotorcycleType::BigBike]);

        $this->get(route('home', ['type' => 'big_bike']))
            ->assertSee('Ninja 400')
            ->assertDontSee('Click 125i');
    }

    public function test_motorcycle_page_shows_details_and_booked_dates_for_the_next_60_days(): void
    {
        Reservation::factory()->for($this->bike)->create(['start_date' => '2026-12-10', 'end_date' => '2026-12-12']);
        Reservation::factory()->pending()->for($this->bike)->create(['start_date' => '2026-12-20', 'end_date' => '2026-12-21']);
        Reservation::factory()->cancelled()->for($this->bike)->create(['start_date' => '2026-12-15', 'end_date' => '2026-12-16']);
        Reservation::factory()->for($this->bike)->create(['start_date' => '2027-03-01', 'end_date' => '2027-03-02']);

        $this->get(route('fleet.show', $this->bike))
            ->assertOk()
            ->assertSee('Honda Click 125i')
            ->assertSee('₱550.00')
            ->assertSee('10–12 Dec 2026')
            ->assertSee('20–21 Dec 2026')
            ->assertDontSee('15–16 Dec 2026')
            ->assertDontSee('1–2 Mar 2027')
            ->assertDontSee('RX-');
    }

    public function test_unavailable_motorcycles_cannot_be_viewed_or_booked(): void
    {
        $workshop = Motorcycle::factory()->maintenance()->create();
        $retired = Motorcycle::factory()->retired()->create();

        $this->get(route('fleet.show', $workshop))->assertNotFound();
        $this->get(route('fleet.show', $retired))->assertNotFound();
        $this->post(route('fleet.book', $retired), $this->form())->assertNotFound();
    }

    // Booking

    public function test_booking_creates_a_pending_online_reservation_and_a_customer(): void
    {
        $response = $this->post(route('fleet.book', $this->bike), $this->form());

        $reservation = Reservation::sole();
        $this->assertSame(ReservationStatus::Pending, $reservation->status);
        $this->assertSame(ReservationSource::Online, $reservation->source);
        $this->assertNull($reservation->created_by);
        $this->assertSame('1650.00', $reservation->total_amount);

        $customer = $reservation->customer;
        $this->assertSame('Ana Reyes', $customer->full_name);
        $this->assertSame('09171234567', $customer->phone);
        $this->assertSame('N01-23-456789', $customer->license_number);
        $this->assertNull($customer->address);

        $response->assertRedirect();
        $this->followRedirects($response)
            ->assertOk()
            ->assertSee($reservation->code)
            ->assertSee('We will contact you to confirm')
            ->assertSee('0917 123 4567');
    }

    public function test_booking_reuses_an_existing_customer_by_licence_number(): void
    {
        $existing = Customer::factory()->create([
            'full_name' => 'Ana R. Reyes', 'phone' => '09170000000', 'license_number' => 'N01-23-456789', 'address' => 'Mabini St.',
        ]);

        $this->post(route('fleet.book', $this->bike), $this->form());

        $this->assertSame(1, Customer::count());
        $this->assertSame($existing->id, Reservation::sole()->customer_id);
        $this->assertSame('Mabini St.', $existing->refresh()->address, 'staff-entered details are not overwritten');
    }

    public function test_confirmation_page_needs_the_signed_link(): void
    {
        $reservation = Reservation::factory()->pending()->for($this->bike)->create();

        $this->get(route('booking.confirmed', $reservation))->assertForbidden();
    }

    public function test_overlapping_dates_are_refused_without_revealing_other_bookings(): void
    {
        $existing = Reservation::factory()->for($this->bike)->create(['start_date' => '2026-12-11', 'end_date' => '2026-12-13']);

        $this->from(route('fleet.show', $this->bike))
            ->post(route('fleet.book', $this->bike), $this->form())
            ->assertRedirect(route('fleet.show', $this->bike))
            ->assertSessionHas('error', 'This motorcycle is already booked on some of those dates. Check the calendar and choose other dates.')
            ->assertSessionHasInput('full_name', 'Ana Reyes');

        $this->assertSame(1, Reservation::count());
        $this->assertStringNotContainsString($existing->code, session('error'));
    }

    public function test_booking_form_errors_are_in_plain_language(): void
    {
        $this->post(route('fleet.book', $this->bike), [])
            ->assertSessionHasErrors([
                'start_date' => 'Choose your pick-up date.',
                'end_date' => 'Choose your return date.',
                'full_name' => 'Enter your full name.',
                'phone' => 'Enter your mobile number.',
                'license_number' => 'Enter your driver\'s licence number.',
                'license_expiry' => 'Enter your licence expiry date.',
            ]);
    }

    public function test_dates_are_checked(): void
    {
        $this->post(route('fleet.book', $this->bike), $this->form(['start_date' => '2026-12-03']))
            ->assertSessionHasErrors(['start_date' => 'The pick-up date cannot be in the past.']);

        $this->post(route('fleet.book', $this->bike), $this->form(['start_date' => '2026-12-12', 'end_date' => '2026-12-10']))
            ->assertSessionHasErrors(['end_date' => 'Choose a return date on or after the pick-up date.']);
    }

    public function test_licence_must_be_valid_through_the_return_date(): void
    {
        $this->post(route('fleet.book', $this->bike), $this->form(['license_expiry' => '2026-11-30']))
            ->assertSessionHasErrors(['license_expiry' => 'Your licence has expired. A valid licence is needed to rent.']);

        $this->post(route('fleet.book', $this->bike), $this->form(['license_expiry' => '2026-12-11']))
            ->assertSessionHasErrors(['license_expiry' => 'Your licence expires before the return date. Choose earlier dates or renew your licence first.']);
    }

    public function test_phone_must_be_a_philippine_mobile_number(): void
    {
        $this->post(route('fleet.book', $this->bike), $this->form(['phone' => '12345']))
            ->assertSessionHasErrors(['phone' => 'Enter a Philippine mobile number, e.g. 0917 123 4567.']);
    }

    public function test_bots_filling_the_hidden_field_are_turned_away(): void
    {
        $this->post(route('fleet.book', $this->bike), $this->form(['website' => 'http://spam.example']))
            ->assertSessionHasErrors('website');

        $this->assertSame(0, Reservation::count());
    }

    public function test_booking_is_throttled_per_ip(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post(route('fleet.book', $this->bike), $this->form(['start_date' => '2026-12-0'.(4 + $i), 'end_date' => '2026-12-0'.(4 + $i)]));
        }

        $this->post(route('fleet.book', $this->bike), $this->form(['start_date' => '2026-12-20', 'end_date' => '2026-12-20']))
            ->assertStatus(429)
            ->assertSee('Too many booking requests');

        $this->assertSame(5, Reservation::count());
    }

    // Staff queue

    public function test_pending_online_bookings_are_queued_for_staff_with_confirm_and_cancel(): void
    {
        $this->post(route('fleet.book', $this->bike), $this->form());
        $reservation = Reservation::sole();
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertSee('aria-label="1 pending"', false);

        $this->get(route('reservations.index', ['tab' => 'pending']))
            ->assertSee($reservation->code)
            ->assertSee(route('reservations.confirm', $reservation))
            ->assertSee(route('reservations.cancel', $reservation));

        $this->from(route('reservations.index', ['tab' => 'pending']))
            ->post(route('reservations.confirm', $reservation), ['from_list' => '1'])
            ->assertRedirect(route('reservations.index', ['tab' => 'pending']))
            ->assertSessionHas('success', "{$reservation->code} is confirmed.");

        $this->assertSame(ReservationStatus::Confirmed, $reservation->refresh()->status);
    }

    public function test_cancelling_from_the_queue_without_a_reason_is_explained(): void
    {
        $reservation = Reservation::factory()->pending()->for($this->bike)->create();
        $pendingTab = route('reservations.index', ['tab' => 'pending']);

        $this->actingAs(User::factory()->create())
            ->from($pendingTab)
            ->post(route('reservations.cancel', $reservation), ['from_list' => '1', 'cancelled_reason' => ''])
            ->assertRedirect($pendingTab);

        $this->get($pendingTab)->assertSee('Give a reason for cancelling. The booking was not cancelled.');
        $this->assertSame(ReservationStatus::Pending, $reservation->refresh()->status);
    }

    public function test_online_customers_without_an_address_are_flagged_for_staff(): void
    {
        $this->post(route('fleet.book', $this->bike), $this->form());

        $this->actingAs(User::factory()->create())
            ->get(route('customers.show', Customer::sole()))
            ->assertSee('Not given yet. Ask at pick-up and add it from Edit.');
    }
}
