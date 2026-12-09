<x-layouts.admin :title="$motorcycle->plate_number">
    <x-page-header :title="$motorcycle->name()" :description="$motorcycle->plate_number.', '.$motorcycle->color">
        <x-slot:actions>
            @if ($motorcycle->status === \App\Enums\MotorcycleStatus::Available)
                <x-button :href="route('reservations.create', ['motorcycle' => $motorcycle->id])" icon="calendar-days">Book this motorcycle</x-button>
            @endif
            <x-button :href="route('motorcycles.edit', $motorcycle)" variant="secondary" icon="pencil-square">Edit</x-button>

            @can('retire', $motorcycle)
                @if ($motorcycle->isRetired())
                    <x-confirm-dialog :action="route('motorcycles.reinstate', $motorcycle)" title="Return {{ $motorcycle->plate_number }} to service?" confirm="Return to service" variant="primary">
                        <x-slot:trigger>
                            <x-button type="button" variant="secondary" icon="arrow-uturn-left">Return to service</x-button>
                        </x-slot>
                        It becomes available and can be booked again.
                    </x-confirm-dialog>
                @else
                    <x-confirm-dialog :action="route('motorcycles.retire', $motorcycle)" title="Retire {{ $motorcycle->plate_number }}?" confirm="Retire motorcycle">
                        <x-slot:trigger>
                            <x-button type="button" variant="danger" icon="archive-box">Retire</x-button>
                        </x-slot>
                        Retired motorcycles stay in the records but can no longer be booked or checked out. You can return it to service later.
                    </x-confirm-dialog>
                @endif
            @endcan
        </x-slot>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
        <x-bike-photo :motorcycle="$motorcycle" class="aspect-[4/3] w-full" />

        <div class="space-y-6">
            <x-card>
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="label-caps">Daily rate</p>
                        <p class="mt-1 font-display text-4xl leading-none font-bold"><x-money :amount="$motorcycle->daily_rate" /></p>
                    </div>
                    <x-badge :tone="$motorcycle->displayStatus()['tone']">{{ $motorcycle->displayStatus()['label'] }}</x-badge>
                </div>

                <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-4 border-t border-line pt-5">
                    @foreach ([
                        'Plate number' => $motorcycle->plate_number,
                        'Type' => $motorcycle->type->label(),
                        'Brand' => $motorcycle->brand,
                        'Model' => $motorcycle->model,
                        'Model year' => $motorcycle->year,
                        'Engine' => $motorcycle->engine_cc.' cc',
                        'Colour' => $motorcycle->color,
                        'Added' => $motorcycle->created_at->format('j M Y'),
                    ] as $term => $detail)
                        <div>
                            <dt class="text-sm text-muted">{{ $term }}</dt>
                            <dd class="num mt-0.5 font-medium">{{ $detail }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-card>

            <x-card title="Notes">
                @if (filled($motorcycle->notes))
                    <p class="whitespace-pre-line">{{ $motorcycle->notes }}</p>
                @else
                    <p class="text-muted">No notes. Add any handover remarks from Edit.</p>
                @endif
            </x-card>

            {{-- Maintenance --}}
            <x-card title="Maintenance" :description="$maintenanceTotal > 0 ? 'Spent so far: '.\App\Support\Money::format($maintenanceTotal).'.' : null">
                @if ($openLog)
                    <div class="rounded-md border border-amber/40 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <p class="font-medium">{{ $openLog->description }}</p>
                            <x-badge tone="amber">In progress</x-badge>
                        </div>
                        <p class="num mt-1 text-sm text-muted">
                            Since {{ $openLog->started_on->format('j M Y') }} ({{ strtolower($openLog->durationLabel()) }})@if ((float) $openLog->cost > 0), estimate <x-money :amount="$openLog->cost" />@endif
                        </p>
                        <div class="mt-4">
                            <x-confirm-dialog :action="route('maintenance.complete', $openLog)" title="Mark maintenance on {{ $motorcycle->plate_number }} as done?" confirm="Mark as done" variant="primary" dismiss="Not yet" :open="$errors->hasAny(['completed_on', 'cost'])">
                                <x-slot:trigger>
                                    <x-button type="button" size="sm" icon="check">Mark as done</x-button>
                                </x-slot>
                                The motorcycle becomes available for bookings and check-out again.
                                <x-slot:fields>
                                    <x-field.input name="completed_on" type="date" label="Completed on" :value="today()->toDateString()" :min="$openLog->started_on->toDateString()" :max="today()->toDateString()" class="num" />
                                    <x-field.input name="cost" type="number" label="Final cost" prefix="₱" min="0" step="0.01" :value="(float) $openLog->cost > 0 ? $openLog->cost : null" class="num" hint="Parts and labour. Leave blank to keep the estimate." />
                                </x-slot>
                            </x-confirm-dialog>
                        </div>
                    </div>
                @elseif ($motorcycle->status === \App\Enums\MotorcycleStatus::Available)
                    <x-confirm-dialog :action="route('maintenance.store', $motorcycle)" title="Start maintenance on {{ $motorcycle->plate_number }}" confirm="Start maintenance" variant="primary" dismiss="Not now" :open="$errors->hasAny(['description', 'started_on', 'cost'])">
                        <x-slot:trigger>
                            <x-button type="button" variant="secondary" size="sm" icon="wrench-screwdriver">Start maintenance</x-button>
                        </x-slot>
                        The motorcycle cannot be booked or checked out until the work is marked as done.
                        <x-slot:fields>
                            <x-field.textarea name="description" label="Work to be done" rows="2" required placeholder="e.g. Oil change and new brake pads" />
                            <x-field.input name="started_on" type="date" label="Started on" :value="today()->toDateString()" :max="today()->toDateString()" class="num" />
                            <x-field.input name="cost" type="number" label="Estimated cost" prefix="₱" min="0" step="0.01" class="num" hint="Optional. You can enter the final cost when the work is done." />
                        </x-slot>
                    </x-confirm-dialog>
                @endif

                @if ($maintenanceHistory->isNotEmpty())
                    <ul @class(['divide-y divide-line', 'mt-4 border-t border-line' => $openLog || $motorcycle->status === \App\Enums\MotorcycleStatus::Available])>
                        @foreach ($maintenanceHistory as $log)
                            <li class="flex items-start justify-between gap-4 py-3">
                                <div>
                                    <p>{{ $log->description }}</p>
                                    <p class="num text-sm text-muted">{{ \App\Support\DateRange::format($log->started_on, $log->completed_on) }}</p>
                                </div>
                                <x-money :amount="$log->cost" class="text-muted" />
                            </li>
                        @endforeach
                    </ul>
                @elseif (! $openLog)
                    <p @class(['text-muted', 'mt-4' => $motorcycle->status === \App\Enums\MotorcycleStatus::Available])>No maintenance recorded yet.</p>
                @endif
            </x-card>

            @can('delete', $motorcycle)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-line px-5 py-4">
                    <div>
                        <p class="font-medium">Delete motorcycle</p>
                        <p class="text-sm text-muted">Only for bikes added by mistake. Bikes with bookings must be retired instead.</p>
                    </div>
                    <x-confirm-dialog :action="route('motorcycles.destroy', $motorcycle)" method="DELETE" title="Delete {{ $motorcycle->plate_number }}?" confirm="Delete motorcycle">
                        <x-slot:trigger>
                            <x-button type="button" variant="danger" size="sm" icon="trash">Delete</x-button>
                        </x-slot>
                        This removes the motorcycle and its photo permanently.
                    </x-confirm-dialog>
                </div>
            @endcan
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <x-card title="Upcoming bookings" description="On rent now, confirmed, or waiting to be confirmed.">
            @include('reservations._list', ['items' => $activeBookings, 'show' => 'customer', 'empty' => 'No upcoming bookings. Every date is free.'])
        </x-card>

        <x-card title="Rental history" :description="$rentalCount ? $rentalCount.' completed '.\Illuminate\Support\Str::plural('rental', $rentalCount).($rentalCount > 10 ? ', latest 10 shown' : '').'.' : null">
            @include('reservations._list', ['items' => $history, 'show' => 'customer', 'empty' => 'Not rented out yet.'])
        </x-card>
    </div>
</x-layouts.admin>
