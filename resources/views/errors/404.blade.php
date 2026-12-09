<x-layouts.public title="Not found">
    <section class="mx-auto max-w-2xl px-5 py-24 text-center sm:py-32">
        <p class="num font-display text-7xl font-bold text-maroon">404</p>
        <h1 class="mt-4 text-4xl font-bold">This page is not available</h1>
        <p class="mt-3 text-muted">The link may be old, or the motorcycle is no longer offered for booking.</p>
        <div class="mt-8">
            <x-button :href="route('home').'#fleet'">See the bikes we have</x-button>
        </div>
    </section>
</x-layouts.public>
