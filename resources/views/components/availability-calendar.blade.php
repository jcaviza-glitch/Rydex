{{--
    Month grids from $from to $to. Booked days come from $booked (list of ['start' => Y-m-d, 'end' => Y-m-d]).
    Inside a publicBooking Alpine scope, free days can be clicked to choose dates and the chosen range is highlighted.
--}}
@props(['from', 'to', 'booked' => []])
@php
    $isBooked = fn (string $date) => collect($booked)->contains(fn ($r) => $date >= $r['start'] && $date <= $r['end']);
    $months = [];
    for ($month = $from->copy()->startOfMonth(); $month->lte($to); $month->addMonth()) {
        $months[] = $month->copy();
    }
@endphp
<div {{ $attributes->class('space-y-6') }}>
    <div class="grid gap-6 sm:grid-cols-2">
        @foreach ($months as $month)
            <div>
                <p class="mb-2 font-display text-lg font-semibold">{{ $month->format('F Y') }}</p>
                <div class="grid grid-cols-7 gap-1 text-center" role="group" aria-label="{{ $month->format('F Y') }}">
                    @foreach (['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'] as $weekday)
                        <span class="pb-1 text-xs text-muted" aria-hidden="true">{{ $weekday }}</span>
                    @endforeach

                    @for ($i = 1; $i < $month->dayOfWeekIso; $i++)
                        <span aria-hidden="true"></span>
                    @endfor

                    @for ($day = $month->copy(); $day->month === $month->month; $day->addDay())
                        @php
                            $date = $day->toDateString();
                            $inWindow = $day->betweenIncluded($from, $to);
                            $booked = $inWindow && $isBooked($date);
                        @endphp
                        @if (! $inWindow)
                            <span class="num grid aspect-square place-items-center rounded text-sm text-muted/30" aria-hidden="true">{{ $day->day }}</span>
                        @elseif ($booked)
                            <span class="num grid aspect-square place-items-center rounded bg-maroon/70 text-sm text-text/50 line-through" aria-label="{{ $day->format('l j F') }}, booked">{{ $day->day }}</span>
                        @else
                            <button
                                type="button"
                                @click="pick('{{ $date }}')"
                                class="num grid aspect-square place-items-center rounded border border-transparent bg-surface-2 text-sm transition-colors duration-150 hover:border-muted/50"
                                :class="isSelected('{{ $date }}') && '!border-red bg-red/15 text-text'"
                                aria-label="{{ $day->format('l j F') }}, available"
                                @if ($day->isToday()) aria-current="date" @endif
                            >
                                <span @class(['underline decoration-red decoration-2 underline-offset-4' => $day->isToday()])>{{ $day->day }}</span>
                            </button>
                        @endif
                    @endfor
                </div>
            </div>
        @endforeach
    </div>

    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-muted">
        <span class="flex items-center gap-2"><span class="size-3.5 rounded-sm bg-surface-2 ring-1 ring-line"></span> Available</span>
        <span class="flex items-center gap-2"><span class="size-3.5 rounded-sm bg-maroon/70"></span> Booked</span>
        <span class="flex items-center gap-2"><span class="size-3.5 rounded-sm border border-red bg-red/15"></span> Your dates</span>
    </div>
</div>
