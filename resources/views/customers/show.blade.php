@php($licence = $customer->licenceStatus())
<x-layouts.admin :title="$customer->full_name">
    <x-page-header :title="$customer->full_name" :description="'Customer since '.$customer->created_at->format('F Y')">
        <x-slot:actions>
            <x-button :href="route('reservations.create', ['customer' => $customer->id])" icon="calendar-days">New booking</x-button>
            <x-button :href="route('customers.edit', $customer)" variant="secondary" icon="pencil-square">Edit</x-button>
        </x-slot>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="space-y-6">
            <x-card title="Contact">
                <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-muted">Mobile</dt>
                        <dd class="num mt-0.5 font-medium"><a href="tel:{{ $customer->phone }}" class="hover:text-red-soft">{{ $customer->formattedPhone() }}</a></dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted">Email</dt>
                        <dd class="mt-0.5 font-medium">
                            @if ($customer->email)
                                <a href="mailto:{{ $customer->email }}" class="break-all hover:text-red-soft">{{ $customer->email }}</a>
                            @else
                                <span class="text-muted">Not given</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-sm text-muted">Address</dt>
                        <dd class="mt-0.5 font-medium">
                            @if (filled($customer->address))
                                {{ $customer->address }}
                            @else
                                <span class="text-muted">Not given yet. Ask at pick-up and add it from Edit.</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </x-card>

            <x-card title="Bookings" :description="$bookingCount > 10 ? $bookingCount.' bookings, latest 10 shown.' : null">
                @include('reservations._list', ['items' => $bookings, 'show' => 'motorcycle', 'empty' => 'No bookings yet.'])
            </x-card>

            <x-card title="Notes">
                @if (filled($customer->notes))
                    <p class="whitespace-pre-line">{{ $customer->notes }}</p>
                @else
                    <p class="text-muted">No notes. Add preferences or reminders from Edit.</p>
                @endif
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card>
                <div class="flex items-start justify-between gap-4">
                    <p class="label-caps">Driver's licence</p>
                    <x-badge :tone="$licence->tone()">{{ $licence->label() }}</x-badge>
                </div>
                <p class="num mt-3 font-display text-2xl font-bold tracking-wide">{{ $customer->license_number }}</p>

                <dl class="mt-4 border-t border-line pt-4">
                    <dt class="text-sm text-muted">Expiry date</dt>
                    <dd class="num mt-0.5 font-medium">{{ $customer->license_expiry->format('j M Y') }}</dd>
                </dl>

                <p @class([
                    'mt-4 flex items-start gap-2 rounded-md border px-3 py-2.5 text-sm',
                    'border-red/40 text-red-soft' => $licence === \App\Enums\LicenceStatus::Expired,
                    'border-amber/40 text-amber' => $licence === \App\Enums\LicenceStatus::Expiring,
                    'border-line text-muted' => $licence === \App\Enums\LicenceStatus::Valid,
                ])>
                    @svg($licence === \App\Enums\LicenceStatus::Valid ? 'heroicon-m-check-circle' : 'heroicon-m-exclamation-triangle', 'mt-0.5 size-4 shrink-0')
                    <span>
                        {{ $customer->licenceExpiryNote() }}
                        @if ($licence !== \App\Enums\LicenceStatus::Valid)
                            A rental cannot be checked out if the licence expires before the return date.
                        @endif
                    </span>
                </p>
            </x-card>

            <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-line px-5 py-4">
                <div>
                    <p class="font-medium">Delete customer</p>
                    <p class="text-sm text-muted">Only for records added by mistake. Customers with bookings are kept.</p>
                </div>
                <x-confirm-dialog :action="route('customers.destroy', $customer)" method="DELETE" title="Delete {{ $customer->full_name }}?" confirm="Delete customer">
                    <x-slot:trigger>
                        <x-button type="button" variant="danger" size="sm" icon="trash">Delete</x-button>
                    </x-slot>
                    This removes the customer record permanently.
                </x-confirm-dialog>
            </div>
        </div>
    </div>
</x-layouts.admin>
