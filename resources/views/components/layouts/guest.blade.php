{{-- Sign-in layout: brand panel with the tach on large screens, a compact band on phones. --}}
@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-dvh">
    <div class="grid min-h-dvh lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
        <aside class="relative hidden overflow-hidden border-r border-line bg-[radial-gradient(120%_90%_at_15%_10%,var(--color-maroon-deep)_0%,var(--color-night)_62%)] lg:flex lg:flex-col lg:justify-between lg:p-12">
            <x-logo :href="route('home')" />

            <x-tach class="pointer-events-none mx-auto my-8 w-[min(26rem,44vh)]" />

            <div class="relative max-w-md">
                <p class="font-display text-5xl leading-[0.95] font-bold tracking-tight xl:text-6xl">
                    Fleet, bookings and payments in one place.
                </p>
                <p class="mt-5 max-w-sm text-muted">
                    The staff side of {{ config('app.name') }}: check bikes out, take them back, and keep every peso accounted for.
                </p>
            </div>
        </aside>

        <main class="flex flex-col">
            <div class="flex items-center justify-between border-b border-line px-5 py-4 lg:hidden">
                <x-logo :href="route('home')" />
            </div>
            <div class="flex flex-1 items-center justify-center px-5 py-12 sm:px-10">
                <div class="w-full max-w-sm">
                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>
</body>
</html>
