<x-layouts.admin title="Add motorcycle">
    <x-page-header title="Add motorcycle" description="New bikes start as available and can be booked straight away." />

    @include('motorcycles._form', [
        'action' => route('motorcycles.store'),
        'method' => 'POST',
        'submit' => 'Add motorcycle',
    ])
</x-layouts.admin>
