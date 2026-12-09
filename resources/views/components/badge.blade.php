{{-- Status badge. The colour is a hint; the text label is what carries the meaning. --}}
@props(['tone' => 'neutral'])
@php
    $tones = [
        'green' => 'border-green/35 bg-green/10 text-green',
        'amber' => 'border-amber/35 bg-amber/10 text-amber',
        'red' => 'border-red/45 bg-red/10 text-red-soft',
        'maroon' => 'border-maroon bg-maroon/50 text-text',
        'grey' => 'border-grey/40 bg-grey/10 text-muted',
        'neutral' => 'border-line bg-surface-2 text-muted',
    ];
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded border px-2 py-0.5 text-xs font-medium whitespace-nowrap', $tones[$tone] ?? $tones['neutral']]) }}>
    <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
    {{ $slot }}
</span>
