<x-layouts.admin :title="'Edit '.$customer->full_name">
    <x-page-header :title="'Edit '.$customer->full_name" />

    @include('customers._form', [
        'action' => route('customers.update', $customer),
        'method' => 'PUT',
        'submit' => 'Save changes',
    ])
</x-layouts.admin>
