@props(['id', 'label' => null, 'hint' => null, 'error' => null, 'required' => false])
<div {{ $attributes->class('space-y-1.5') }}>
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-text">
            {{ $label }}
            @if ($required)
                <span class="text-red-soft" aria-hidden="true">*</span>
            @endif
        </label>
    @endif
    {{ $slot }}
    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-muted">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="flex items-start gap-1.5 text-sm text-red-soft">
            @svg('heroicon-m-exclamation-circle', 'mt-0.5 size-4 shrink-0')
            <span>{{ $error }}</span>
        </p>
    @endif
</div>
