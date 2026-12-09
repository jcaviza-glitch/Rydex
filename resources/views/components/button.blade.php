@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'submit',
    'icon' => null,
])
@php
    $variants = [
        'primary' => 'bg-red text-white hover:bg-red/90 active:bg-red/80',
        'secondary' => 'border border-line bg-surface-2 text-text hover:border-muted/50',
        'ghost' => 'text-muted hover:bg-surface-2 hover:text-text',
        'danger' => 'border border-red/60 text-red-soft hover:border-red hover:bg-red/10',
    ];
    $sizes = [
        'sm' => 'h-8 gap-1.5 px-3 text-sm',
        'md' => 'h-10 gap-2 px-4 text-[15px]',
        'lg' => 'h-12 gap-2.5 px-6 text-base',
    ];
    $classes = 'inline-flex shrink-0 items-center justify-center rounded-md font-medium whitespace-nowrap transition-colors duration-150 disabled:pointer-events-none disabled:opacity-50 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)
            @svg('heroicon-o-'.$icon, 'size-4.5 shrink-0')
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)
            @svg('heroicon-o-'.$icon, 'size-4.5 shrink-0')
        @endif
        {{ $slot }}
    </button>
@endif
