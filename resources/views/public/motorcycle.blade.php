@php
    $config = [
        'rate' => (float) $motorcycle->daily_rate,
        'booked' => $booked,
        'today' => today()->toDateString(),
        'maxDays' => (int) config('rental.max_days'),
        'old' => ['start' => old('start_date'), 'end' => old('end_date')],
    ];
@endphp
<x-layouts.public :title="$motorcycle->name()">
    <div x-data="publicBooking(@js($config))">
        <section class="border-b border-line bg-[radial-gradient(90%_120%_at_10%_0%,var(--color-maroon-deep)_0%,var(--color-night)_55%)]">
            <div class="mx-auto max-w-6xl px-5 pt-8 pb-12 sm:pt-10">
                <a href="{{ route('home') }}#fleet" class="inline-flex items-center gap-1.5 text-sm text-muted transition-colors hover:text-text">
                    @svg('heroicon-m-chevron-left', 'size-4') All motorcycles
                </a>

                <div class="mt-6 grid items-center gap-8 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)]">
                    <x-bike-photo :motorcycle="$motorcycle" class="aspect-[4/3] w-full" />

                    <div>
                        <p class="text-muted">{{ $motorcycle->type->label() }}</p>
                        <h1 class="mt-1 font-display text-5xl leading-[0.95] font-bold tracking-tight sm:text-6xl">{{ $motorcycle->name() }}</h1>
                        <p class="mt-5 flex items-baseline gap-2">
                            <x-money :amount="$motorcycle->daily_rate" class="font-display text-4xl font-bold" />
                            <span class="text-muted">a day</span>
                        </p>

                        <dl class="mt-8 grid grid-cols-3 gap-4 border-t border-line pt-6">
                            <div>
                                <dt class="text-sm text-muted">Engine</dt>
                                <dd class="num mt-0.5 font-medium">{{ $motorcycle->engine_cc }} cc</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-muted">Model year</dt>
                                <dd class="num mt-0.5 font-medium">{{ $motorcycle->year }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-muted">Colour</dt>
                                <dd class="mt-0.5 font-medium">{{ $motorcycle->color }}</dd>
                            </div>
                        </dl>

                        <x-button href="#book" size="lg" class="mt-8">Choose your dates</x-button>
                    </div>
                </div>
            </div>
        </section>

        <section id="book" class="scroll-mt-16">
            <div class="mx-auto grid max-w-6xl gap-10 px-5 py-14 lg:grid-cols-[minmax(0,1fr)_24rem]">
                {{-- Availability --}}
                <div>
                    <h2 class="text-3xl font-bold">Availability</h2>
                    <p class="mt-2 text-muted">The next {{ \App\Http\Controllers\PublicSiteController::AVAILABILITY_DAYS }} days. Tap a free day for pick-up, then another for return.</p>

                    <x-availability-calendar class="mt-8" :from="$from" :to="$to" :booked="$booked" />

                    <div class="mt-8 rounded-md border border-line px-5 py-4">
                        <h3 class="font-display text-lg font-semibold">Booked dates</h3>
                        @if (count($booked) === 0)
                            <p class="mt-1 text-muted">None. Every day in the next {{ \App\Http\Controllers\PublicSiteController::AVAILABILITY_DAYS }} days is free.</p>
                        @else
                            <ul class="mt-2 flex flex-wrap gap-2">
                                @foreach ($booked as $range)
                                    <li class="num rounded border border-line px-2.5 py-1 text-sm text-muted">{{ $range['label'] }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>

                {{-- Booking form --}}
                <aside class="lg:sticky lg:top-24 lg:self-start">
                    <form method="POST" action="{{ route('fleet.book', $motorcycle) }}" class="rounded-md border border-line bg-surface p-5 sm:p-6" novalidate>
                        @csrf
                        <h2 class="text-2xl font-bold">Request a booking</h2>
                        <p class="mt-1 text-sm text-muted">Nothing to pay online. We will contact you to confirm.</p>

                        <x-flash class="mt-5" />

                        <div class="mt-5 grid grid-cols-2 gap-3">
                            <x-field.input name="start_date" type="date" label="Pick-up" required :min="today()->toDateString()" x-model="start" class="num" />
                            <x-field.input name="end_date" type="date" label="Return" required x-bind:min="start || '{{ today()->toDateString() }}'" x-model="end" class="num" />
                        </div>

                        <div class="mt-4 rounded-md bg-surface-2 px-4 py-3" aria-live="polite">
                            <template x-if="days > 0">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="num text-sm text-muted" x-text="days + (days === 1 ? ' day' : ' days') + ' × ' + peso(rate)"></span>
                                    <span class="num font-display text-2xl font-bold" x-text="peso(total)"></span>
                                </div>
                            </template>
                            <p x-show="days === 0" class="text-sm text-muted">Choose dates to see the price.</p>
                            <p x-show="clash" x-cloak class="mt-2 text-sm text-red-soft">Some of these dates are already booked.</p>
                            <p x-show="tooLong" x-cloak class="mt-2 text-sm text-red-soft">Bookings can be at most {{ config('rental.max_days') }} days.</p>
                        </div>

                        <div class="mt-6 space-y-4 border-t border-line pt-6">
                            <x-field.input name="full_name" label="Full name" required autocomplete="name" />
                            <x-field.input name="phone" type="tel" label="Mobile number" required autocomplete="tel" inputmode="tel" placeholder="0917 123 4567" class="num" hint="We will call or text this number to confirm." />
                            <x-field.input name="email" type="email" label="Email" autocomplete="email" hint="Optional." />
                            <div class="grid grid-cols-2 gap-3">
                                <x-field.input name="license_number" label="Licence number" required class="num uppercase" placeholder="N01-23-456789" />
                                <x-field.input name="license_expiry" type="date" label="Licence expiry" required class="num" />
                            </div>
                        </div>

                        {{-- Honeypot: hidden from people; bots that fill it are turned away. --}}
                        <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
                            <label for="website">Leave this empty</label>
                            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <x-button size="lg" class="mt-6 w-full">Request booking</x-button>
                        <p class="mt-3 text-center text-xs text-muted">Bring your driver's licence at pick-up.</p>
                    </form>
                </aside>
            </div>
        </section>
    </div>
</x-layouts.public>
