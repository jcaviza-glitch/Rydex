{{--
    Confirmation before a state change. Uses the native <dialog> element for focus trapping and Esc,
    with Alpine opening it. Extra inputs (e.g. a cancellation reason) go in the `fields` slot.
    Pass :open="true" to reopen it after a validation error.
--}}
@props([
    'action',
    'method' => 'POST',
    'title',
    'confirm' => 'Confirm',
    'variant' => 'danger',
    'dismiss' => 'Keep it',
    'open' => false,
])
<div x-data @if ($open) x-init="$nextTick(() => $refs.dialog.showModal())" @endif class="contents">
    <span class="contents" @click="$refs.dialog.showModal()">{{ $trigger }}</span>

    <dialog
        x-ref="dialog"
        aria-labelledby="{{ $id = 'dialog-'.\Illuminate\Support\Str::random(8) }}"
        @click.self="$el.close()"
        class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-md rounded-md border border-line bg-surface p-0 text-text backdrop:bg-black/70"
    >
        <form method="POST" action="{{ $action }}" class="p-6" novalidate>
            @csrf
            @if (strtoupper($method) !== 'POST')
                <input type="hidden" name="_method" value="{{ strtoupper($method) }}">
            @endif

            <h2 id="{{ $id }}" class="text-xl">{{ $title }}</h2>
            @if ($slot->isNotEmpty())
                <div class="mt-2 text-muted">{{ $slot }}</div>
            @endif

            @isset($fields)
                <div class="mt-5 space-y-4">{{ $fields }}</div>
            @endisset

            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-button type="button" variant="ghost" @click="$refs.dialog.close()">{{ $dismiss }}</x-button>
                <x-button :variant="$variant === 'danger' ? 'primary' : $variant">{{ $confirm }}</x-button>
            </div>
        </form>
    </dialog>
</div>
