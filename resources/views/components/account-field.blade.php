@props(['name', 'label', 'type' => 'text', 'value' => null, 'autocomplete' => null, 'required' => true])
<label>
    <span data-i18n="accounts.{{ $label }}">{{ __('accounts.'.$label) }}</span>
    <input name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif @required($required) {{ $attributes }}>
</label>
