@props(['name', 'checked' => false])
<label class="field-checkbox">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked($checked)>
    <span data-i18n="catalogue.{{ $name === 'is_active' ? 'active' : $name }}">{{ __('catalogue.'.($name === 'is_active' ? 'active' : $name)) }}</span>
</label>
