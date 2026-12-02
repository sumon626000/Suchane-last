@props(['field', 'value' => null, 'type' => 'text', 'label' => null])
@php
    $parts = explode('.', $field);
    $name = 'fields['.implode('][', $parts).']';
    $key = $label ?? $field;
@endphp
<label data-ebt-field="{{ $field }}">
    <span data-i18n="ebt.{{ $key }}">{{ __('ebt.'.$key) }}</span>
    <input name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" aria-describedby="error-{{ str_replace('.', '-', $field) }}" {{ $attributes }}>
    <small id="error-{{ str_replace('.', '-', $field) }}" class="field-error" data-field-error hidden></small>
</label>
