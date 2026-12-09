<x-layouts.admin title="Add customer">
    <x-page-header title="Add customer" description="Record a walk-in or phone customer before booking a bike for them." />

    @include('customers._form', [
        'action' => route('customers.store'),
        'method' => 'POST',
        'submit' => 'Add customer',
    ])
</x-layouts.admin>
