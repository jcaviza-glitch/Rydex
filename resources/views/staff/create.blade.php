<x-layouts.admin title="Add account">
    <x-page-header title="Add account" description="The person signs in with this email and password. There is no self sign-up." />

    <form method="POST" action="{{ route('staff.store') }}" class="max-w-2xl space-y-6" novalidate>
        @csrf
        <x-card title="Details">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field.input name="name" label="Name" required autocomplete="off" class="sm:col-span-2" />
                <x-field.input name="email" type="email" label="Email" required autocomplete="off" />
                <x-field.select name="role" label="Role" :options="$roles" :value="$user->role" required hint="Admins can change rates, retire bikes and manage accounts." />
            </div>
        </x-card>

        <x-card title="Password" description="At least 8 characters. Share it with the person directly; they cannot reset it by email.">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field.input name="password" type="password" label="Password" required autocomplete="new-password" />
                <x-field.input name="password_confirmation" type="password" label="Type it again" required autocomplete="new-password" />
            </div>
        </x-card>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button :href="route('staff.index')" variant="ghost">Cancel</x-button>
            <x-button icon="user-plus">Create account</x-button>
        </div>
    </form>
</x-layouts.admin>
