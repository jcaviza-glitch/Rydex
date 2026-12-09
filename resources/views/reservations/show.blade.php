@php
    use App\Enums\ReservationStatus as Status;

    $status = $reservation->status;
    $customer = $reservation->customer;
    $motorcycle = $reservation->motorcycle;
    $licence = $customer->licenceStatus();
    $late = $status === Status::Ongoing ? $reservation->lateChargeOn() : null;
    $canCheckOut = $status === Status::Confirmed && ! $reservation->start_date->isFuture() && ! $reservation->end_date->lt(today());
    $canNoShow = $status === Status::Confirmed && $reservation->start_date->lt(today());
    $statusLine = match ($status) {
        Status::Pending => 'Online request waiting to be confirmed. Call the customer, then confirm or cancel.',
        Status::Confirmed => $reservation->start_date->isFuture()
            ? 'Confirmed. Pick-up on '.$reservation->start_date->format('l, j M').'.'
            : ($canCheckOut ? 'Confirmed and due for pick-up.' : 'The booked dates have passed without a pick-up.'),
        Status::Ongoing => $reservation->isOverdue()
            ? 'Overdue since '.$reservation->end_date->format('j M').'. Contact the customer.'
            : 'Out with the customer, due back '.$reservation->end_date->format('l, j M').'.',
        Status::Completed => 'Returned on '.$reservation->returned_at->format('j M Y').'.',
        Status::Cancelled => 'Cancelled.',
        Status::NoShow => 'The customer did not pick up the motorcycle.',
    };
@endphp
<x-layouts.admin :title="$reservation->code">
    <x-page-header :title="$reservation->code" :description="$statusLine">
        <x-slot:actions>
            @if ($status === Status::Pending)
                <x-confirm-dialog :action="route('reservations.confirm', $reservation)" title="Confirm {{ $reservation->code }}?" confirm="Confirm booking" variant="primary" dismiss="Not yet">
                    <x-slot:trigger>
                        <x-button type="button" icon="check">Confirm booking</x-button>
                    </x-slot>
                    Confirm only after you have spoken to {{ $customer->full_name }}. The motorcycle stays held for {{ $reservation->period() }}.
                </x-confirm-dialog>
            @endif

            @if ($canCheckOut)
                <x-confirm-dialog :action="route('reservations.check-out', $reservation)" title="Check out {{ $motorcycle->plate_number }}" confirm="Hand over the keys" variant="primary" dismiss="Not now" :open="$errors->has('odometer_out')">
                    <x-slot:trigger>
                        <x-button type="button" icon="key">Check out</x-button>
                    </x-slot>
                    Check {{ $customer->full_name }}'s driver's licence ({{ $customer->license_number }}) and note the odometer before handing over the keys.
                    <x-slot:fields>
                        <x-field.input name="odometer_out" type="number" label="Odometer (km)" required min="0" inputmode="numeric" class="num" />
                    </x-slot>
                </x-confirm-dialog>
            @endif

            @if ($status === Status::Ongoing)
                <x-confirm-dialog :action="route('reservations.return', $reservation)" title="Record return of {{ $motorcycle->plate_number }}" confirm="Record return" variant="primary" dismiss="Not now" :open="$errors->hasAny(['odometer_in', 'damage_fee', 'return_condition'])">
                    <x-slot:trigger>
                        <x-button type="button" icon="arrow-uturn-left">Record return</x-button>
                    </x-slot>
                    @if ($late['days'] > 0)
                        Returned today, {{ $late['days'] }} {{ \Illuminate\Support\Str::plural('day', $late['days']) }} late: a late fee of <x-money :amount="$late['fee']" class="text-text" /> is added.
                    @else
                        Returned on time. No late fee.
                    @endif
                    <x-slot:fields>
                        <x-field.input name="odometer_in" type="number" label="Odometer (km)" required :min="$reservation->odometer_out" inputmode="numeric" class="num" :hint="'At check-out: '.number_format($reservation->odometer_out).' km'" />
                        <x-field.input name="damage_fee" type="number" label="Damage fee" prefix="₱" min="0" step="0.01" class="num" hint="Leave blank if there is no damage." />
                        <x-field.textarea name="return_condition" label="Condition notes" rows="2" placeholder="Scratches, missing items, fuel level" />
                    </x-slot>
                </x-confirm-dialog>
            @endif

            @if ($canNoShow)
                <x-confirm-dialog :action="route('reservations.no-show', $reservation)" title="Mark {{ $reservation->code }} as a no-show?" confirm="Mark as no-show" dismiss="Not now">
                    <x-slot:trigger>
                        <x-button type="button" variant="secondary" icon="user-minus">Mark as no-show</x-button>
                    </x-slot>
                    The customer did not pick up the motorcycle. Its dates become free for other bookings.
                </x-confirm-dialog>
            @endif

            @if (in_array($status, [Status::Pending, Status::Confirmed], true))
                <x-confirm-dialog :action="route('reservations.cancel', $reservation)" title="Cancel {{ $reservation->code }}?" confirm="Cancel booking" :open="$errors->has('cancelled_reason')">
                    <x-slot:trigger>
                        <x-button type="button" variant="danger" icon="x-mark">Cancel</x-button>
                    </x-slot>
                    The motorcycle's dates become free for other bookings.
                    @if ($reservation->paidAmount() > 0)
                        <x-money :amount="$reservation->paidAmount()" class="text-text" /> has been paid; you can give a refund from this page after cancelling.
                    @endif
                    <x-slot:fields>
                        <x-field.textarea name="cancelled_reason" label="Reason" rows="2" required placeholder="e.g. Customer changed plans" />
                    </x-slot>
                </x-confirm-dialog>
            @endif
        </x-slot>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="space-y-6">
            {{-- Booking --}}
            <x-card>
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="label-caps">Rental period</p>
                        <p class="num mt-1 font-display text-3xl leading-tight font-bold">{{ $reservation->period() }}</p>
                        <p class="num text-muted">{{ $reservation->rental_days }} {{ \Illuminate\Support\Str::plural('day', $reservation->rental_days) }}, {{ $reservation->start_date->format('D') }} to {{ $reservation->end_date->format('D') }}</p>
                    </div>
                    <x-reservation-status :reservation="$reservation" />
                </div>

                @if ($status === Status::Confirmed && $reservation->start_date->isFuture())
                    <p class="mt-5 flex items-center gap-2 text-sm text-muted">
                        @svg('heroicon-m-clock', 'size-4')
                        Check-out opens on {{ $reservation->start_date->format('j M Y') }}.
                    </p>
                @endif

                @if ($canCheckOut && $customer->license_expiry->lt($reservation->end_date))
                    <p class="mt-5 flex gap-2 rounded-md border border-red/50 px-3 py-2.5 text-sm text-red-soft">
                        @svg('heroicon-m-exclamation-triangle', 'mt-0.5 size-4 shrink-0')
                        <span>Check-out will be refused: {{ $customer->full_name }}'s licence expires on {{ $customer->license_expiry->format('j M Y') }}, before the return date ({{ $reservation->end_date->format('j M Y') }}). Update the licence details or shorten the rental first.</span>
                    </p>
                @elseif ($canCheckOut && $licence === \App\Enums\LicenceStatus::Expiring)
                    <p class="mt-5 flex gap-2 rounded-md border border-amber/40 px-3 py-2.5 text-sm text-amber">
                        @svg('heroicon-m-information-circle', 'mt-0.5 size-4 shrink-0')
                        <span>The licence expires on {{ $customer->license_expiry->format('j M Y') }}, after the return date, so check-out can go ahead. Remind the customer to renew it.</span>
                    </p>
                @endif

                @if ($status === Status::Cancelled && $reservation->cancelled_reason)
                    <p class="mt-5 rounded-md border border-line px-3 py-2.5 text-sm"><span class="text-muted">Reason:</span> {{ $reservation->cancelled_reason }}</p>
                @endif
            </x-card>

            {{-- Charges --}}
            <x-card title="Charges">
                <dl class="space-y-3">
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">
                            <span class="num">{{ $reservation->rental_days }}</span> {{ \Illuminate\Support\Str::plural('day', $reservation->rental_days) }} × <x-money :amount="$reservation->daily_rate" />
                        </dt>
                        <dd><x-money :amount="$reservation->base_amount" /></dd>
                    </div>
                    @if ($status === Status::Completed || (float) $reservation->late_fee > 0)
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Late fee <span class="num">({{ $reservation->late_days }} {{ \Illuminate\Support\Str::plural('day', $reservation->late_days) }})</span></dt>
                            <dd><x-money :amount="$reservation->late_fee" /></dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Damage fee</dt>
                            <dd><x-money :amount="$reservation->damage_fee" /></dd>
                        </div>
                    @endif
                    @if ($late && $late['days'] > 0)
                        <div class="flex justify-between gap-4 text-red-soft">
                            <dt>Late fee if returned today ({{ $late['days'] }} {{ \Illuminate\Support\Str::plural('day', $late['days']) }})</dt>
                            <dd><x-money :amount="$late['fee']" /></dd>
                        </div>
                    @endif
                    <div class="flex items-baseline justify-between gap-4 border-t border-line pt-3">
                        <dt class="font-medium">Total</dt>
                        <dd class="font-display text-2xl font-bold"><x-money :amount="$reservation->total_amount" /></dd>
                    </div>
                </dl>
            </x-card>

            @include('reservations._payments')

            {{-- Timeline --}}
            <x-card title="History">
                <ol class="relative space-y-5 border-l border-line pl-5">
                    @php
                        $events = array_filter([
                            [
                                'when' => $reservation->created_at,
                                'title' => $reservation->source === \App\Enums\ReservationSource::Online ? 'Requested online' : 'Booked',
                                'detail' => $reservation->creator ? 'by '.$reservation->creator->name : null,
                            ],
                            $reservation->checked_out_at ? [
                                'when' => $reservation->checked_out_at,
                                'title' => 'Checked out',
                                'detail' => trim(($reservation->checkedOutBy ? 'by '.$reservation->checkedOutBy->name : '').', odometer '.number_format($reservation->odometer_out).' km', ', '),
                            ] : null,
                            $reservation->returned_at ? [
                                'when' => $reservation->returned_at,
                                'title' => 'Returned',
                                'detail' => trim(($reservation->returnedBy ? 'by '.$reservation->returnedBy->name : '').', odometer '.number_format($reservation->odometer_in).' km ('.number_format($reservation->odometer_in - $reservation->odometer_out).' km ridden)', ', '),
                                'note' => $reservation->return_condition,
                            ] : null,
                            in_array($status, [Status::Cancelled, Status::NoShow], true) ? [
                                'when' => $reservation->updated_at,
                                'title' => $status === Status::Cancelled ? 'Cancelled' : 'Marked as no-show',
                                'detail' => null,
                            ] : null,
                        ]);
                    @endphp
                    @foreach ($events as $event)
                        <li class="relative">
                            <span @class(['absolute top-1.5 -left-[1.6rem] size-2.5 rounded-full ring-4 ring-surface', 'bg-red' => $loop->last, 'bg-muted' => ! $loop->last]) aria-hidden="true"></span>
                            <p class="font-medium">{{ $event['title'] }} <span class="font-normal text-muted">{{ $event['detail'] }}</span></p>
                            <p class="num text-sm text-muted">{{ $event['when']->format('j M Y, g:i A') }}</p>
                            @if (! empty($event['note']))
                                <p class="mt-1 text-sm">{{ $event['note'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card title="Customer">
                <a href="{{ route('customers.show', $customer) }}" class="font-medium hover:text-red-soft">{{ $customer->full_name }}</a>
                <p class="num text-sm text-muted"><a href="tel:{{ $customer->phone }}" class="hover:text-text">{{ $customer->formattedPhone() }}</a></p>
                <div class="mt-4 flex items-center justify-between gap-3 border-t border-line pt-4">
                    <div>
                        <p class="text-sm text-muted">Licence</p>
                        <p class="num font-medium">{{ $customer->license_number }}</p>
                    </div>
                    <x-badge :tone="$licence->tone()">{{ $licence->label() }}</x-badge>
                </div>
            </x-card>

            <x-card title="Motorcycle">
                <x-bike-photo :motorcycle="$motorcycle" class="aspect-[16/10] w-full" />
                <a href="{{ route('motorcycles.show', $motorcycle) }}" class="mt-3 block font-medium hover:text-red-soft">{{ $motorcycle->name() }}</a>
                <p class="num text-sm text-muted">{{ $motorcycle->plate_number }}, {{ $motorcycle->color }}</p>
            </x-card>

            <p class="text-sm text-muted">
                {{ $reservation->source->label() }} booking.
                <a href="{{ route('reservations.index') }}" class="text-text underline decoration-line underline-offset-4 hover:decoration-red">All reservations</a>
            </p>
        </div>
    </div>
</x-layouts.admin>
