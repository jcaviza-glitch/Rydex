@php
    $statusTabs = ['' => 'All', 'open' => 'In progress', 'completed' => 'Done'];
    $current = $filters['status'] ?? '';
@endphp
<x-layouts.admin title="Maintenance">
    <x-page-header title="Maintenance" description="Work on the fleet. Start or finish maintenance from a motorcycle's page." />

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <nav aria-label="Maintenance status" class="flex gap-1 border-b border-line">
            @foreach ($statusTabs as $key => $label)
                @php($active = $current === $key)
                <a
                    href="{{ route('maintenance.index', array_filter(['status' => $key ?: null, 'q' => $filters['q'] ?? null])) }}"
                    @if ($active) aria-current="page" @endif
                    @class(['relative flex items-center gap-2 px-3 py-3 text-sm font-medium transition-colors', 'text-text' => $active, 'text-muted hover:text-text' => ! $active])
                >
                    {{ $label }}
                    @if ($key === 'open')
                        <span @class(['num rounded px-1.5 py-px text-xs', 'bg-amber/15 text-amber' => $openCount > 0, 'bg-surface-2 text-muted' => $openCount === 0])>{{ $openCount }}</span>
                    @endif
                    @if ($active)
                        <span class="absolute inset-x-3 -bottom-px h-0.5 bg-red" aria-hidden="true"></span>
                    @endif
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('maintenance.index') }}" role="search" class="flex gap-2 sm:w-96">
            @if ($current)
                <input type="hidden" name="status" value="{{ $current }}">
            @endif
            <div class="flex-1">
                <x-field.input name="q" :value="$filters['q'] ?? ''" placeholder="Plate or work done" aria-label="Search maintenance" />
            </div>
            <x-button variant="secondary" icon="magnifying-glass">Search</x-button>
        </form>
    </div>

    @if ($logs->isEmpty())
        <x-empty-state :title="filled($filters) ? 'No maintenance matches' : 'No maintenance recorded yet'" icon="wrench-screwdriver">
            @if (filled($filters))
                Try another plate or clear the search.
            @else
                Start maintenance from a motorcycle's page when it goes in for work.
            @endif
        </x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <th scope="col" class="hidden sm:table-cell">Motorcycle</th>
                <th scope="col">Work</th>
                <th scope="col" class="hidden md:table-cell">Dates</th>
                <th scope="col" class="hidden text-right sm:table-cell">Cost</th>
            </x-slot>

            @foreach ($logs as $log)
                <tr class="relative">
                    <td class="hidden sm:table-cell">
                        <a href="{{ route('motorcycles.show', $log->motorcycle) }}" class="font-medium after:absolute after:inset-0 hover:text-red-soft">{{ $log->motorcycle->name() }}</a>
                        <p class="num text-sm text-muted">{{ $log->motorcycle->plate_number }}</p>
                    </td>
                    <td class="max-sm:whitespace-normal">
                        <a href="{{ route('motorcycles.show', $log->motorcycle) }}" class="num block text-sm text-muted after:absolute after:inset-0 sm:hidden">{{ $log->motorcycle->name() }}, {{ $log->motorcycle->plate_number }}</a>
                        <p>{{ $log->description }}</p>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            @if ($log->isOpen())
                                <x-badge tone="amber">In progress</x-badge>
                                <span class="num text-sm text-muted">{{ $log->durationLabel() }}</span>
                            @else
                                <x-badge tone="green">Done</x-badge>
                            @endif
                            <span class="num text-sm text-muted md:hidden">{{ $log->started_on->format('j M') }}</span>
                            @unless ($log->isOpen() && (float) $log->cost === 0.0)
                                <x-money :amount="$log->cost" class="text-sm text-muted sm:hidden" />
                            @endunless
                        </div>
                    </td>
                    <td class="num hidden text-muted md:table-cell">
                        @if ($log->isOpen())
                            Since {{ $log->started_on->format('j M Y') }}
                        @else
                            {{ \App\Support\DateRange::format($log->started_on, $log->completed_on) }}
                        @endif
                    </td>
                    <td class="hidden text-right sm:table-cell">
                        @if ($log->isOpen() && (float) $log->cost === 0.0)
                            <span class="text-muted">Not set</span>
                        @else
                            <x-money :amount="$log->cost" />
                        @endif
                    </td>
                </tr>
            @endforeach

            <x-slot:footer>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-muted">Total cost of the work listed: <x-money :amount="$totalCost" class="font-medium text-text" /></p>
                    {{ $logs->links() }}
                </div>
            </x-slot>
        </x-table>
    @endif
</x-layouts.admin>
