<x-layouts.admin :title="'Edit '.$motorcycle->plate_number">
    <x-page-header :title="'Edit '.$motorcycle->plate_number" :description="$motorcycle->name()" />

    @include('motorcycles._form', [
        'action' => route('motorcycles.update', $motorcycle),
        'method' => 'PUT',
        'submit' => 'Save changes',
    ])
</x-layouts.admin>
