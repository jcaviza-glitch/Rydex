@php
    $tabs = [
        'all' => 'All',
        'pending' => 'Pending',
        'upcoming' => 'Upcoming',
        'on_rent' => 'On rent',
        'overdue' => 'Overdue',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];
@endphp
<x-layouts.admin title="Reservations">
    <x-page-header title="Reservations" description="Bookings from request to return.">
        <x-slot:actions>
            <x-button :href="route('reservations.create', ['walk_in' => 1])" variant="secondary" icon="key">Walk-in rental</x-button>
            <x-button :href="route('reservations.create')" icon="plus">New reservation</x-button>
        </x-slot>
    </x-page-header>

    {{-- Tabs: the active one carries the redline. --}}
    <nav aria-label="Reservation status" class="-mx-4 mb-6 overflow-x-auto border-b border-line px-4 sm:mx-0 sm:px-0">
        <ul class="flex min-w-max gap-1">
            @foreach ($tabs as $key => $label)
                @php($active = $tab === $key)
                <li>
                    <a
                        href="{{ route('reservations.index', array_filter(['tab' => $key === 'all' ? null : $key, 'q' => $search ?: null])) }}"
                        @if ($active) aria-current="page" @endif
                        @class([
                            'relative flex items-center gap-2 px-3 py-3 text-sm font-medium transition-colors duration-150',
                            'text-text' => $active,
                            'text-muted hover:text-text' => ! $active,
                        ])
                    >
                        {{ $label }}
                        <span @class([
                            'num rounded px-1.5 py-px text-xs',
                            'bg-red/15 text-red-soft' => $key === 'overdue' && $counts[$key] > 0,
                            'bg-surface-2 text-muted' => ! ($key === 'overdue' && $counts[$key] > 0),
                        ])>{{ $counts[$key] }}</span>
                        @if ($active)
                            <span class="absolute inset-x-3 -bottom-px h-0.5 bg-red" aria-hidden="true"></span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <form method="GET" action="{{ route('reservations.index') }}" role="search" class="mb-6 flex max-w-xl gap-2">
        @if ($tab !== 'all')
            <input type="hidden" name="tab" value="{{ $tab }}">
        @endif
        <div class="flex-1">
            <x-field.input name="q" :value="$search" placeholder="Code, customer or plate" aria-label="Search reservations" />
        </div>
        <x-button variant="secondary" icon="magnifying-glass">Search</x-button>
        @if ($search !== '')
            <x-button :href="route('reservations.index', array_filter(['tab' => $tab === 'all' ? null : $tab]))" variant="ghost">Clear</x-button>
        @endif
    </form>

    @error('cancelled_reason')
        <p role="alert" class="mb-6 flex items-center gap-2 rounded-md border border-red/50 bg-surface px-4 py-3">
            @svg('heroicon-o-exclamation-triangle', 'size-5 shrink-0 text-red-soft') {{ $message }} The booking was not cancelled.
        </p>
    @enderror

    @if ($reservations->isEmpty())
        <x-empty-state :title="$search !== '' ? 'No reservations match' : 'Nothing here yet'" icon="calendar-days">
            @if ($search !== '')
                Try the reservation code, part of the customer's name, or the plate number.
            @else
                @switch($tab)
                    @case('pending') Online booking requests waiting for a call back show here. @break
                    @case('upcoming') Confirmed bookings that have not been picked up show here. @break
                    @case('on_rent') Motorcycles currently out with customers show here. @break
                    @case('overdue') No rentals are late. @break
                    @case('completed') Returned rentals show here. @break
                    @case('cancelled') Cancelled bookings and no-shows show here. @break
                    @default Create a reservation or start a walk-in rental.
                @endswitch
            @endif
            @if ($tab === 'all' && $search === '')
                <x-slot:action>
                    <x-button :href="route('reservations.create')" icon="plus">New reservation</x-button>
                </x-slot>
            @endif
        </x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <th scope="col">Reservation</th>
                <th scope="col" class="hidden md:table-cell">Motorcycle</th>
                <th scope="col" class="hidden sm:table-cell">Dates</th>
                <th scope="col" class="hidden text-right lg:table-cell">Total</th>
                <th scope="col" class="hidden sm:table-cell">Status</th>
                <th scope="col"><span class="sr-only">{{ $tab === 'pending' ? 'Actions' : 'Open' }}</span></th>
            </x-slot>

            @foreach ($reservations as $reservation)
                <tr class="relative">
                    <td>
                        <a href="{{ route('reservations.show', $reservation) }}" class="num font-display text-base font-semibold tracking-wide after:absolute after:inset-0 focus-visible:outline-none">{{ $reservation->code }}</a>
                        <p class="text-sm text-muted">{{ $reservation->customer->full_name }}</p>
                        <div class="mt-1.5 space-y-1.5 sm:hidden">
                            <p class="num text-sm">{{ $reservation->period() }}</p>
                            <x-reservation-status :reservation="$reservation" />
                        </div>
                    </td>
                    <td class="hidden md:table-cell">
                        <p>{{ $reservation->motorcycle->name() }}</p>
                        <p class="num text-sm text-muted">{{ $reservation->motorcycle->plate_number }}</p>
                    </td>
                    <td class="hidden sm:table-cell">
                        <p class="num">{{ $reservation->period() }}</p>
                        <p class="num text-sm text-muted">{{ $reservation->rental_days }} {{ \Illuminate\Support\Str::plural('day', $reservation->rental_days) }}</p>
                    </td>
                    <td class="hidden text-right lg:table-cell">
                        <x-money :amount="$reservation->total_amount" />
                        @unless ($reservation->status === \App\Enums\ReservationStatus::Cancelled)
                            @php($paymentStatus = $reservation->paymentStatus())
                            <p @class(['mt-1 text-xs', 'text-green' => $paymentStatus === \App\Enums\PaymentStatus::Paid, 'text-amber' => $paymentStatus === \App\Enums\PaymentStatus::Partial, 'text-muted' => $paymentStatus === \App\Enums\PaymentStatus::Unpaid])>{{ $paymentStatus->label() }}</p>
                        @endunless
                    </td>
                    <td class="hidden sm:table-cell"><x-reservation-status :reservation="$reservation" /></td>
                    @if ($tab === 'pending')
                        <td class="relative z-10 w-px whitespace-nowrap">
                            <div class="flex justify-end gap-2">
                                <form method="POST" action="{{ route('reservations.confirm', $reservation) }}">
                                    @csrf
                                    <input type="hidden" name="from_list" value="1">
                                    <x-button size="sm" icon="check">Confirm</x-button>
                                </form>
                                <x-confirm-dialog :action="route('reservations.cancel', $reservation)" title="Cancel {{ $reservation->code }}?" confirm="Cancel booking">
                                    <x-slot:trigger>
                                        <x-button type="button" size="sm" variant="ghost">Cancel</x-button>
                                    </x-slot>
                                    {{ $reservation->customer->full_name }}, {{ $reservation->motorcycle->name() }}, {{ $reservation->period() }}.
                                    <x-slot:fields>
                                        <input type="hidden" name="from_list" value="1">
                                        <x-field.textarea name="cancelled_reason" label="Reason" rows="2" required placeholder="e.g. Could not reach the customer" />
                                    </x-slot>
                                </x-confirm-dialog>
                            </div>
                        </td>
                    @else
                        <td class="w-10 text-muted">@svg('heroicon-m-chevron-right', 'size-5')</td>
                    @endif
                </tr>
            @endforeach

            @if ($reservations->hasPages())
                <x-slot:footer>{{ $reservations->links() }}</x-slot>
            @endif
        </x-table>
    @endif
</x-layouts.admin>
