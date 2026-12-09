{{--
    A chart in a card, with a "View as table" fallback so the numbers never depend on the picture.
    Put the table's <thead>/<tbody> in the `table` slot; extra content under the chart (e.g. a legend) in the default slot.
--}}
@props(['title', 'description' => null, 'spec', 'height' => 'h-64', 'summary'])
<x-card :title="$title" :description="$description" {{ $attributes }}>
    <figure>
        <div class="relative {{ $height }}" x-data="chart(@js($spec))">
            <canvas x-ref="canvas" role="img" aria-label="{{ $summary }}"></canvas>
        </div>
        {{ $slot }}
        <details class="group mt-4 border-t border-line pt-3 text-sm">
            <summary class="cursor-pointer text-muted transition-colors select-none hover:text-text">View as table</summary>
            <div class="mt-3 max-h-72 overflow-auto">
                <table class="num w-full text-left [&_td]:py-1.5 [&_th]:py-1.5 [&_th]:font-medium [&_th]:text-muted [&_tr]:border-b [&_tr]:border-line">
                    {{ $table }}
                </table>
            </div>
        </details>
    </figure>
</x-card>
