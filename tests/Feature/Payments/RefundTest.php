<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Exceptions\PaymentException;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Reservation;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RefundTest extends TestCase
{
    use RefreshDatabase;

    private PaymentService $payments;

    private User $staff;

    private Reservation $reservation;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        $this->payments = app(PaymentService::class);
        $this->staff = User::factory()->create(['name' => 'Paolo Santos']);
        $this->reservation = Reservation::factory()
            ->for(Customer::factory()->state(['full_name' => 'Ana Reyes']))
            ->create(['start_date' => '2026-12-10', 'end_date' => '2026-12-12', 'daily_rate' => 550]);
    }

    private function paidThenCancelled(float $paid = 1000): Reservation
    {
        $this->payments->record($this->reservation, $paid, PaymentMethod::GCash, $this->staff);
        $this->reservation->update(['status' => ReservationStatus::Cancelled, 'cancelled_reason' => 'Changed plans']);

        return $this->reservation->refresh();
    }

    private function assertRefused(callable $action, string $message): void
    {
        try {
            $action();
        } catch (PaymentException $e) {
            $this->assertSame($message, $e->getMessage());

            return;
        }

        $this->fail('Expected the refund to be refused with: '.$message);
    }

    // Service

    public function test_a_cancelled_booking_can_be_refunded(): void
    {
        $reservation = $this->paidThenCancelled(1000);

        $refund = $this->payments->refund($reservation, 800, PaymentMethod::GCash, $this->staff, 'Cancelled more than 3 days ahead', '1009 555 0000');

        $this->assertSame('800.00', $refund->amount);
        $this->assertSame(PaymentMethod::GCash, $refund->method);
        $this->assertSame('Cancelled more than 3 days ahead', $refund->reason);
        $this->assertSame('1009 555 0000', $refund->reference);
        $this->assertSame($this->staff->id, $refund->refunded_by);
        $this->assertSame('2026-12-04 10:00:00', $refund->refunded_at->format('Y-m-d H:i:s'));

        $reservation->refresh();
        $this->assertSame(1000.0, $reservation->receivedAmount());
        $this->assertSame(800.0, $reservation->refundedAmount());
        $this->assertSame(200.0, $reservation->paidAmount(), 'net of refunds');
    }

    public function test_no_shows_can_be_refunded(): void
    {
        $this->payments->record($this->reservation, 500, PaymentMethod::Cash, $this->staff);
        $this->reservation->update(['status' => ReservationStatus::NoShow]);

        $this->payments->refund($this->reservation, 500, PaymentMethod::Cash, $this->staff, 'Family emergency');

        $this->assertSame(0.0, $this->reservation->refresh()->paidAmount());
    }

    public function test_refunds_are_only_for_cancelled_bookings_and_no_shows(): void
    {
        $this->payments->record($this->reservation, 500, PaymentMethod::Cash, $this->staff);

        $this->assertRefused(
            fn () => $this->payments->refund($this->reservation, 100, PaymentMethod::Cash, $this->staff, 'Goodwill'),
            'Refunds are only given on cancelled bookings and no-shows. This booking is confirmed.',
        );
    }

    public function test_a_refund_cannot_exceed_what_was_paid(): void
    {
        $reservation = $this->paidThenCancelled(1000);
        $this->payments->refund($reservation, 600, PaymentMethod::GCash, $this->staff, 'Partial refund');

        $this->assertRefused(
            fn () => $this->payments->refund($reservation, '400.01', PaymentMethod::GCash, $this->staff, 'More'),
            '₱400.01 is more than the ₱400.00 paid and not yet refunded.',
        );
    }

    public function test_nothing_to_refund_without_payments(): void
    {
        $this->reservation->update(['status' => ReservationStatus::Cancelled, 'cancelled_reason' => 'Changed plans']);

        $this->assertRefused(
            fn () => $this->payments->refund($this->reservation, 100, PaymentMethod::Cash, $this->staff, 'x'),
            'Nothing is left to refund on this booking.',
        );
    }

    public function test_refund_needs_a_positive_amount_and_a_reason(): void
    {
        $reservation = $this->paidThenCancelled();

        $this->assertRefused(fn () => $this->payments->refund($reservation, 0, PaymentMethod::Cash, $this->staff, 'x'), 'Enter an amount greater than ₱0.00.');
        $this->assertRefused(fn () => $this->payments->refund($reservation, 100, PaymentMethod::Cash, $this->staff, ' '), 'Give a reason for the refund.');
    }

    public function test_preloaded_sums_include_refunds(): void
    {
        $reservation = $this->paidThenCancelled(1000);
        $this->payments->refund($reservation, 250, PaymentMethod::Cash, $this->staff, 'Partial');

        $loaded = Reservation::withSum('payments', 'amount')->withSum('refunds', 'amount')->find($reservation->id);

        $this->assertSame(750.0, $loaded->paidAmount());
    }

    // Screens

    public function test_staff_refund_from_the_reservation_page(): void
    {
        $reservation = $this->paidThenCancelled(1000);

        $this->actingAs($this->staff)
            ->get(route('reservations.show', $reservation))
            ->assertSee('Give refund')
            ->assertDontSee('Record payment');

        $this->post(route('reservations.refunds.store', $reservation), [
            'amount' => '1000',
            'method' => 'gcash',
            'reference' => '1009 555 0000',
            'reason' => 'Cancelled 5 days ahead, full refund',
        ])
            ->assertRedirect(route('reservations.show', $reservation))
            ->assertSessionHas('success', "Refunded ₱1,000.00 by GCash for {$reservation->code}.");

        $this->get(route('reservations.show', $reservation))
            ->assertSee('Refunded in full')
            ->assertSee('Cancelled 5 days ahead, full refund')
            ->assertDontSee('Give refund');
    }

    public function test_refund_form_is_validated(): void
    {
        $reservation = $this->paidThenCancelled();

        $this->actingAs($this->staff)
            ->post(route('reservations.refunds.store', $reservation), ['amount' => '', 'method' => '', 'reason' => ''])
            ->assertSessionHasErrors([
                'amount' => 'Enter the amount refunded.',
                'method' => 'Choose how the money was returned.',
                'reason' => 'Give a reason for the refund.',
            ]);
    }

    public function test_a_refused_refund_explains_why(): void
    {
        $reservation = $this->paidThenCancelled(500);

        $this->actingAs($this->staff)
            ->post(route('reservations.refunds.store', $reservation), ['amount' => '900', 'method' => 'cash', 'reason' => 'x'])
            ->assertSessionHas('error', '₱900.00 is more than the ₱500.00 paid and not yet refunded.');
    }

    public function test_payments_page_has_a_refunds_tab_and_a_net_total(): void
    {
        $reservation = $this->paidThenCancelled(1000);
        $this->payments->refund($reservation, 300, PaymentMethod::Cash, $this->staff, 'Cancellation fee kept');
        Payment::factory()->create(['amount' => 500, 'paid_at' => '2026-12-04 09:00']);

        $this->actingAs($this->staff);

        $this->get(route('payments.index'))
            ->assertSee('Received')
            ->assertSee('₱1,500.00')
            ->assertSee('Refunded')
            ->assertSee('₱300.00')
            ->assertSee('Net')
            ->assertSee('₱1,200.00');

        $this->get(route('payments.index', ['type' => 'refunds']))
            ->assertSee($reservation->code)
            ->assertSee('Cancellation fee kept')
            ->assertSee('Paolo Santos');

        $this->assertSame(1, Refund::count());
    }
}
