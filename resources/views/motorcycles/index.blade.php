<x-layouts.admin title="Fleet">
    <x-page-header title="Fleet" description="Every motorcycle in the shop, its daily rate and whether it can be booked.">
        <x-slot:actions>
            <x-button :href="route('motorcycles.create')" icon="plus">Add motorcycle</x-button>
        </x-slot>
    </x-page-header>

    <x-filter-bar :action="route('motorcycles.index')" :active="filled(array_filter($filters))">
        <x-field.input name="q" label="Search" :value="$filters['q'] ?? ''" placeholder="Plate, brand or model" class="sm:min-w-64" />
        <x-field.select name="type" label="Type" :options="$types" :value="$filters['type'] ?? ''" placeholder="All types" />
        <x-field.select name="status" label="Status" :options="$statuses" :value="$filters['status'] ?? ''" placeholder="All statuses" />
    </x-filter-bar>

    @if ($motorcycles->isEmpty())
        @if (filled(array_filter($filters)))
            <x-empty-state title="No motorcycles match" icon="magnifying-glass">
                Try a different plate, brand or model, or clear the filters.
                <x-slot:action>
                    <x-button :href="route('motorcycles.index')" variant="secondary">Clear filters</x-button>
                </x-slot>
            </x-empty-state>
        @else
            <x-empty-state title="No motorcycles yet" icon="truck">
                Add your first motorcycle to start taking bookings.
                <x-slot:action>
                    <x-button :href="route('motorcycles.create')" icon="plus">Add motorcycle</x-button>
                </x-slot>
            </x-empty-state>
        @endif
    @else
        <x-table>
            <x-slot:head>
                <th scope="col">Motorcycle</th>
                <th scope="col" class="hidden md:table-cell">Type</th>
                <th scope="col" class="hidden text-right md:table-cell">Engine</th>
                <th scope="col" class="hidden text-right sm:table-cell">Daily rate</th>
                <th scope="col" class="hidden sm:table-cell">Status</th>
                <th scope="col"><span class="sr-only">Open</span></th>
            </x-slot>

            @foreach ($motorcycles as $motorcycle)
                <tr class="relative">
                    <td>
                        <div class="flex items-center gap-3">
                            <x-bike-photo :motorcycle="$motorcycle" compact class="h-10 w-14 shrink-0" />
                            <div>
                                <a href="{{ route('motorcycles.show', $motorcycle) }}" class="font-medium after:absolute after:inset-0 focus-visible:outline-none">
                                    {{ $motorcycle->name() }}
                                </a>
                                <p class="num text-sm text-muted">{{ $motorcycle->plate_number }}</p>
                                <div class="mt-1.5 flex items-center gap-2 sm:hidden">
                                    <x-money :amount="$motorcycle->daily_rate" class="text-sm" />
                                    <x-badge :tone="$motorcycle->displayStatus()['tone']">{{ $motorcycle->displayStatus()['label'] }}</x-badge>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="hidden text-muted md:table-cell">{{ $motorcycle->type->label() }}</td>
                    <td class="num hidden text-right text-muted md:table-cell">{{ $motorcycle->engine_cc }} cc</td>
                    <td class="hidden text-right sm:table-cell"><x-money :amount="$motorcycle->daily_rate" /></td>
                    <td class="hidden sm:table-cell"><x-badge :tone="$motorcycle->displayStatus()['tone']">{{ $motorcycle->displayStatus()['label'] }}</x-badge></td>
                    <td class="w-10 text-muted">@svg('heroicon-m-chevron-right', 'size-5')</td>
                </tr>
            @endforeach

            @if ($motorcycles->hasPages())
                <x-slot:footer>{{ $motorcycles->links() }}</x-slot>
            @endif
        </x-table>
    @endif
</x-layouts.admin>
