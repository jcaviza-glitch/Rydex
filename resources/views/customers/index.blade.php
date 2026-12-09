<x-layouts.admin title="Customers">
    <x-page-header title="Customers" description="Everyone who has rented or booked, with their licence details.">
        <x-slot:actions>
            <x-button :href="route('customers.create')" icon="plus">Add customer</x-button>
        </x-slot>
    </x-page-header>

    <x-filter-bar :action="route('customers.index')" :active="filled(array_filter($filters))">
        <x-field.input name="q" label="Search" :value="$filters['q'] ?? ''" placeholder="Name, mobile or licence number" class="sm:min-w-72" />
        <x-field.select name="licence" label="Licence" :options="$licenceStatuses" :value="$filters['licence'] ?? ''" placeholder="Any licence status" />
    </x-filter-bar>

    @if ($customers->isEmpty())
        @if (filled(array_filter($filters)))
            <x-empty-state title="No customers match" icon="magnifying-glass">
                Try part of the name, the mobile number or the licence number.
                <x-slot:action>
                    <x-button :href="route('customers.index')" variant="secondary">Clear filters</x-button>
                </x-slot>
            </x-empty-state>
        @else
            <x-empty-state title="No customers yet" icon="identification">
                Customers are added here or automatically when someone books online.
                <x-slot:action>
                    <x-button :href="route('customers.create')" icon="plus">Add customer</x-button>
                </x-slot>
            </x-empty-state>
        @endif
    @else
        <x-table>
            <x-slot:head>
                <th scope="col">Customer</th>
                <th scope="col" class="hidden sm:table-cell">Mobile</th>
                <th scope="col" class="hidden md:table-cell">Licence number</th>
                <th scope="col" class="hidden sm:table-cell">Licence</th>
                <th scope="col"><span class="sr-only">Open</span></th>
            </x-slot>

            @foreach ($customers as $customer)
                @php($licence = $customer->licenceStatus())
                <tr class="relative">
                    <td>
                        <a href="{{ route('customers.show', $customer) }}" class="font-medium after:absolute after:inset-0 focus-visible:outline-none">{{ $customer->full_name }}</a>
                        @if ($customer->email)
                            <p class="text-sm text-muted">{{ $customer->email }}</p>
                        @endif
                        <div class="mt-1.5 flex flex-wrap items-center gap-2 sm:hidden">
                            <span class="num text-sm text-muted">{{ $customer->formattedPhone() }}</span>
                            <x-badge :tone="$licence->tone()">{{ $licence->label() }}</x-badge>
                        </div>
                    </td>
                    <td class="num hidden text-muted sm:table-cell">{{ $customer->formattedPhone() }}</td>
                    <td class="num hidden text-muted md:table-cell">{{ $customer->license_number }}</td>
                    <td class="hidden sm:table-cell">
                        <x-badge :tone="$licence->tone()">{{ $licence->label() }}</x-badge>
                        <p class="num mt-1 text-xs text-muted">{{ $customer->license_expiry->format('j M Y') }}</p>
                    </td>
                    <td class="w-10 text-muted">@svg('heroicon-m-chevron-right', 'size-5')</td>
                </tr>
            @endforeach

            @if ($customers->hasPages())
                <x-slot:footer>{{ $customers->links() }}</x-slot>
            @endif
        </x-table>
    @endif
</x-layouts.admin>
