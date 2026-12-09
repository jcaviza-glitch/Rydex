<x-layouts.guest title="Sign in">
    <div class="border-l-2 border-red pl-4">
        <h1 class="text-4xl leading-none font-bold">Sign in</h1>
        <p class="mt-2 text-muted">Use your staff email and password.</p>
    </div>

    <x-flash class="mt-8" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" novalidate>
        @csrf

        <x-field.input name="email" type="email" label="Email" autocomplete="username" autofocus required />
        <x-field.input name="password" type="password" label="Password" autocomplete="current-password" required />

        <label class="flex items-center gap-2.5 text-sm text-muted select-none">
            <input type="checkbox" name="remember" value="1" class="size-4 rounded border-line bg-surface-2 accent-red" @checked(old('remember'))>
            Keep me signed in on this device
        </label>

        <x-button size="lg" class="w-full">Sign in</x-button>
    </form>

    <p class="mt-8 border-t border-line pt-6 text-sm text-muted">
        No account yet? Staff accounts are created by an admin.
        <a href="{{ route('home') }}" class="mt-2 block text-text underline decoration-line underline-offset-4 transition-colors hover:decoration-red">Back to the public site</a>
    </p>
</x-layouts.guest>
