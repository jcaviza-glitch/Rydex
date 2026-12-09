{{-- Page title with the redline marker: the same red bar that marks the active nav item. --}}
@props(['title', 'description' => null])
<header {{ $attributes->class('mb-8 flex flex-wrap items-end justify-between gap-4') }}>
    <div class="min-w-0 border-l-2 border-red pl-4">
        <h1 class="text-3xl leading-none font-bold sm:text-[2.5rem]">{{ $title }}</h1>
        @if ($description)
            <p class="mt-2 max-w-2xl text-muted">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</header>
