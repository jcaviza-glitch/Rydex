<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Exceptions\PaymentException;
use App\Http\Requests\GiveRefundRequest;
use App\Http\Requests\PaymentFilterRequest;
use App\Http\Requests\RecordPaymentRequest;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Reservation;
use App\Services\PaymentService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    /**
     * Payments or refunds (by tab), with received / refunded / net totals for the same filters.
     */
    public function index(PaymentFilterRequest $request): View
    {
        $filters = $request->filters();
        $type = $request->query('type') === 'refunds' ? 'refunds' : 'payments';

        $received = (float) Payment::filter($filters)->sum('amount');
        $refunded = (float) Refund::filter($filters)->sum('amount');

        $items = $type === 'refunds'
            ? Refund::with(['reservation.customer', 'refunder'])->filter($filters)->latest('refunded_at')
            : Payment::with(['reservation.customer', 'receiver'])->filter($filters)->latest('paid_at');

        return view('payments.index', [
            'type' => $type,
            'items' => $items->paginate(20)->withQueryString(),
            'totals' => ['received' => $received, 'refunded' => $refunded, 'net' => round($received - $refunded, 2)],
            'filters' => $filters,
            'methods' => PaymentMethod::options(),
        ]);
    }

    public function store(RecordPaymentRequest $request, Reservation $reservation): RedirectResponse
    {
        try {
            $payment = $this->payments->record(
                $reservation,
                $request->validated('amount'),
                $request->paymentMethod(),
                $request->user(),
                $request->validated('reference'),
                $request->validated('notes'),
            );
        } catch (PaymentException $e) {
            return redirect()->route('reservations.show', $reservation)->with('error', $e->getMessage());
        }

        return redirect()->route('reservations.show', $reservation)->with('success', sprintf(
            'Received %s by %s for %s. Balance: %s.',
            Money::format($payment->amount),
            $payment->method->label(),
            $reservation->code,
            Money::format($reservation->refresh()->balance()),
        ));
    }

    public function refund(GiveRefundRequest $request, Reservation $reservation): RedirectResponse
    {
        try {
            $refund = $this->payments->refund(
                $reservation,
                $request->validated('amount'),
                $request->paymentMethod(),
                $request->user(),
                $request->validated('reason'),
                $request->validated('reference'),
            );
        } catch (PaymentException $e) {
            return redirect()->route('reservations.show', $reservation)->with('error', $e->getMessage());
        }

        return redirect()->route('reservations.show', $reservation)->with('success', sprintf(
            'Refunded %s by %s for %s.',
            Money::format($refund->amount),
            $refund->method->label(),
            $reservation->code,
        ));
    }
}
