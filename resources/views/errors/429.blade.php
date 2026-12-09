<x-layouts.public title="Too many requests">
    <section class="mx-auto max-w-2xl px-5 py-24 text-center sm:py-32">
        <p class="num font-display text-7xl font-bold text-maroon">429</p>
        <h1 class="mt-4 text-4xl font-bold">Too many booking requests</h1>
        <p class="mt-3 text-muted">Several requests came from your connection in a short time. Wait a minute, then try again.</p>
        <div class="mt-8">
            <x-button :href="url()->previous() ?: route('home')" variant="secondary">Go back</x-button>
        </div>
    </section>
</x-layouts.public>
