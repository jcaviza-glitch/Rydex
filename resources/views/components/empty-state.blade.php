@props(['title', 'icon' => 'inbox'])
<div {{ $attributes->class('flex flex-col items-center rounded-md border border-dashed border-line px-6 py-12 text-center') }}>
    <span class="grid size-12 place-items-center rounded-md border border-line bg-surface text-muted">
        @svg('heroicon-o-'.$icon, 'size-6')
    </span>
    <h3 class="mt-4 text-lg">{{ $title }}</h3>
    @if ($slot->isNotEmpty())
        <p class="mt-1 max-w-sm text-muted">{{ $slot }}</p>
    @endif
    @isset($action)
        <div class="mt-5">{{ $action }}</div>
    @endisset
</div>
