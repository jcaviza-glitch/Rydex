<x-layouts.admin title="Staff accounts">
    <x-page-header title="Staff accounts" description="Who can sign in to the staff side, and what they can do.">
        <x-slot:actions>
            <x-button :href="route('staff.create')" icon="user-plus">Add account</x-button>
        </x-slot>
    </x-page-header>

    <x-table>
        <x-slot:head>
            <th scope="col">Name</th>
            <th scope="col" class="hidden sm:table-cell">Role</th>
            <th scope="col" class="hidden sm:table-cell">Status</th>
            <th scope="col"><span class="sr-only">Edit</span></th>
        </x-slot>

        @foreach ($users as $user)
            <tr class="relative">
                <td>
                    <a href="{{ route('staff.edit', $user) }}" class="font-medium after:absolute after:inset-0 focus-visible:outline-none">
                        {{ $user->name }}
                        @if ($user->is(auth()->user()))
                            <span class="ml-1 text-sm font-normal text-muted">(you)</span>
                        @endif
                    </a>
                    <p class="text-sm text-muted">{{ $user->email }}</p>
                    <div class="mt-1.5 flex gap-2 sm:hidden">
                        <x-badge :tone="$user->isAdmin() ? 'maroon' : 'neutral'">{{ $user->role->label() }}</x-badge>
                        <x-badge :tone="$user->is_active ? 'green' : 'grey'">{{ $user->is_active ? 'Active' : 'Deactivated' }}</x-badge>
                    </div>
                </td>
                <td class="hidden sm:table-cell"><x-badge :tone="$user->isAdmin() ? 'maroon' : 'neutral'">{{ $user->role->label() }}</x-badge></td>
                <td class="hidden sm:table-cell"><x-badge :tone="$user->is_active ? 'green' : 'grey'">{{ $user->is_active ? 'Active' : 'Deactivated' }}</x-badge></td>
                <td class="w-10 text-muted">@svg('heroicon-m-chevron-right', 'size-5')</td>
            </tr>
        @endforeach

        @if ($users->hasPages())
            <x-slot:footer>{{ $users->links() }}</x-slot>
        @endif
    </x-table>

    <p class="mt-4 text-sm text-muted">Admins can also change daily rates, retire motorcycles and manage these accounts. Deactivated accounts are signed out on their next click.</p>
</x-layouts.admin>
