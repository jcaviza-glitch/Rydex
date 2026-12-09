<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PaymentScreensTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Reservation $reservation;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        $this->staff = User::factory()->create(['name' => 'Paolo Santos']);
        $this->reservation = Reservation::factory()
            ->for(Customer::factory()->state(['full_name' => 'Ana Reyes']))
            ->create(['start_date' => '2026-12-10', 'end_date' => '2026-12-12', 'daily_rate' => 550]);
    }

    public function test_staff_record_a_payment_from_the_reservation_page(): void
    {
        $this->actingAs($this->staff)
            ->get(route('reservations.show', $this->reservation))
            ->assertSee('Record payment')
            ->assertSee('Unpaid')
            ->assertSee('₱1,650.00');

        $this->post(route('reservations.payments.store', $this->reservation), [
            'amount' => '500',
            'method' => 'gcash',
            'reference' => '1009 234 5678',
            'notes' => 'Deposit',
        ])
            ->assertRedirect(route('reservations.show', $this->reservation))
            ->assertSessionHas('success', "Received ₱500.00 by GCash for {$this->reservation->code}. Balance: ₱1,150.00.");

        $payment = Payment::sole();
        $this->assertSame($this->staff->id, $payment->received_by);

        $this->get(route('reservations.show', $this->reservation))
            ->assertSee('Partially paid')
            ->assertSee('1009 234 5678')
            ->assertSee('Paolo Santos')
            ->assertSee('₱1,150.00');
    }

    public function test_payment_form_is_validated_in_plain_language(): void
    {
        $this->actingAs($this->staff)
            ->post(route('reservations.payments.store', $this->reservation), ['amount' => '', 'method' => 'bitcoin'])
            ->assertSessionHasErrors([
                'amount' => 'Enter the amount received.',
                'method' => 'Choose how the customer paid.',
            ]);
    }

    public function test_over_payment_is_refused_with_the_balance(): void
    {
        $this->actingAs($this->staff)
            ->post(route('reservations.payments.store', $this->reservation), ['amount' => '2000', 'method' => 'cash'])
            ->assertRedirect(route('reservations.show', $this->reservation))
            ->assertSessionHas('error', '₱2,000.00 is more than the balance of ₱1,650.00.');

        $this->assertSame(0, Payment::count());
    }

    public function test_cancelled_booking_has_no_payment_form(): void
    {
        $this->reservation->update(['status' => 'cancelled', 'cancelled_reason' => 'Changed plans']);

        $this->actingAs($this->staff)
            ->get(route('reservations.show', $this->reservation))
            ->assertDontSee('Record payment');
    }

    public function test_reservation_list_shows_payment_status(): void
    {
        Payment::factory()->for($this->reservation)->create(['amount' => 1650]);
        Reservation::factory()->create();

        $this->actingAs($this->staff)
            ->get(route('reservations.index'))
            ->assertSee('Paid')
            ->assertSee('Unpaid');
    }

    public function test_payments_page_lists_and_totals_payments(): void
    {
        Payment::factory()->for($this->reservation)->create(['amount' => 500, 'method' => PaymentMethod::GCash, 'paid_at' => '2026-12-01 09:00']);
        Payment::factory()->for($this->reservation)->create(['amount' => 300, 'method' => PaymentMethod::Cash, 'paid_at' => '2026-12-03 15:00']);
        $other = Payment::factory()->create(['amount' => 1000, 'method' => PaymentMethod::Cash, 'paid_at' => '2026-11-20 10:00']);

        $this->actingAs($this->staff);

        $this->get(route('payments.index'))
            ->assertOk()
            ->assertSee($this->reservation->code)
            ->assertSee('Ana Reyes')
            ->assertSee('₱1,800.00');

        $this->get(route('payments.index', ['method' => 'cash']))
            ->assertSee('₱1,300.00')
            ->assertDontSee('₱500.00');

        $this->get(route('payments.index', ['from' => '2026-12-01', 'to' => '2026-12-04']))
            ->assertSee('₱800.00')
            ->assertDontSee($other->reservation->code);

        $this->get(route('payments.index', ['q' => 'reyes']))
            ->assertSee('₱800.00');
    }

    public function test_payments_page_explains_a_bad_date_range(): void
    {
        $this->actingAs($this->staff)
            ->get(route('payments.index', ['from' => '2026-12-05', 'to' => '2026-12-01']))
            ->assertSessionHasErrors(['to' => 'The end date must be on or after the start date.']);
    }

    public function test_guests_cannot_see_payments(): void
    {
        $this->get(route('payments.index'))->assertRedirect(route('login'));
    }
}
