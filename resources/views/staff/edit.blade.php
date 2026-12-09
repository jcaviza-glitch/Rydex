@php($isSelf = $user->is(auth()->user()))
<x-layouts.admin :title="$user->name">
    <x-page-header :title="$user->name" :description="$user->email">
        <x-slot:actions>
            <x-badge :tone="$user->is_active ? 'green' : 'grey'">{{ $user->is_active ? 'Active' : 'Deactivated' }}</x-badge>
        </x-slot>
    </x-page-header>

    <div class="grid max-w-5xl gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <form method="POST" action="{{ route('staff.update', $user) }}" class="space-y-6" novalidate>
            @csrf
            @method('PUT')
            <x-card title="Details">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field.input name="name" label="Name" :value="$user->name" required class="sm:col-span-2" />
                    <x-field.input name="email" type="email" label="Email" :value="$user->email" required />
                    @if ($isSelf)
                        <input type="hidden" name="role" value="{{ $user->role->value }}">
                        <div>
                            <p class="text-sm font-medium">Role</p>
                            <p class="mt-1.5 flex h-10 items-center gap-2 rounded-md border border-line px-3 text-muted">
                                @svg('heroicon-m-lock-closed', 'size-4') {{ $user->role->label() }}
                            </p>
                            <p class="mt-1.5 text-sm text-muted">Another admin must change your role.</p>
                        </div>
                    @else
                        <x-field.select name="role" label="Role" :options="$roles" :value="$user->role" required />
                    @endif
                </div>
            </x-card>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-button :href="route('staff.index')" variant="ghost">Back to accounts</x-button>
                <x-button>Save changes</x-button>
            </div>
        </form>

        <div class="space-y-6">
            <x-card title="Password" :description="$isSelf ? 'Set a new password for your own account.' : 'Set a new password and share it with them directly.'">
                <x-confirm-dialog :action="route('staff.password', $user)" title="New password for {{ $user->name }}" confirm="Set password" variant="primary" dismiss="Not now" :open="$errors->has('password')">
                    <x-slot:trigger>
                        <x-button type="button" variant="secondary" icon="key">Set new password</x-button>
                    </x-slot>
                    At least 8 characters. Their current password stops working straight away.
                    <x-slot:fields>
                        <x-field.input name="password" type="password" label="New password" required autocomplete="new-password" />
                        <x-field.input name="password_confirmation" type="password" label="Type it again" required autocomplete="new-password" />
                    </x-slot>
                </x-confirm-dialog>
            </x-card>

            @unless ($isSelf)
                <div class="rounded-md border border-line px-5 py-4">
                    @if ($user->is_active)
                        <p class="font-medium">Deactivate account</p>
                        <p class="mt-0.5 text-sm text-muted">They are signed out on their next click and cannot sign in again until reactivated. Their past work stays on record.</p>
                        <div class="mt-4">
                            <x-confirm-dialog :action="route('staff.deactivate', $user)" title="Deactivate {{ $user->name }}?" confirm="Deactivate">
                                <x-slot:trigger>
                                    <x-button type="button" variant="danger" size="sm" icon="no-symbol">Deactivate</x-button>
                                </x-slot>
                                {{ $user->name }} will be signed out and unable to sign in.
                            </x-confirm-dialog>
                        </div>
                    @else
                        <p class="font-medium">Reactivate account</p>
                        <p class="mt-0.5 text-sm text-muted">They can sign in again with their existing password.</p>
                        <form method="POST" action="{{ route('staff.reactivate', $user) }}" class="mt-4">
                            @csrf
                            <x-button variant="secondary" size="sm" icon="arrow-path">Reactivate</x-button>
                        </form>
                    @endif
                </div>
            @endunless
        </div>
    </div>
</x-layouts.admin>
