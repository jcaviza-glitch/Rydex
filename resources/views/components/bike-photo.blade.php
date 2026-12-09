{{--
    Motorcycle photo, or a designed placeholder (line-art bike + model name) when there is none.
    Size it from outside, e.g. class="aspect-[4/3] w-full". `compact` drops the text for thumbnails.
--}}
@props(['motorcycle', 'compact' => false])
<div {{ $attributes->class('relative overflow-hidden rounded-md border border-line bg-surface') }}>
    @if ($motorcycle->photoUrl())
        <img
            src="{{ $motorcycle->photoUrl() }}"
            alt="{{ $motorcycle->name() }}{{ $motorcycle->color ? ', '.$motorcycle->color : '' }}"
            class="size-full object-cover"
            loading="lazy"
        >
    @else
        <div class="flex size-full flex-col items-center justify-center gap-2 bg-[radial-gradient(80%_70%_at_50%_35%,color-mix(in_oklab,var(--color-maroon-deep)_70%,transparent)_0%,transparent_75%)] p-2 text-center" role="img" aria-label="{{ $motorcycle->name() }}, no photo yet">
            <svg viewBox="0 0 120 72" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" @class(['text-muted/70', 'w-3/5 max-w-56' => ! $compact, 'w-4/5' => $compact]) aria-hidden="true">
                <circle cx="26" cy="50" r="15" />
                <circle cx="26" cy="50" r="3" />
                <circle cx="96" cy="50" r="15" />
                <circle cx="96" cy="50" r="3" />
                <path d="M26 50 50 44" />
                <path d="M46 36h14l3 8H50l-4-8Z" />
                <path d="M63 44 74 30l12-4" />
                <path d="M20 32c8-4 22-6 34-4h8c4-4 10-6 18-6h4" />
                <path d="m84 18 12 32" />
                <path d="m79 15 11-2" />
                <path d="M88 24h5" class="text-red" stroke="currentColor" />
            </svg>
            @unless ($compact)
                <p class="font-display text-xl leading-tight font-semibold">{{ $motorcycle->model }}</p>
                <p class="text-sm text-muted">No photo yet</p>
            @endunless
        </div>
    @endif
</div>
