@php
    use App\Enums\PaymentMethod;
    use App\Support\DateRange;
    use App\Support\Money;

    $range = DateRange::format($from, $to);
    $query = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
    $title = $report === 'rentals' ? 'Rentals report' : 'Revenue report';
    $presets = [
        'This month' => [today()->startOfMonth(), today()],
        'Last month' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
        'Last 30 days' => [today()->subDays(29), today()],
        'This year' => [today()->startOfYear(), today()],
    ];
@endphp
<x-layouts.admin :title="$title">
    <x-page-header title="Reports" :description="'Revenue and rentals for '.$range.'.'" class="print:hidden">
        <x-slot:actions>
            <x-button type="button" variant="secondary" icon="printer" onclick="window.print()">Print</x-button>
        </x-slot>
    </x-page-header>

    {{-- Controls (screen only) --}}
    <div class="print:hidden">
        <nav aria-label="Report" class="mb-6 flex gap-1 border-b border-line">
            @foreach (['revenue' => 'Revenue', 'rentals' => 'Rentals'] as $key => $label)
                @php
                    $active = $report === $key;
                @endphp
                <a href="{{ route('reports.index', [...$query, 'report' => $key]) }}" @if ($active) aria-current="page" @endif
                   @class(['relative px-3 py-3 text-sm font-medium transition-colors', 'text-text' => $active, 'text-muted hover:text-text' => ! $active])>
                    {{ $label }}
                    @if ($active)
                        <span class="absolute inset-x-3 -bottom-px h-0.5 bg-red" aria-hidden="true"></span>
                    @endif
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('reports.index') }}" class="mb-4 flex flex-col gap-3 rounded-md border border-line bg-surface p-4 sm:flex-row sm:flex-wrap sm:items-end">
            <input type="hidden" name="report" value="{{ $report }}">
            <x-field.input name="from" type="date" label="From" :value="$from->toDateString()" class="num" />
            <x-field.input name="to" type="date" label="To" :value="$to->toDateString()" class="num" />
            <x-button variant="secondary" icon="arrow-path">Update</x-button>
        </form>

        <div class="mb-8 flex flex-wrap gap-2">
            @foreach ($presets as $label => [$presetFrom, $presetTo])
                @php
                    $isCurrent = $presetFrom->isSameDay($from) && $presetTo->isSameDay($to);
                @endphp
                <a href="{{ route('reports.index', ['report' => $report, 'from' => $presetFrom->toDateString(), 'to' => $presetTo->toDateString()]) }}"
                   @class(['rounded-full border px-3 py-1 text-sm transition-colors', 'border-maroon bg-maroon text-text' => $isCurrent, 'border-line text-muted hover:text-text' => ! $isCurrent])>{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <article class="print-sheet">
        {{-- Print heading --}}
        <header class="mb-6 hidden border-b pb-3 print:block">
            <p class="font-display text-2xl font-bold tracking-wide uppercase">{{ config('app.name') }}</p>
            <h1 class="text-xl font-semibold">{{ $title }}: {{ $range }}</h1>
            <p class="text-sm">Printed {{ now()->format('j M Y, g:i A') }} by {{ auth()->user()->name }}</p>
        </header>

        @if ($report === 'revenue')
            @php($totals = $data['totals'])
            <dl class="mb-6 grid grid-cols-2 overflow-hidden rounded-md border border-line bg-surface sm:grid-cols-4">
                @foreach (['Received' => $totals['received'], 'Refunded' => $totals['refunds'], 'Net revenue' => $totals['net'], 'Days with payments' => count($data['days'])] as $label => $value)
                    <div @class(['px-4 py-4', 'border-l border-line' => ! $loop->first, 'max-sm:border-t' => $loop->index >= 2])>
                        <dt class="label-caps">{{ $label }}</dt>
                        <dd class="mt-1 font-display text-2xl font-bold">{{ is_int($value) ? $value : Money::format($value) }}</dd>
                    </div>
                @endforeach
            </dl>

            @if (empty($data['days']))
                <x-empty-state title="No payments in this period" icon="banknotes">Choose another date range.</x-empty-state>
            @else
                <x-table>
                    <x-slot:head>
                        <th scope="col">Date</th>
                        @foreach (PaymentMethod::cases() as $method)
                            <th scope="col" class="text-right">{{ $method->label() }}</th>
                        @endforeach
                        <th scope="col" class="text-right">Refunds</th>
                        <th scope="col" class="text-right">Net</th>
                    </x-slot>
                    @foreach ($data['days'] as $day)
                        <tr>
                            <td class="num whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($day['date'])->format('D j M Y') }}</td>
                            @foreach (PaymentMethod::cases() as $method)
                                <td class="num text-right {{ $day[$method->value] == 0 ? 'text-muted' : '' }}">{{ Money::format($day[$method->value]) }}</td>
                            @endforeach
                            <td class="num text-right {{ $day['refunds'] == 0 ? 'text-muted' : 'text-red-soft' }}">{{ $day['refunds'] > 0 ? '−'.Money::format($day['refunds']) : Money::format(0) }}</td>
                            <td class="num text-right font-medium">{{ Money::format($day['net']) }}</td>
                        </tr>
                    @endforeach
                    <tr class="border-t-2 border-line bg-surface font-semibold">
                        <td>Total</td>
                        @foreach (PaymentMethod::cases() as $method)
                            <td class="num text-right">{{ Money::format($totals[$method->value]) }}</td>
                        @endforeach
                        <td class="num text-right">{{ $totals['refunds'] > 0 ? '−'.Money::format($totals['refunds']) : Money::format(0) }}</td>
                        <td class="num text-right">{{ Money::format($totals['net']) }}</td>
                    </tr>
                </x-table>
            @endif
        @else
            @php($totals = $data['totals'])
            <dl class="mb-6 grid grid-cols-2 overflow-hidden rounded-md border border-line bg-surface sm:grid-cols-4">
                @foreach (['Rentals' => $totals['rentals'], 'Rental days' => $totals['days'], 'Charged' => Money::format($totals['charged']), 'Collected' => Money::format($totals['collected'])] as $label => $value)
                    <div @class(['px-4 py-4', 'border-l border-line' => ! $loop->first, 'max-sm:border-t' => $loop->index >= 2])>
                        <dt class="label-caps">{{ $label }}</dt>
                        <dd class="num mt-1 font-display text-2xl font-bold">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
            @if ($totals['cancelled'] > 0)
                <p class="mb-4 text-sm text-muted">{{ $totals['cancelled'] }} cancelled {{ \Illuminate\Support\Str::plural('booking', $totals['cancelled']) }} or no-shows are listed but not counted as rentals. Collected is net of refunds.</p>
            @endif

            @if ($data['reservations']->isEmpty())
                <x-empty-state title="No rentals in this period" icon="calendar-days">Choose another date range.</x-empty-state>
            @else
                <x-table>
                    <x-slot:head>
                        <th scope="col">Reservation</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Motorcycle</th>
                        <th scope="col">Dates</th>
                        <th scope="col" class="text-right">Days</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Total</th>
                        <th scope="col" class="text-right">Paid</th>
                    </x-slot>
                    @foreach ($data['reservations'] as $reservation)
                        <tr>
                            <td><a href="{{ route('reservations.show', $reservation) }}" class="num font-display font-semibold tracking-wide hover:text-red-soft">{{ $reservation->code }}</a></td>
                            <td>{{ $reservation->customer->full_name }}</td>
                            <td>{{ $reservation->motorcycle->name() }} <span class="num text-muted">{{ $reservation->motorcycle->plate_number }}</span></td>
                            <td class="num whitespace-nowrap">{{ $reservation->period() }}</td>
                            <td class="num text-right">{{ $reservation->rental_days }}</td>
                            <td>{{ $reservation->status->label() }}@if ($reservation->late_days > 0), <span class="num">{{ $reservation->late_days }}</span> late @endif</td>
                            <td class="num text-right">{{ Money::format($reservation->total_amount) }}</td>
                            <td class="num text-right">{{ Money::format($reservation->paidAmount()) }}</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        @endif
    </article>
</x-layouts.admin>
