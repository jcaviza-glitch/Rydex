@props(['name', 'label' => null, 'hint' => null, 'type' => 'text', 'value' => null, 'id' => null, 'required' => false, 'prefix' => null])
@php($field = new \App\Support\FieldState($name, $id, $errors ?? null, $hint))
<x-field.wrapper :id="$field->id" :label="$label" :hint="$hint" :error="$field->error" :required="$required">
    <div class="relative">
        @if ($prefix)
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted" aria-hidden="true">{{ $prefix }}</span>
        @endif
        <input
            type="{{ $type }}"
            name="{{ $name }}"
            id="{{ $field->id }}"
            @if ($type !== 'password') value="{{ old($field->key, $value) }}" @endif
            @required($required)
            {{ $attributes->merge($field->aria())->class([$field->controlClasses(), 'h-10', 'pl-8' => $prefix]) }}
        >
    </div>
</x-field.wrapper>
