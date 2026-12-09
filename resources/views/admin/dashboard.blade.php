@php
    use App\Enums\ReservationStatus as Status;
    use App\Support\Money;

    $hour = now()->hour;
    $greeting = match (true) {
        $hour < 12 => 'Good morning',
        $hour < 18 => 'Good afternoon',
        default => 'Good evening',
    };

    // Status slices in the validated colour order (amber, red, slate, green, neutral "other").
    $statusSlices = [
        ['label' => 'Pending', 'value' => $byStatus[Status::Pending->value], 'color' => '#B07F2A'],
        ['label' => 'Confirmed', 'value' => $byStatus[Status::Confirmed->value], 'color' => '#C2304A'],
        ['label' => 'Completed', 'value' => $byStatus[Status::Completed->value], 'color' => '#7A8BD0'],
        ['label' => 'On rent', 'value' => $byStatus[Status::Ongoing->value], 'color' => '#4FA877'],
        ['label' => 'Cancelled or no-show', 'value' => $byStatus[Status::Cancelled->value] + $byStatus[Status::NoShow->value], 'color' => '#5E5658'],
    ];
    $statusTotal = array_sum(array_column($statusSlices, 'value'));
    $revenueTotal = array_sum(array_column($monthlyRevenue, 'value'));
    $averageUse = count($utilisation) ? round(array_sum(array_column($utilisation, 'percent')) / count($utilisation)) : 0;
@endphp
<x-layouts.admin title="Dashboard">
    <x-page-header title="Dashboard" :description="$greeting.', '.\Illuminate\Support\Str::before(auth()->user()->name, ' ').'. Here is the shop today.'">
        <x-slot:actions>
            <x-button :href="route('reservations.create', ['walk_in' => 1])" variant="secondary" icon="key">Walk-in rental</x-button>
            <x-button :href="route('reservations.create')" icon="plus">New reservation</x-button>
        </x-slot>
    </x-page-header>

    {{-- KPI tiles --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4 [&>*]:min-w-0">
        <x-stat-tile label="Available now" :value="$fleet['available']" icon="check-circle" :href="route('motorcycles.index', ['status' => 'available'])" hint="Ready to rent" />
        <x-stat-tile label="On rent" :value="$fleet['on_rent']" icon="key" :href="route('reservations.index', ['tab' => 'on_rent'])" hint="Out with customers" />
        <x-stat-tile label="In maintenance" :value="$fleet['maintenance']" icon="wrench-screwdriver" :href="route('maintenance.index', ['status' => 'open'])" hint="In the workshop" />
        <x-stat-tile label="Overdue" :value="$overdue->count()" icon="exclamation-triangle" :href="route('reservations.index', ['tab' => 'overdue'])" :alert="$overdue->isNotEmpty()" :hint="$overdue->isEmpty() ? 'Nothing late' : 'Past their return date'" />
        <x-stat-tile label="Pick-ups today" :value="$pickUps->count()" icon="arrow-right-start-on-rectangle" hint="Confirmed, starting today" />
        <x-stat-tile label="Returns today" :value="$returns->count()" icon="arrow-uturn-left" hint="Due back today" />
        <x-stat-tile label="Revenue this month" :value="Money::format($revenueThisMonth)" icon="banknotes" :href="route('payments.index', ['from' => today()->startOfMonth()->toDateString(), 'to' => today()->toDateString()])" hint="Payments less refunds" />
        <x-stat-tile label="Pending online" :value="$pendingCount" icon="inbox-arrow-down" :href="route('reservations.index', ['tab' => 'pending'])" :hint="$pendingCount ? 'Waiting for a call back' : 'All answered'" />
    </div>

    {{-- Today --}}
    <div class="mt-8 grid items-start gap-6 lg:grid-cols-2 [&>*]:min-w-0">
        @foreach ([
            ['title' => 'Pick-ups today', 'items' => $pickUps, 'empty' => 'No pick-ups today.', 'action' => 'Check out', 'date' => fn ($r) => 'Until '.$r->end_date->format('j M')],
            ['title' => 'Returns today', 'items' => $returns, 'empty' => 'No returns due today.', 'action' => 'Record return', 'date' => fn ($r) => 'Out since '.$r->start_date->format('j M')],
            ['title' => 'Overdue rentals', 'items' => $overdue, 'empty' => 'No rentals are late.', 'action' => 'Open', 'date' => fn ($r) => 'Due '.$r->end_date->format('j M').', '.$r->lateChargeOn()['days'].' '.\Illuminate\Support\Str::plural('day', $r->lateChargeOn()['days']).' late'],
            ['title' => 'Pending online bookings', 'items' => $pending, 'empty' => 'No online requests waiting.', 'action' => 'Review', 'date' => fn ($r) => $r->period()],
        ] as $list)
            <x-card :title="$list['title']" :padded="false">
                @if ($list['title'] === 'Pending online bookings' && $pendingCount > 0)
                    <x-slot:actions>
                        <x-button :href="route('reservations.index', ['tab' => 'pending'])" variant="ghost" size="sm">View all {{ $pendingCount }}</x-button>
                    </x-slot>
                @endif
                @if ($list['items']->isEmpty())
                    <p class="px-5 py-6 text-muted">{{ $list['empty'] }}</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($list['items']->take(\App\Queries\DashboardMetrics::LIST_LIMIT) as $reservation)
                            <li class="flex items-center justify-between gap-4 px-5 py-3">
                                <div class="min-w-0">
                                    <p class="truncate font-medium">{{ $reservation->customer->full_name }}</p>
                                    <p class="num truncate text-sm text-muted">
                                        <span class="font-display font-semibold tracking-wide text-text/80">{{ $reservation->code }}</span>
                                        {{ $reservation->motorcycle->plate_number }} · {{ ($list['date'])($reservation) }}
                                    </p>
                                </div>
                                <x-button :href="route('reservations.show', $reservation)" size="sm" :variant="$list['title'] === 'Overdue rentals' ? 'danger' : 'secondary'">{{ $list['action'] }}</x-button>
                            </li>
                        @endforeach
                    </ul>
                    @if ($list['items']->count() > \App\Queries\DashboardMetrics::LIST_LIMIT && $list['title'] !== 'Pending online bookings')
                        <p class="border-t border-line px-5 py-3 text-sm text-muted">And {{ $list['items']->count() - \App\Queries\DashboardMetrics::LIST_LIMIT }} more.</p>
                    @endif
                @endif
            </x-card>
        @endforeach
    </div>

    {{-- Charts --}}
    <div class="mt-8 grid gap-6 lg:grid-cols-3 [&>*]:min-w-0">
        <x-chart-card
            class="lg:col-span-2"
            title="Monthly revenue"
            :description="'Payments less refunds, last 12 months. Total '.Money::format($revenueTotal).'.'"
            :spec="['type' => 'revenue', 'labels' => array_map(fn ($m) => \Illuminate\Support\Str::before($m['label'], ' '), $monthlyRevenue), 'values' => array_column($monthlyRevenue, 'value')]"
            height="h-80"
            summary="Bar chart of net revenue per month for the last 12 months. The current month is highlighted."
        >
            <x-slot:table>
                <thead><tr><th>Month</th><th class="text-right">Net revenue</th></tr></thead>
                <tbody>
                    @foreach ($monthlyRevenue as $month)
                        <tr><td>{{ $month['label'] }}</td><td class="text-right">{{ Money::format($month['value']) }}</td></tr>
                    @endforeach
                </tbody>
            </x-slot>
        </x-chart-card>

        <x-chart-card
            title="Reservations by status"
            :description="'Bookings starting in '.today()->year.'.'"
            :spec="['type' => 'status', 'labels' => array_column($statusSlices, 'label'), 'values' => array_column($statusSlices, 'value'), 'colors' => array_column($statusSlices, 'color')]"
            height="h-44"
            summary="Doughnut chart of this year's reservations by status."
        >
            <ul class="mt-5 space-y-2 text-sm">
                @foreach ($statusSlices as $slice)
                    <li class="flex items-center justify-between gap-3">
                        <span class="flex items-center gap-2 text-muted">
                            <span class="size-2.5 shrink-0 rounded-sm" style="background-color: {{ $slice['color'] }}" aria-hidden="true"></span>
                            {{ $slice['label'] }}
                        </span>
                        <span class="num font-medium">{{ $slice['value'] }}</span>
                    </li>
                @endforeach
                <li class="flex items-center justify-between gap-3 border-t border-line pt-2">
                    <span class="text-muted">Total</span>
                    <span class="num font-medium">{{ $statusTotal }}</span>
                </li>
            </ul>
            <x-slot:table>
                <thead><tr><th>Status</th><th class="text-right">Reservations</th></tr></thead>
                <tbody>
                    @foreach ($statusSlices as $slice)
                        <tr><td>{{ $slice['label'] }}</td><td class="text-right">{{ $slice['value'] }}</td></tr>
                    @endforeach
                </tbody>
            </x-slot>
        </x-chart-card>

        <x-chart-card
            title="Most rented this year"
            description="Top 5 motorcycles by rental days."
            :spec="['type' => 'top', 'labels' => array_map(fn ($m) => [$m['name'], $m['plate']], $topMotorcycles), 'values' => array_column($topMotorcycles, 'days')]"
            height="h-72"
            summary="Horizontal bar chart of the five motorcycles with the most rental days this year."
        >
            @if (empty($topMotorcycles))
                <p class="text-sm text-muted">No rentals yet this year.</p>
            @endif
            <x-slot:table>
                <thead><tr><th>Motorcycle</th><th class="text-right">Rental days</th></tr></thead>
                <tbody>
                    @foreach ($topMotorcycles as $bike)
                        <tr><td>{{ $bike['name'] }} ({{ $bike['plate'] }})</td><td class="text-right">{{ $bike['days'] }}</td></tr>
                    @endforeach
                </tbody>
            </x-slot>
        </x-chart-card>

        <x-chart-card
            class="lg:col-span-2"
            title="Fleet utilisation"
            :description="'Share of the fleet out on rent each day, last 30 days. Average '.$averageUse.'%.'"
            :spec="['type' => 'utilisation', 'labels' => array_column($utilisation, 'label'), 'values' => array_column($utilisation, 'percent')]"
            height="h-72"
            summary="Line chart of the percentage of the fleet on rent each day for the last 30 days."
        >
            <x-slot:table>
                <thead><tr><th>Day</th><th class="text-right">On rent</th><th class="text-right">Utilisation</th></tr></thead>
                <tbody>
                    @foreach ($utilisation as $day)
                        <tr><td>{{ $day['label'] }}</td><td class="text-right">{{ $day['on_rent'] }}</td><td class="text-right">{{ $day['percent'] }}%</td></tr>
                    @endforeach
                </tbody>
            </x-slot>
        </x-chart-card>
    </div>
</x-layouts.admin>
