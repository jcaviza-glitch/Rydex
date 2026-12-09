@php
    $steps = [
        ['title' => 'Pick a bike and your dates', 'body' => 'See which days each motorcycle is free and send a booking request. No account needed.'],
        ['title' => 'We confirm with you', 'body' => 'Our staff call or text you to confirm the booking and answer any questions.'],
        ['title' => 'Bring your licence and ride', 'body' => 'Show a valid driver\'s licence at pick-up, settle the rental, and the keys are yours.'],
    ];
@endphp
<x-layouts.public>
    {{-- Hero --}}
    <section class="relative overflow-hidden border-b border-line bg-[radial-gradient(90%_120%_at_85%_20%,var(--color-maroon-deep)_0%,var(--color-night)_60%)]">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-5 py-16 sm:py-24 lg:grid-cols-[1.15fr_1fr] lg:py-28">
            <div class="relative z-10">
                <h1 class="font-display text-5xl leading-[0.92] font-bold tracking-tight sm:text-7xl">
                    Rent a motorcycle.<br>Ride out today.
                </h1>
                <p class="mt-6 max-w-lg text-lg text-muted">
                    Scooters, underbones and big bikes by the day. Choose your dates online, we confirm with you, and you collect the keys at the shop.
                </p>
                <div class="mt-9 flex flex-wrap gap-3">
                    <x-button href="#fleet" size="lg">See the bikes</x-button>
                    <x-button href="#how" variant="secondary" size="lg">How booking works</x-button>
                </div>
            </div>
            <x-tach class="mx-auto w-full max-w-[15rem] sm:max-w-md lg:max-w-none" :reading="9.2" />
        </div>
    </section>

    {{-- How it works --}}
    <section id="how" class="scroll-mt-16 border-b border-line">
        <div class="mx-auto max-w-6xl px-5 py-16 sm:py-20">
            <h2 class="text-3xl font-bold sm:text-4xl">How it works</h2>
            <ol class="mt-10 grid gap-px overflow-hidden rounded-md border border-line bg-line md:grid-cols-3">
                @foreach ($steps as $step)
                    <li class="bg-night p-6 sm:p-8">
                        <span class="num font-display text-5xl leading-none font-bold text-maroon" aria-hidden="true">{{ $loop->iteration }}</span>
                        <h3 class="mt-5 text-xl">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-muted">{{ $step['body'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Fleet --}}
    <section id="fleet" class="scroll-mt-16">
        <div class="mx-auto max-w-6xl px-5 py-16 sm:py-20">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div>
                    <h2 class="text-3xl font-bold sm:text-4xl">The fleet</h2>
                    <p class="mt-2 text-muted">Daily rates in Philippine pesos. Only bikes ready to ride are listed.</p>
                </div>

                <nav aria-label="Filter by type" class="-mx-5 flex gap-2 overflow-x-auto px-5 pb-1 sm:mx-0 sm:px-0">
                    @foreach ([null, ...$types] as $option)
                        @php
                            $active = $type === $option;
                        @endphp
                        <a
                            href="{{ route('home', $option ? ['type' => $option->value] : []) }}#fleet"
                            @if ($active) aria-current="true" @endif
                            @class([
                                'rounded-full border px-4 py-1.5 text-sm whitespace-nowrap transition-colors duration-150',
                                'border-maroon bg-maroon text-text' => $active,
                                'border-line text-muted hover:border-muted/50 hover:text-text' => ! $active,
                            ])
                        >{{ $option?->label() ?? 'All' }}</a>
                    @endforeach
                </nav>
            </div>

            @if ($motorcycles->isEmpty())
                <x-empty-state class="mt-10" :title="$type ? 'No '.strtolower($type->label()).' bikes free right now' : 'Bikes are on their way'" icon="truck">
                    @if ($type)
                        Try another type, or check back soon.
                    @else
                        Our motorcycles will be listed here with photos and daily rates. Check back soon.
                    @endif
                </x-empty-state>
            @else
                <ul class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($motorcycles as $motorcycle)
                        <li>
                            <a href="{{ route('fleet.show', $motorcycle) }}" class="group block overflow-hidden rounded-md border border-line bg-surface transition-[transform,border-color] duration-200 hover:-translate-y-1 hover:border-muted/40 focus-visible:-translate-y-1">
                                <x-bike-photo :motorcycle="$motorcycle" class="aspect-[4/3] w-full rounded-none border-0 border-b border-line" />
                                <div class="flex items-end justify-between gap-4 p-5">
                                    <div class="min-w-0">
                                        <p class="text-sm text-muted">{{ $motorcycle->type->label() }}, {{ $motorcycle->engine_cc }} cc</p>
                                        <h3 class="mt-0.5 truncate text-2xl leading-tight">{{ $motorcycle->name() }}</h3>
                                    </div>
                                    <p class="shrink-0 text-right">
                                        <x-money :amount="$motorcycle->daily_rate" class="block font-display text-2xl font-bold" />
                                        <span class="text-xs text-muted">a day</span>
                                    </p>
                                </div>
                                <div class="flex items-center justify-between border-t border-line px-5 py-3 text-sm">
                                    <span class="text-muted">See dates and book</span>
                                    @svg('heroicon-m-arrow-right', 'size-4 text-muted transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-red-soft')
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($motorcycles->hasPages())
                    <div class="mt-8">{{ $motorcycles->links() }}</div>
                @endif
            @endif
        </div>
    </section>
</x-layouts.public>
