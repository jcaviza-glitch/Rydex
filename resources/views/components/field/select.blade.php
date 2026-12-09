@props(['name', 'label' => null, 'hint' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'id' => null, 'required' => false])
@php
    $field = new \App\Support\FieldState($name, $id, $errors ?? null, $hint);
    $current = (string) old($field->key, $value instanceof \BackedEnum ? $value->value : $value);
@endphp
<x-field.wrapper :id="$field->id" :label="$label" :hint="$hint" :error="$field->error" :required="$required">
    <div class="relative">
        <select
            name="{{ $name }}"
            id="{{ $field->id }}"
            @required($required)
            {{ $attributes->merge($field->aria())->class([$field->controlClasses(), 'h-10 appearance-none pr-9']) }}
        >
            @if ($placeholder)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $optionValue === $current)>{{ $optionLabel }}</option>
            @endforeach
        </select>
        @svg('heroicon-m-chevron-down', 'pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted')
    </div>
</x-field.wrapper>
