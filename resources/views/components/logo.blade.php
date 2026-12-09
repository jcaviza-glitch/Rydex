{{-- Wordmark: a small tach dial whose last segment is the redline, then the app name. --}}
@props(['href' => null])
@php($tag = $href ? 'a' : 'span')
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class('inline-flex items-center gap-2.5 text-text') }}>
    <svg viewBox="0 0 24 24" class="size-7 shrink-0" fill="none" stroke-width="2.25" stroke-linecap="round" aria-hidden="true">
        <path d="M5.64 18.36A9 9 0 1 1 20.69 9.67" stroke="currentColor" />
        <path d="M20.69 9.67A9 9 0 0 1 18.36 18.36" class="stroke-red" />
        <path d="M12 12 17.2 9" stroke="currentColor" stroke-width="2" />
        <circle cx="12" cy="12" r="1.6" fill="currentColor" stroke="none" />
    </svg>
    <span class="font-display text-[1.375rem] leading-none font-bold tracking-[0.14em] uppercase">{{ config('app.name') }}</span>
</{{ $tag }}>
