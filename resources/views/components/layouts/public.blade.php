{{-- Public site layout: slim header, content, footer with the staff sign-in link. --}}
@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="flex min-h-dvh flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-red focus:px-4 focus:py-2 focus:text-white">Skip to content</a>

    <header class="sticky top-0 z-30 border-b border-line bg-night/90 backdrop-blur-sm">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-5">
            <x-logo :href="route('home')" />
            <nav aria-label="Main" class="flex items-center gap-1 text-sm sm:gap-2">
                <a href="{{ route('home') }}#fleet" class="rounded-md px-3 py-2 text-muted transition-colors hover:text-text">Fleet</a>
                <a href="{{ route('home') }}#how" class="hidden rounded-md px-3 py-2 text-muted transition-colors hover:text-text sm:inline-block">How booking works</a>
                <x-button :href="route('home').'#fleet'" size="sm" class="ml-1">Book a bike</x-button>
            </nav>
        </div>
    </header>

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="border-t border-line">
        <div class="mx-auto flex max-w-6xl flex-col gap-4 px-5 py-8 text-sm text-muted sm:flex-row sm:items-center sm:justify-between">
            <x-logo class="text-muted" />
            <p class="num">&copy; {{ now()->year }} {{ config('app.name') }}. Motorcycle rentals by the day.</p>
            <a href="{{ route('login') }}" class="transition-colors hover:text-text">Staff sign in</a>
        </div>
    </footer>
</body>
</html>
