@php
    $config = [
        'walkIn' => $walkIn,
        'today' => today()->toDateString(),
        'maxDays' => (int) config('rental.max_days'),
        'booked' => $bookedRanges,
        'customerSearchUrl' => route('customers.search'),
        'selectedCustomer' => $selectedCustomer?->toPickerArray(),
        'motorcycles' => $motorcycles->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name(),
            'plate' => $m->plate_number,
            'rate' => (float) $m->daily_rate,
        ])->values(),
        'old' => [
            'mode' => old('customer_mode', $hasCustomers ? 'existing' : 'new'),
            'newExpiry' => old('new_customer.license_expiry'),
            'motorcycleId' => old('motorcycle_id', $selectedMotorcycle),
            'start' => old('start_date'),
            'end' => old('end_date'),
        ],
    ];
    $title = $walkIn ? 'Walk-in rental' : 'New reservation';
@endphp
<x-layouts.admin :title="$title">
    <x-page-header :title="$title" :description="$walkIn
        ? 'The customer takes the motorcycle now. It is booked from today and checked out in one step.'
        : 'Book a motorcycle for a customer at the counter or on the phone. Staff bookings are confirmed straight away.'">
        <x-slot:actions>
            @if ($walkIn)
                <x-button :href="route('reservations.create')" variant="ghost" icon="calendar-days">Book for later instead</x-button>
            @else
                <x-button :href="route('reservations.create', ['walk_in' => 1])" variant="ghost" icon="key">Customer is taking it now?</x-button>
            @endif
        </x-slot>
    </x-page-header>

    <form method="POST" action="{{ route('reservations.store') }}" x-data="reservationForm(@js($config))" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]" novalidate>
        @csrf
        @if ($walkIn)
            <input type="hidden" name="walk_in" value="1">
        @endif

        <div class="space-y-6">
            {{-- Customer --}}
            <x-card title="Customer">
                <input type="hidden" name="customer_mode" :value="mode">

                <div class="mb-5 inline-flex rounded-md border border-line bg-surface-2 p-1" role="radiogroup" aria-label="Customer">
                    <button type="button" role="radio" :aria-checked="(mode === 'existing').toString()" @click="mode = 'existing'"
                            class="rounded px-3 py-1.5 text-sm font-medium transition-colors" :class="mode === 'existing' ? 'bg-maroon text-text' : 'text-muted hover:text-text'">
                        Existing customer
                    </button>
                    <button type="button" role="radio" :aria-checked="(mode === 'new').toString()" @click="mode = 'new'"
                            class="rounded px-3 py-1.5 text-sm font-medium transition-colors" :class="mode === 'new' ? 'bg-maroon text-text' : 'text-muted hover:text-text'">
                        New customer
                    </button>
                </div>

                {{-- Existing: searchable picker --}}
                <div x-show="mode === 'existing'">
                    <input type="hidden" name="customer_id" :value="customerId ?? ''">

                    <template x-if="customer">
                        <div class="flex flex-wrap items-start justify-between gap-3 rounded-md border border-line bg-surface-2 p-4">
                            <div>
                                <p class="font-medium" x-text="customer.name"></p>
                                <p class="num text-sm text-muted"><span x-text="customer.phone"></span> · Licence <span x-text="customer.licence"></span></p>
                                <p class="mt-1.5 text-sm text-muted">Licence valid until <span class="num" x-text="customer.expiryLabel"></span></p>
                            </div>
                            <x-button type="button" variant="ghost" size="sm" @click="clearCustomer()">Change</x-button>
                        </div>
                    </template>

                    <div x-show="!customer" class="relative" @click.outside="listOpen = false">
                        <label for="customer-search" class="mb-1.5 block text-sm font-medium">Find a customer</label>
                        <input
                            id="customer-search"
                            x-ref="customerSearch"
                            type="text"
                            x-model="query"
                            @focus="openList()"
                            @input.debounce.250ms="search()"
                            @keydown.down.prevent="move(1)"
                            @keydown.up.prevent="move(-1)"
                            @keydown.enter.prevent="choose(matches[highlighted])"
                            @keydown.escape="listOpen = false"
                            role="combobox"
                            aria-autocomplete="list"
                            aria-controls="customer-options"
                            :aria-expanded="listOpen.toString()"
                            placeholder="Name, mobile or licence number"
                            autocomplete="off"
                            @error('customer_id') aria-invalid="true" aria-describedby="customer_id-error" @enderror
                            @class([
                                'block h-10 w-full rounded-md border bg-surface-2 px-3 text-text placeholder:text-muted/70 focus:border-red/70 focus:ring-2 focus:ring-red/25 focus:outline-none',
                                'border-red' => $errors->has('customer_id'),
                                'border-line' => ! $errors->has('customer_id'),
                            ])
                        >
                        <ul
                            id="customer-options"
                            role="listbox"
                            x-show="listOpen"
                            x-cloak
                            class="absolute z-20 mt-1 max-h-72 w-full overflow-y-auto rounded-md border border-line bg-surface py-1 shadow-xl shadow-black/40"
                        >
                            <template x-for="(c, i) in matches" :key="c.id">
                                <li
                                    role="option"
                                    :aria-selected="(i === highlighted).toString()"
                                    @mouseenter="highlighted = i"
                                    @mousedown.prevent="choose(c)"
                                    class="flex cursor-pointer items-center justify-between gap-3 px-3 py-2"
                                    :class="i === highlighted ? 'bg-surface-2' : ''"
                                >
                                    <span>
                                        <span class="block font-medium" x-text="c.name"></span>
                                        <span class="num block text-sm text-muted" x-text="c.phone + ' · ' + c.licence"></span>
                                    </span>
                                    <span class="text-xs whitespace-nowrap" :class="{ 'text-green': c.licenceTone === 'green', 'text-amber': c.licenceTone === 'amber', 'text-red-soft': c.licenceTone === 'red' }" x-text="c.licenceStatus"></span>
                                </li>
                            </template>
                            <li x-show="query.trim() === ''" class="px-3 py-3 text-sm text-muted">Type part of a name, mobile or licence number.</li>
                            <li x-show="query.trim() !== '' && searching && matches.length === 0" class="px-3 py-3 text-sm text-muted">Searching…</li>
                            <li x-show="query.trim() !== '' && !searching && matches.length === 0" class="px-3 py-3 text-sm text-muted">
                                No customer matches. <button type="button" class="text-text underline decoration-line underline-offset-4 hover:decoration-red" @click="mode = 'new'; listOpen = false">Add a new customer</button>
                            </li>
                        </ul>
                        @error('customer_id')
                            <p id="customer_id-error" class="mt-1.5 flex items-center gap-1.5 text-sm text-red-soft">@svg('heroicon-m-exclamation-circle', 'size-4 shrink-0') {{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- New customer --}}
                <div x-show="mode === 'new'" x-cloak class="grid gap-5 sm:grid-cols-2">
                    <x-field.input name="new_customer[full_name]" label="Full name" required class="sm:col-span-2" autocomplete="off" />
                    <x-field.input name="new_customer[phone]" type="tel" label="Mobile number" required placeholder="0917 123 4567" inputmode="tel" class="num" />
                    <x-field.input name="new_customer[email]" type="email" label="Email" hint="Optional." />
                    <x-field.input name="new_customer[address]" label="Address" required placeholder="Street, barangay, city" class="sm:col-span-2" />
                    <x-field.input name="new_customer[license_number]" label="Licence number" required placeholder="N01-23-456789" class="num uppercase" />
                    <x-field.input name="new_customer[license_expiry]" type="date" label="Licence expiry" required class="num" x-model="newExpiry" />
                </div>
            </x-card>

            {{-- Motorcycle --}}
            <x-card title="Motorcycle" description="Only motorcycles that can be booked are listed.">
                @if ($motorcycles->isEmpty())
                    <x-empty-state title="No motorcycles can be booked" icon="truck">
                        Every motorcycle is in maintenance or retired.
                    </x-empty-state>
                @else
                    <fieldset @error('motorcycle_id') aria-describedby="motorcycle_id-error" @enderror>
                        <legend class="sr-only">Choose a motorcycle</legend>
                        <div class="grid max-h-[26rem] gap-2 overflow-y-auto pr-1 sm:grid-cols-2"
                             x-init="$nextTick(() => { const el = $el.querySelector('input:checked')?.closest('label'); if (el) $el.scrollTop = el.offsetTop - $el.offsetTop - 8 })">
                            @foreach ($motorcycles as $motorcycle)
                                <label
                                    class="relative flex cursor-pointer items-center gap-3 rounded-md border p-3 transition-colors duration-150"
                                    :class="motorcycleId === {{ $motorcycle->id }} ? 'border-maroon bg-maroon/25' : 'border-line hover:border-muted/40'"
                                >
                                    <input type="radio" name="motorcycle_id" value="{{ $motorcycle->id }}" x-model.number="motorcycleId" class="sr-only">
                                    <span x-show="motorcycleId === {{ $motorcycle->id }}" class="absolute inset-y-2 left-0 w-0.5 rounded-r bg-red" aria-hidden="true"></span>
                                    <x-bike-photo :motorcycle="$motorcycle" compact class="h-11 w-16 shrink-0" />
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-medium">{{ $motorcycle->name() }}</span>
                                        <span class="num block text-sm text-muted">{{ $motorcycle->plate_number }} · <x-money :amount="$motorcycle->daily_rate" />/day</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    @error('motorcycle_id')
                        <p id="motorcycle_id-error" class="mt-2 flex items-center gap-1.5 text-sm text-red-soft">@svg('heroicon-m-exclamation-circle', 'size-4 shrink-0') {{ $message }}</p>
                    @enderror

                    <div x-show="motorcycle" x-cloak class="mt-4 rounded-md border border-line bg-surface-2 px-4 py-3 text-sm">
                        <p class="font-medium">Already booked in the next 90 days</p>
                        <template x-if="motorcycle && bookedFor(motorcycle.id).length === 0">
                            <p class="mt-1 text-muted">Nothing. Every date is free.</p>
                        </template>
                        <ul class="mt-1.5 flex flex-wrap gap-1.5" x-show="motorcycle && bookedFor(motorcycle.id).length > 0">
                            <template x-for="range in (motorcycle ? bookedFor(motorcycle.id) : [])" :key="range.start">
                                <li class="num rounded border px-2 py-0.5" :class="conflicts.includes(range) ? 'border-red/60 text-red-soft' : 'border-line text-muted'" x-text="range.label"></li>
                            </template>
                        </ul>
                    </div>
                @endif
            </x-card>

            {{-- Dates --}}
            <x-card :title="$walkIn ? 'Return and handover' : 'Dates'">
                <div class="grid gap-5 sm:grid-cols-2">
                    @if ($walkIn)
                        <div>
                            <p class="text-sm font-medium">Start date</p>
                            <p class="num mt-1.5 flex h-10 items-center rounded-md border border-line px-3 text-muted">Today, {{ today()->format('j M Y') }}</p>
                        </div>
                    @else
                        <x-field.input name="start_date" type="date" label="Start date" required :min="today()->toDateString()" x-model="start" class="num" />
                    @endif
                    <x-field.input name="end_date" type="date" label="Return date" required x-bind:min="start || '{{ today()->toDateString() }}'" x-model="end" class="num" hint="The last day of the rental. Dates are inclusive." />
                    @if ($walkIn)
                        <x-field.input name="odometer_out" type="number" label="Odometer at handover (km)" required min="0" inputmode="numeric" class="num" />
                    @endif
                </div>
            </x-card>
        </div>

        {{-- Summary --}}
        <aside class="lg:sticky lg:top-24 lg:self-start">
            <x-card title="Summary">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">Customer</dt>
                        <dd class="text-right font-medium" x-text="mode === 'new' ? 'New customer' : (customer ? customer.name : 'Not chosen')"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">Motorcycle</dt>
                        <dd class="text-right font-medium" x-text="motorcycle ? motorcycle.name + ' (' + motorcycle.plate + ')' : 'Not chosen'"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">Days</dt>
                        <dd class="num font-medium" x-text="days || '—'"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">Rate</dt>
                        <dd class="num font-medium" x-text="motorcycle ? peso(motorcycle.rate) + ' a day' : '—'"></dd>
                    </div>
                </dl>

                <div class="mt-5 border-t border-line pt-4">
                    <p class="label-caps">Total</p>
                    <p class="num mt-1 font-display text-4xl leading-none font-bold" x-text="total ? peso(total) : '—'">—</p>
                    @unless ($walkIn)
                        <p class="mt-2 text-sm text-muted">Late returns are charged for each extra day.</p>
                    @endunless
                </div>

                <div class="mt-4 space-y-2 text-sm" aria-live="polite">
                    <p x-show="dateProblem" x-cloak class="flex gap-2 rounded-md border border-red/40 px-3 py-2 text-red-soft">
                        @svg('heroicon-m-exclamation-triangle', 'mt-0.5 size-4 shrink-0') <span x-text="dateProblem"></span>
                    </p>
                    <p x-show="conflicts.length" x-cloak class="flex gap-2 rounded-md border border-red/40 px-3 py-2 text-red-soft">
                        @svg('heroicon-m-exclamation-triangle', 'mt-0.5 size-4 shrink-0') <span>These dates clash with an existing booking for this motorcycle.</span>
                    </p>
                    <p x-show="licenceProblem" x-cloak class="flex gap-2 rounded-md border border-amber/40 px-3 py-2 text-amber">
                        @svg('heroicon-m-exclamation-triangle', 'mt-0.5 size-4 shrink-0') <span x-text="licenceProblem"></span>
                    </p>
                </div>

                <div class="mt-5 flex flex-col gap-2">
                    <x-button size="lg" class="w-full" :icon="$walkIn ? 'key' : 'check'">{{ $walkIn ? 'Check out now' : 'Book motorcycle' }}</x-button>
                    <x-button :href="route('reservations.index')" variant="ghost" class="w-full">Cancel</x-button>
                </div>
            </x-card>
        </aside>
    </form>
</x-layouts.admin>
