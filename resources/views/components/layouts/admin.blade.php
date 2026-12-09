{{--
    Staff area shell: fixed sidebar on large screens, slide-in drawer on phones.
    Nav items without a route are sections that are not built yet; they render as disabled text, never dead links.
--}}
@props(['title' => null])
@php
    $user = auth()->user();
    $sections = [
        null => [
            ['label' => 'Dashboard', 'icon' => 'squares-2x2', 'route' => 'dashboard', 'active' => 'dashboard'],
            ['label' => 'Fleet', 'icon' => 'truck', 'route' => 'motorcycles.index', 'active' => 'motorcycles.*'],
            ['label' => 'Customers', 'icon' => 'identification', 'route' => 'customers.index', 'active' => 'customers.*'],
            ['label' => 'Reservations', 'icon' => 'calendar-days', 'route' => 'reservations.index', 'active' => 'reservations.*', 'count' => \App\Models\Reservation::where('status', \App\Enums\ReservationStatus::Pending)->count()],
            ['label' => 'Payments', 'icon' => 'banknotes', 'route' => 'payments.index', 'active' => 'payments.*'],
            ['label' => 'Maintenance', 'icon' => 'wrench-screwdriver', 'route' => 'maintenance.index', 'active' => 'maintenance.*'],
            ['label' => 'Reports', 'icon' => 'chart-bar', 'route' => 'reports.index', 'active' => 'reports.*'],
        ],
    ];
    if ($user->isAdmin()) {
        $sections['Admin'] = [
            ['label' => 'Staff accounts', 'icon' => 'users', 'route' => 'staff.index', 'active' => 'staff.*'],
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body
    class="min-h-dvh"
    x-data="{ nav: false }"
    @keydown.escape.window="nav = false"
    :class="nav && 'overflow-hidden lg:overflow-auto'"
>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-red focus:px-4 focus:py-2 focus:text-white">Skip to content</a>

    {{-- Drawer backdrop (phones) --}}
    <div x-cloak x-show="nav" x-transition.opacity.duration.150ms @click="nav = false" class="fixed inset-0 z-30 bg-black/70 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside
        id="sidebar"
        class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full print:hidden flex-col border-r border-line bg-surface transition-transform duration-200 ease-[var(--ease-out-quick)] lg:translate-x-0"
        :class="nav && 'translate-x-0'"
        aria-label="Main"
    >
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-line px-5">
            <x-logo :href="route('dashboard')" />
            <button type="button" @click="nav = false" x-ref="closeNav" class="-mr-2 rounded-md p-2 text-muted hover:text-text lg:hidden" aria-label="Close menu">
                @svg('heroicon-o-x-mark', 'size-5')
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-5">
            @foreach ($sections as $heading => $items)
                @if ($heading)
                    <p class="label-caps mt-7 mb-2 px-3">{{ $heading }}</p>
                @endif
                <ul class="space-y-0.5">
                    @foreach ($items as $item)
                        @php($active = $item['route'] && request()->routeIs($item['active'] ?? $item['route']))
                        <li>
                            @if ($item['route'])
                                <a
                                    href="{{ route($item['route']) }}"
                                    @if ($active) aria-current="page" @endif
                                    @class([
                                        'relative flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors duration-150',
                                        'bg-maroon text-text' => $active,
                                        'text-muted hover:bg-surface-2 hover:text-text' => ! $active,
                                    ])
                                >
                                    @if ($active)
                                        <span class="absolute inset-y-1.5 -left-3 w-0.5 rounded-r bg-red" aria-hidden="true"></span>
                                    @endif
                                    @svg('heroicon-o-'.$item['icon'], 'size-5 shrink-0')
                                    {{ $item['label'] }}
                                    @if (! empty($item['count']))
                                        <span class="num ml-auto rounded-full bg-amber/15 px-2 py-px text-xs font-semibold text-amber" aria-label="{{ $item['count'] }} pending" title="Online bookings waiting to be confirmed">{{ $item['count'] }}</span>
                                    @endif
                                </a>
                            @else
                                <span aria-disabled="true" class="flex cursor-not-allowed items-center gap-3 rounded-md px-3 py-2 font-medium text-muted/45">
                                    @svg('heroicon-o-'.$item['icon'], 'size-5 shrink-0')
                                    {{ $item['label'] }}
                                    <span class="ml-auto text-[11px] font-normal tracking-wide">Soon</span>
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>

        <div class="shrink-0 border-t border-line p-4">
            <div class="flex items-center gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-md border border-line bg-surface-2 font-display font-bold text-text">
                    {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium">{{ $user->name }}</p>
                    <p class="text-xs text-muted">{{ $user->role->label() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-md p-2 text-muted transition-colors hover:bg-surface-2 hover:text-red-soft" title="Sign out">
                        @svg('heroicon-o-arrow-right-start-on-rectangle', 'size-5')
                        <span class="sr-only">Sign out</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:pl-64 print:pl-0">
        {{-- Top bar --}}
        <header class="sticky top-0 z-20 flex h-16 print:hidden items-center gap-3 border-b border-line bg-night/95 px-4 backdrop-blur-sm sm:px-6 lg:px-10">
            <button
                type="button"
                @click="nav = true; $nextTick(() => $refs.closeNav.focus())"
                class="-ml-2 rounded-md p-2 text-muted hover:text-text lg:hidden"
                aria-controls="sidebar"
                :aria-expanded="nav.toString()"
            >
                @svg('heroicon-o-bars-3', 'size-6')
                <span class="sr-only">Open menu</span>
            </button>
            <x-logo class="lg:hidden" />

            <p class="num ml-auto hidden text-sm text-muted sm:block">{{ now()->format('D, j M Y') }}</p>
            <a href="{{ route('home') }}" class="ml-auto inline-flex items-center gap-1.5 rounded-md px-2 py-1.5 text-sm text-muted transition-colors hover:text-text sm:ml-4" target="_blank" rel="noopener">
                @svg('heroicon-o-globe-alt', 'size-4.5')
                <span class="hidden sm:inline">Public site</span>
                <span class="sr-only sm:hidden">Public site</span>
            </a>
        </header>

        <main id="main" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-10 lg:py-10 print:max-w-none print:p-0">
            <x-flash class="mb-6" />
            {{ $slot }}
        </main>
    </div>
</body>
</html>
