@props(['name', 'value' => null, 'type' => 'text', 'required' => false])
<label>
    <span data-i18n="catalogue.{{ $name }}">{{ __('catalogue.'.$name) }}</span>
    @if ($type === 'textarea')
        <textarea name="{{ $name }}" @required($required) {{ $attributes }}>{{ $value }}</textarea>
    @else
        <input name="{{ $name }}" type="{{ $type }}" @if ($type !== 'file') value="{{ $value }}" @endif @required($required) {{ $attributes }}>
    @endif
</label>
