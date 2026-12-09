{{-- Session messages: `success` and `status` confirm an action, `error` explains what went wrong. --}}
@php
    $messages = array_filter([
        'success' => session('success'),
        'status' => session('status'),
        'error' => session('error'),
    ]);
@endphp
@if ($messages)
    <div {{ $attributes->class('space-y-2') }}>
        @foreach ($messages as $type => $message)
            <div
                x-data="{ open: true }"
                x-show="open"
                x-transition.opacity.duration.150ms
                role="{{ $type === 'error' ? 'alert' : 'status' }}"
                @class([
                    'flex items-start gap-3 rounded-md border bg-surface px-4 py-3',
                    'border-red/50' => $type === 'error',
                    'border-green/40' => $type !== 'error',
                ])
            >
                @if ($type === 'error')
                    @svg('heroicon-o-exclamation-triangle', 'mt-0.5 size-5 shrink-0 text-red-soft')
                @else
                    @svg('heroicon-o-check-circle', 'mt-0.5 size-5 shrink-0 text-green')
                @endif
                <p class="flex-1">{{ $message }}</p>
                <button type="button" @click="open = false" class="-m-1 rounded p-1 text-muted hover:text-text" aria-label="Dismiss message">
                    @svg('heroicon-m-x-mark', 'size-4')
                </button>
            </div>
        @endforeach
    </div>
@endif
