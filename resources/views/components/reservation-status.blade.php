{{-- Reservation status badge; an overdue rental also gets a red "Overdue" badge. --}}
@props(['reservation'])
<span {{ $attributes->class('inline-flex flex-wrap items-center gap-1.5') }}>
    <x-badge :tone="$reservation->status->tone()">{{ $reservation->status->label() }}</x-badge>
    @if ($reservation->isOverdue())
        <x-badge tone="red">Overdue</x-badge>
    @endif
</span>
