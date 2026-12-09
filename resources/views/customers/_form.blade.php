{{-- Shared by create and edit. Expects $customer, $action, $method, $submit. --}}
<form method="POST" action="{{ $action }}" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]" novalidate>
    @csrf
    @method($method)

    <div class="space-y-6">
        <x-card title="Contact">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field.input name="full_name" label="Full name" :value="$customer->full_name" required autocomplete="off" class="sm:col-span-2" />
                <x-field.input name="phone" type="tel" label="Mobile number" :value="$customer->exists ? $customer->formattedPhone() : null" required inputmode="tel" placeholder="0917 123 4567" class="num" />
                <x-field.input name="email" type="email" label="Email" :value="$customer->email" hint="Optional." />
                <x-field.input name="address" label="Address" :value="$customer->address" required placeholder="Street, barangay, city" class="sm:col-span-2" />
            </div>
        </x-card>

        <x-card title="Notes" description="Preferences or anything staff should remember about this customer.">
            <x-field.textarea name="notes" :value="$customer->notes" rows="3" aria-label="Notes" />
        </x-card>
    </div>

    <div>
        <x-card title="Driver's licence" description="Checked again at every check-out.">
            <div class="space-y-5">
                <x-field.input name="license_number" label="Licence number" :value="$customer->license_number" required placeholder="N01-23-456789" class="num uppercase" />
                <x-field.input name="license_expiry" type="date" label="Expiry date" :value="$customer->license_expiry?->toDateString()" required class="num" />
            </div>
        </x-card>
    </div>

    <div class="flex flex-col-reverse gap-2 border-t border-line pt-6 sm:flex-row sm:justify-end lg:col-span-2">
        <x-button :href="$customer->exists ? route('customers.show', $customer) : route('customers.index')" variant="ghost">Cancel</x-button>
        <x-button>{{ $submit }}</x-button>
    </div>
</form>
