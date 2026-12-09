{{-- KPI tile. `alert` marks a number that needs attention (e.g. overdue rentals) with the redline. --}}
@props(['label', 'value', 'hint' => null, 'icon' => null, 'href' => null, 'alert' => false])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class([
        'group relative flex flex-col gap-3 overflow-hidden rounded-md border border-line bg-surface p-5',
        'transition-[border-color,transform] duration-150 hover:-translate-y-0.5 hover:border-muted/40' => $href,
    ]) }}
>
    @if ($alert)
        <span class="absolute inset-y-0 left-0 w-0.5 bg-red" aria-hidden="true"></span>
    @endif
    <div class="flex items-center justify-between gap-3">
        <span class="label-caps">{{ $label }}</span>
        @if ($icon)
            @svg('heroicon-o-'.$icon, 'size-5 text-muted')
        @endif
    </div>
    <span @class([
        'num font-display leading-none font-bold tracking-tight break-words',
        // Long values such as peso amounts step down on phones so they stay inside a half-width tile.
        'text-4xl' => mb_strlen((string) $value) <= 6,
        'text-2xl sm:text-4xl' => mb_strlen((string) $value) > 6,
        'text-red-soft' => $alert,
        'text-text' => ! $alert,
    ])>{{ $value }}</span>
    @if ($hint)
        <span class="text-sm text-muted">{{ $hint }}</span>
    @endif
</{{ $tag }}>
