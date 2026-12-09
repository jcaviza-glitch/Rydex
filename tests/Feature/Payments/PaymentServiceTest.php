<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\PaymentException;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    private PaymentService $payments;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        $this->payments = app(PaymentService::class);
        $this->staff = User::factory()->create();
    }

    /**
     * Confirmed booking for 3 days at ₱550: total ₱1,650.
     */
    private function booking(array $attributes = []): Reservation
    {
        return Reservation::factory()->create(array_merge([
            'start_date' => '2026-12-10', 'end_date' => '2026-12-12', 'daily_rate' => 550,
        ], $attributes));
    }

    private function assertRefused(callable $action, string $message): void
    {
        try {
            $action();
        } catch (PaymentException $e) {
            $this->assertSame($message, $e->getMessage());

            return;
        }

        $this->fail('Expected the payment to be refused with: '.$message);
    }

    public function test_a_payment_is_recorded_against_the_balance(): void
    {
        $reservation = $this->booking();

        $payment = $this->payments->record($reservation, '500', PaymentMethod::GCash, $this->staff, '1009 234 5678', 'Deposit');

        $this->assertSame('500.00', $payment->amount);
        $this->assertSame(PaymentMethod::GCash, $payment->method);
        $this->assertSame('1009 234 5678', $payment->reference);
        $this->assertSame('Deposit', $payment->notes);
        $this->assertSame($this->staff->id, $payment->received_by);
        $this->assertSame('2026-12-04 10:00:00', $payment->paid_at->format('Y-m-d H:i:s'));

        $reservation->refresh();
        $this->assertSame(500.0, $reservation->paidAmount());
        $this->assertSame(1150.0, $reservation->balance());
    }

    public function test_payment_status_moves_from_unpaid_to_paid(): void
    {
        $reservation = $this->booking();
        $this->assertSame(PaymentStatus::Unpaid, $reservation->paymentStatus());

        $this->payments->record($reservation, 650, PaymentMethod::Cash, $this->staff);
        $this->assertSame(PaymentStatus::Partial, $reservation->refresh()->paymentStatus());

        $this->payments->record($reservation, 1000, PaymentMethod::Card, $this->staff);
        $this->assertSame(PaymentStatus::Paid, $reservation->refresh()->paymentStatus());
        $this->assertSame(0.0, $reservation->balance());
    }

    public function test_a_payment_cannot_exceed_the_balance(): void
    {
        $reservation = $this->booking();
        $this->payments->record($reservation, 1000, PaymentMethod::Cash, $this->staff);

        $this->assertRefused(
            fn () => $this->payments->record($reservation, '650.01', PaymentMethod::Cash, $this->staff),
            '₱650.01 is more than the balance of ₱650.00.',
        );
        $this->assertSame(1, $reservation->payments()->count());
    }

    public function test_a_fully_paid_booking_takes_no_more_payments(): void
    {
        $reservation = $this->booking();
        $this->payments->record($reservation, 1650, PaymentMethod::Cash, $this->staff);

        $this->assertRefused(fn () => $this->payments->record($reservation, 1, PaymentMethod::Cash, $this->staff), 'This booking is fully paid.');
    }

    public function test_the_amount_must_be_more_than_zero(): void
    {
        $reservation = $this->booking();

        $this->assertRefused(fn () => $this->payments->record($reservation, 0, PaymentMethod::Cash, $this->staff), 'Enter an amount greater than ₱0.00.');
        $this->assertRefused(fn () => $this->payments->record($reservation, -50, PaymentMethod::Cash, $this->staff), 'Enter an amount greater than ₱0.00.');
    }

    public function test_cancelled_bookings_refuse_payments(): void
    {
        $reservation = $this->booking(['status' => ReservationStatus::Cancelled, 'cancelled_reason' => 'Changed plans']);

        $this->assertRefused(fn () => $this->payments->record($reservation, 100, PaymentMethod::Cash, $this->staff), 'Payments cannot be taken on a cancelled booking.');
    }

    public function test_pending_and_no_show_bookings_accept_payments(): void
    {
        $pending = $this->booking(['status' => ReservationStatus::Pending]);
        $noShow = $this->booking(['status' => ReservationStatus::NoShow, 'start_date' => '2026-12-01', 'end_date' => '2026-12-02']);

        $this->payments->record($pending, 200, PaymentMethod::GCash, $this->staff);
        $this->payments->record($noShow, 200, PaymentMethod::Cash, $this->staff);

        $this->assertSame(2, Payment::count());
    }

    public function test_late_and_damage_fees_raise_the_balance_after_return(): void
    {
        $reservation = Reservation::factory()->ongoing()->create([
            'start_date' => '2026-11-30', 'end_date' => '2026-12-02', 'daily_rate' => 500, 'odometer_out' => 100,
        ]);
        $this->payments->record($reservation, 1500, PaymentMethod::Cash, $this->staff);

        app(ReservationService::class)->recordReturn($reservation, 200, $this->staff, null, 250);

        $reservation->refresh();
        $this->assertSame('2750.00', $reservation->total_amount, '1,500 + 2 late days × 500 + 250 damage');
        $this->assertSame(1250.0, $reservation->balance());
        $this->assertSame(PaymentStatus::Partial, $reservation->paymentStatus());
    }

    public function test_paid_amount_can_come_from_a_preloaded_sum(): void
    {
        $reservation = $this->booking();
        $this->payments->record($reservation, 300, PaymentMethod::Cash, $this->staff);

        $loaded = Reservation::withSum('payments', 'amount')->find($reservation->id);

        $this->assertSame(300.0, $loaded->paidAmount());
    }
}
