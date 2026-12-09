@php($firstName = \Illuminate\Support\Str::before($reservation->customer->full_name, ' '))
<x-layouts.public title="Booking request received">
    <section class="bg-[radial-gradient(80%_90%_at_50%_0%,var(--color-maroon-deep)_0%,var(--color-night)_60%)]">
        <div class="mx-auto max-w-2xl px-5 py-16 text-center sm:py-24">
            <span class="mx-auto grid size-14 place-items-center rounded-full border border-green/40 bg-green/10 text-green">
                @svg('heroicon-o-check', 'size-7')
            </span>
            <h1 class="mt-6 font-display text-4xl leading-tight font-bold sm:text-5xl">Thanks, {{ $firstName }}. Your request is in.</h1>
            <p class="mx-auto mt-4 max-w-md text-muted">
                We will contact you to confirm at <span class="num text-text">{{ $reservation->customer->formattedPhone() }}</span>.
                The motorcycle is held for you while we do.
            </p>

            <div class="mx-auto mt-10 max-w-sm rounded-md border border-line bg-surface p-6">
                <p class="label-caps">Your reservation code</p>
                <p class="num mt-2 font-display text-5xl font-bold tracking-[0.06em]">{{ $reservation->code }}</p>
                <p class="mt-2 text-sm text-muted">Keep this code. Quote it when we call or when you pick up the bike.</p>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-2xl px-5 pb-20">
        <dl class="divide-y divide-line rounded-md border border-line">
            <div class="flex justify-between gap-4 px-5 py-4">
                <dt class="text-muted">Motorcycle</dt>
                <dd class="text-right font-medium">{{ $reservation->motorcycle->name() }}</dd>
            </div>
            <div class="flex justify-between gap-4 px-5 py-4">
                <dt class="text-muted">Dates</dt>
                <dd class="num text-right font-medium">{{ $reservation->period() }} ({{ $reservation->rental_days }} {{ \Illuminate\Support\Str::plural('day', $reservation->rental_days) }})</dd>
            </div>
            <div class="flex justify-between gap-4 px-5 py-4">
                <dt class="text-muted">Estimated total</dt>
                <dd class="text-right font-display text-xl font-bold"><x-money :amount="$reservation->total_amount" /></dd>
            </div>
        </dl>

        <ol class="mt-10 space-y-4">
            @foreach ([
                'We call or text you to confirm the booking.',
                'Bring your driver\'s licence on the pick-up day.',
                'Return the bike by the last day of your booking. Late returns are charged for each extra day.',
            ] as $step)
                <li class="flex gap-4">
                    <span class="num grid size-7 shrink-0 place-items-center rounded-full bg-maroon font-display text-sm font-bold">{{ $loop->iteration }}</span>
                    <span class="pt-0.5 text-muted">{{ $step }}</span>
                </li>
            @endforeach
        </ol>

        <div class="mt-10 flex flex-wrap gap-3">
            <x-button :href="route('home').'#fleet'" variant="secondary">Back to the fleet</x-button>
        </div>
    </section>
</x-layouts.public>
