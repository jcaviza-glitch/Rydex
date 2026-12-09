@props(['name', 'label' => null, 'hint' => null, 'value' => null, 'rows' => 4, 'id' => null, 'required' => false])
@php($field = new \App\Support\FieldState($name, $id, $errors ?? null, $hint))
<x-field.wrapper :id="$field->id" :label="$label" :hint="$hint" :error="$field->error" :required="$required">
    <textarea
        name="{{ $name }}"
        id="{{ $field->id }}"
        rows="{{ $rows }}"
        @required($required)
        {{ $attributes->merge($field->aria())->class([$field->controlClasses(), 'py-2.5']) }}
    >{{ old($field->key, $value) }}</textarea>
</x-field.wrapper>
