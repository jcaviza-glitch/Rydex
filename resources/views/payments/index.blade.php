@php
    $isRefunds = $type === 'refunds';
    $tabUrl = fn (?string $tab) => route('payments.index', array_filter(array_merge($filters, ['type' => $tab])));
@endphp
<x-layouts.admin title="Payments">
    <x-page-header title="Payments" description="Money received and refunded. Record payments and refunds from a reservation's page." />

    <x-filter-bar :action="route('payments.index')" :active="filled($filters)">
        @if ($isRefunds)
            <input type="hidden" name="type" value="refunds">
        @endif
        <x-field.input name="q" label="Search" :value="$filters['q'] ?? ''" placeholder="Reservation code or customer" class="sm:min-w-60" />
        <x-field.select name="method" label="Method" :options="$methods" :value="$filters['method'] ?? ''" placeholder="All methods" />
        <x-field.input name="from" type="date" label="From" :value="$filters['from'] ?? ''" class="num" />
        <x-field.input name="to" type="date" label="To" :value="$filters['to'] ?? ''" class="num" />
    </x-filter-bar>

    {{-- Totals for the current filters --}}
    <dl class="mb-6 grid overflow-hidden rounded-md border border-line bg-surface sm:grid-cols-3">
        @foreach (['Received' => $totals['received'], 'Refunded' => $totals['refunded'], 'Net' => $totals['net']] as $label => $amount)
            <div @class(['px-4 py-4 sm:px-5', 'border-t border-line sm:border-t-0 sm:border-l' => ! $loop->first])>
                <dt class="label-caps">{{ $label }}</dt>
                <dd @class(['mt-1 font-display text-xl font-bold sm:text-3xl', 'text-red-soft' => $label === 'Refunded' && $amount > 0])>
                    <x-money :amount="$amount" />
                </dd>
            </div>
        @endforeach
    </dl>

    <nav aria-label="Payments or refunds" class="mb-6 flex gap-1 border-b border-line">
        @foreach (['payments' => 'Payments', 'refunds' => 'Refunds'] as $key => $label)
            @php
                $active = $key === $type;
            @endphp
            <a href="{{ $tabUrl($key === 'payments' ? null : $key) }}" @if ($active) aria-current="page" @endif
               @class(['relative px-3 py-3 text-sm font-medium transition-colors', 'text-text' => $active, 'text-muted hover:text-text' => ! $active])>
                {{ $label }}
                @if ($active)
                    <span class="absolute inset-x-3 -bottom-px h-0.5 bg-red" aria-hidden="true"></span>
                @endif
            </a>
        @endforeach
    </nav>

    @if ($items->isEmpty())
        <x-empty-state :title="$isRefunds ? 'No refunds' : (filled($filters) ? 'No payments match' : 'No payments yet')" :icon="$isRefunds ? 'arrow-uturn-left' : 'banknotes'">
            @if ($isRefunds)
                Refunds given on cancelled bookings and no-shows will be listed here.
            @elseif (filled($filters))
                Try a wider date range or clear the filters.
            @else
                Payments recorded on reservations will be listed here.
            @endif
        </x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <th scope="col">{{ $isRefunds ? 'Refunded' : 'Received' }}</th>
                <th scope="col">Reservation</th>
                <th scope="col" class="hidden md:table-cell">Method</th>
                <th scope="col" class="hidden lg:table-cell">{{ $isRefunds ? 'Given by' : 'Received by' }}</th>
                <th scope="col" class="text-right">Amount</th>
            </x-slot>

            @foreach ($items as $item)
                @php
                    $at = $isRefunds ? $item->refunded_at : $item->paid_at;
                    $staff = $isRefunds ? $item->refunder : $item->receiver;
                @endphp
                <tr class="relative">
                    <td class="num whitespace-nowrap">
                        {{ $at->format('j M Y') }}
                        <p class="text-sm text-muted">{{ $at->format('g:i A') }}</p>
                    </td>
                    <td>
                        <a href="{{ route('reservations.show', $item->reservation) }}" class="num font-display font-semibold tracking-wide after:absolute after:inset-0 hover:text-red-soft">{{ $item->reservation->code }}</a>
                        <p class="text-sm text-muted">{{ $item->reservation->customer->full_name }}</p>
                        @if ($isRefunds)
                            <p class="mt-0.5 text-sm">{{ $item->reason }}</p>
                        @endif
                        <p class="text-sm text-muted md:hidden">{{ $item->method->label() }}</p>
                    </td>
                    <td class="hidden md:table-cell">
                        {{ $item->method->label() }}
                        @if ($item->reference)
                            <p class="num text-sm text-muted">ref. {{ $item->reference }}</p>
                        @endif
                    </td>
                    <td class="hidden text-muted lg:table-cell">{{ $staff?->name ?? 'Former staff' }}</td>
                    <td class="text-right">
                        @if ($isRefunds)
                            <span class="num font-medium text-red-soft">−<x-money :amount="$item->amount" /></span>
                        @else
                            <x-money :amount="$item->amount" class="font-medium" />
                        @endif
                    </td>
                </tr>
            @endforeach

            @if ($items->hasPages())
                <x-slot:footer>{{ $items->links() }}</x-slot>
            @endif
        </x-table>
    @endif
</x-layouts.admin>
