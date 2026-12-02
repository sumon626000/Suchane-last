<label>
    <span data-i18n="portal.menu_code">{{ __('portal.menu_code') }}</span>
    <input name="code" value="{{ $item->code }}" maxlength="80" pattern="[a-z0-9]+(-[a-z0-9]+)*" required>
</label>
<label>
    <span data-i18n="portal.parent">{{ __('portal.parent') }}</span>
    <select name="parent_id">
        <option value="" data-i18n="portal.top_level">{{ __('portal.top_level') }}</option>
        @foreach ($items as $candidate)
            @if ($candidate->id !== $item->id)
                <option value="{{ $candidate->id }}" @selected($item->parent_id === $candidate->id) data-copy-bn="{{ $candidate->label_bn }}" data-copy-en="{{ $candidate->label_en }}">{{ app()->isLocale('en') ? $candidate->label_en : $candidate->label_bn }}</option>
            @endif
        @endforeach
    </select>
</label>
@foreach (['bn', 'en'] as $locale)
    <label>
        <span data-i18n="portal.menu_label_{{ $locale }}">{{ __('portal.menu_label_'.$locale) }}</span>
        <input name="label_{{ $locale }}" lang="{{ $locale }}" value="{{ $item->{'label_'.$locale} }}" maxlength="160" required>
    </label>
@endforeach
<label>
    <span data-i18n="portal.destination">{{ __('portal.destination') }}</span>
    <input name="destination" value="{{ $item->destination }}" maxlength="2048">
    <small data-i18n="portal.menu_destination_help">{{ __('portal.menu_destination_help') }}</small>
</label>
<label>
    <span data-i18n="portal.order">{{ __('portal.order') }}</span>
    <input name="position" type="number" min="0" max="9999" value="{{ $item->position ?? 0 }}" required>
</label>
<label class="field-checkbox">
    <input type="hidden" name="is_visible" value="0">
    <input name="is_visible" type="checkbox" value="1" @checked($item->is_visible ?? true)>
    <span data-i18n="portal.visible">{{ __('portal.visible') }}</span>
</label>
<button class="portal-action" type="submit" data-i18n="portal.save">{{ __('portal.save') }}</button>
