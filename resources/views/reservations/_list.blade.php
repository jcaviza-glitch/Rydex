{{--
    Compact reservation list for detail pages. Expects $items (reservations with the relation named by $show loaded),
    $show ('customer' or 'motorcycle'), and $empty (text when there is nothing to list).
--}}
@if ($items->isEmpty())
    <p class="text-muted">{{ $empty }}</p>
@else
    <ul class="-my-3 divide-y divide-line">
        @foreach ($items as $item)
            <li class="relative flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5 py-3">
                <div class="min-w-0">
                    <a href="{{ route('reservations.show', $item) }}" class="num font-display font-semibold tracking-wide after:absolute after:inset-0 hover:text-red-soft">{{ $item->code }}</a>
                    <p class="truncate text-sm text-muted">
                        {{ $show === 'customer' ? $item->customer->full_name : $item->motorcycle->name().' ('.$item->motorcycle->plate_number.')' }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <span class="num">{{ $item->period() }}</span>
                    <x-money :amount="$item->total_amount" class="text-muted" />
                    <x-reservation-status :reservation="$item" />
                </div>
            </li>
        @endforeach
    </ul>
@endif
