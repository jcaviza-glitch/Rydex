{{-- GET search/filter form for list pages. Put fields in the slot; `active` shows the Clear link. --}}
@props(['action', 'active' => false])
<form method="GET" action="{{ $action }}" role="search" {{ $attributes->class('mb-6 flex flex-col gap-3 rounded-md border border-line bg-surface p-4 sm:flex-row sm:flex-wrap sm:items-end') }}>
    {{ $slot }}
    <div class="flex gap-2">
        <x-button variant="secondary" icon="funnel">Filter</x-button>
        @if ($active)
            <x-button :href="$action" variant="ghost">Clear</x-button>
        @endif
    </div>
</form>
