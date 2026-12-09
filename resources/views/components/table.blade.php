{{-- Data table. Put <th> cells in the `head` slot and <tr> rows in the default slot; pagination in `footer`. --}}
<div {{ $attributes->class('overflow-hidden rounded-md border border-line bg-surface') }}>
    <div class="overflow-x-auto">
        <table class="w-full text-left sm:min-w-max text-[15px] [&_td]:px-4 [&_td]:py-3 [&_th]:px-4 [&_th]:py-3 [&_th]:font-display [&_th]:text-xs [&_th]:font-semibold [&_th]:tracking-[0.08em] [&_th]:text-muted [&_th]:uppercase">
            @isset($head)
                <thead class="border-b border-line bg-surface">
                    <tr>{{ $head }}</tr>
                </thead>
            @endisset
            <tbody class="divide-y divide-line bg-night/40 [&_tr]:transition-colors [&_tr]:duration-150 [&_tr:hover]:bg-surface-2">
                {{ $slot }}
            </tbody>
        </table>
    </div>
    @isset($footer)
        <div class="border-t border-line px-4 py-3">{{ $footer }}</div>
    @endisset
</div>
