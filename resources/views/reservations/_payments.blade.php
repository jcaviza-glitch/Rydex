{{-- Payments and refunds for a reservation. Expects $reservation with payments.receiver and refunds.refunder loaded. --}}
@php
    use App\Enums\ReservationStatus as Status;

    $status = $reservation->status;
    $didNotGoAhead = in_array($status, [Status::Cancelled, Status::NoShow], true);
    $received = $reservation->receivedAmount();
    $refunded = $reservation->refundedAmount();
    $paid = $reservation->paidAmount();
    $balance = $reservation->balance();
    $paymentStatus = $reservation->paymentStatus();
    $takesPayments = $status !== Status::Cancelled && $balance > 0;
    $takesRefunds = $didNotGoAhead && $paid > 0;
    $refundBadge = match (true) {
        ! $didNotGoAhead || $received <= 0 => null,
        $paid <= 0 => ['green', 'Refunded in full'],
        $refunded > 0 => ['amber', 'Partly refunded'],
        default => ['grey', 'Not refunded'],
    };
    $movements = $reservation->payments
        ->map(fn ($payment) => ['in' => true, 'at' => $payment->paid_at, 'by' => $payment->receiver, 'note' => $payment->notes, 'item' => $payment])
        ->concat($reservation->refunds->map(fn ($refund) => ['in' => false, 'at' => $refund->refunded_at, 'by' => $refund->refunder, 'note' => $refund->reason, 'item' => $refund]))
        ->sortBy('at');
@endphp
<x-card title="Payments">
    <x-slot:actions>
        @if ($refundBadge)
            <x-badge :tone="$refundBadge[0]">{{ $refundBadge[1] }}</x-badge>
        @elseif (! $didNotGoAhead)
            <x-badge :tone="$paymentStatus->tone()">{{ $paymentStatus->label() }}</x-badge>
        @endif
    </x-slot>

    @if ($didNotGoAhead)
        <div class="grid grid-cols-3 gap-4">
            @foreach (['Received' => $received, 'Refunded' => $refunded, 'Kept' => $paid] as $label => $amount)
                <div>
                    <p class="label-caps">{{ $label }}</p>
                    <p class="mt-1 font-display text-xl font-bold sm:text-2xl"><x-money :amount="$amount" /></p>
                </div>
            @endforeach
        </div>
        @if ($takesRefunds)
            <p class="mt-4 text-sm text-muted">Refund what the customer is owed. Anything not refunded is kept, for example as a cancellation fee.</p>
        @endif
    @else
        <div class="grid grid-cols-2 gap-4">
            <div>
                <p class="label-caps">Paid</p>
                <p class="mt-1 font-display text-2xl font-bold"><x-money :amount="$paid" /></p>
            </div>
            <div>
                <p class="label-caps">Balance</p>
                <p @class(['mt-1 font-display text-2xl font-bold', 'text-red-soft' => $balance > 0 && $status === Status::Completed])>
                    <x-money :amount="max(0, $balance)" />
                </p>
            </div>
        </div>
    @endif

    @if ($movements->isNotEmpty())
        <ul class="mt-5 divide-y divide-line border-t border-line">
            @foreach ($movements as $movement)
                <li class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1 py-3">
                    <div>
                        <p class="font-medium">
                            {{ $movement['in'] ? $movement['item']->method->label() : 'Refund by '.$movement['item']->method->label() }}
                            @if ($movement['item']->reference)
                                <span class="num font-normal text-muted">ref. {{ $movement['item']->reference }}</span>
                            @endif
                        </p>
                        <p class="num text-sm text-muted">
                            {{ $movement['at']->format('j M Y, g:i A') }}@if ($movement['by']), {{ $movement['in'] ? 'received' : 'given' }} by {{ $movement['by']->name }}@endif
                        </p>
                        @if ($movement['note'])
                            <p class="mt-0.5 text-sm">{{ $movement['note'] }}</p>
                        @endif
                    </div>
                    @if ($movement['in'])
                        <x-money :amount="$movement['item']->amount" class="font-medium" />
                    @else
                        <span class="num font-medium text-red-soft">−<x-money :amount="$movement['item']->amount" /></span>
                    @endif
                </li>
            @endforeach
        </ul>
    @elseif ($didNotGoAhead)
        <p class="mt-5 text-sm text-muted">Nothing was paid on this booking.</p>
    @else
        <p class="mt-5 text-sm text-muted">No payments yet. Deposits can be taken before pick-up.</p>
    @endif

    @if ($takesPayments || $takesRefunds)
        <div class="mt-5 flex flex-wrap gap-2">
            @if ($takesPayments)
                <x-confirm-dialog :action="route('reservations.payments.store', $reservation)" title="Record payment for {{ $reservation->code }}" confirm="Record payment" variant="primary" dismiss="Not now" :open="$errors->hasAny(['amount', 'method', 'reference', 'notes'])">
                    <x-slot:trigger>
                        <x-button type="button" variant="secondary" icon="banknotes">Record payment</x-button>
                    </x-slot>
                    Balance due: <x-money :amount="$balance" class="text-text" />.
                    <x-slot:fields>
                        <x-field.input name="amount" type="number" label="Amount received" prefix="₱" required min="0.01" :max="$balance" step="0.01" :value="number_format($balance, 2, '.', '')" class="num" />
                        <x-field.select name="method" label="Method" :options="\App\Enums\PaymentMethod::options()" value="cash" required />
                        <x-field.input name="reference" label="Reference number" hint="For GCash or card payments." class="num" />
                        <x-field.input name="notes" label="Notes" placeholder="e.g. Deposit" />
                    </x-slot>
                </x-confirm-dialog>
            @endif

            @if ($takesRefunds)
                <x-confirm-dialog :action="route('reservations.refunds.store', $reservation)" title="Give refund for {{ $reservation->code }}" confirm="Record refund" variant="primary" dismiss="Not now" :open="$errors->hasAny(['amount', 'method', 'reference', 'reason'])">
                    <x-slot:trigger>
                        <x-button type="button" variant="secondary" icon="arrow-uturn-left">Give refund</x-button>
                    </x-slot>
                    Up to <x-money :amount="$paid" class="text-text" /> can be refunded.
                    <x-slot:fields>
                        <x-field.input name="amount" type="number" label="Amount refunded" prefix="₱" required min="0.01" :max="$paid" step="0.01" :value="number_format($paid, 2, '.', '')" class="num" />
                        <x-field.select name="method" label="Returned by" :options="\App\Enums\PaymentMethod::options()" value="cash" required />
                        <x-field.input name="reference" label="Reference number" hint="For GCash or card refunds." class="num" />
                        <x-field.textarea name="reason" label="Reason" rows="2" required placeholder="e.g. Cancelled 5 days ahead, full refund" />
                    </x-slot>
                </x-confirm-dialog>
            @endif
        </div>
    @endif
</x-card>
