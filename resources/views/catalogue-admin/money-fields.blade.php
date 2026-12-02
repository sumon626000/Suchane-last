@php
    $stipends = json_decode($offer->stipend_rules ?? '{}', true) ?? [];
@endphp
<x-catalogue-field name="capacity" :value="old('capacity', $offer->capacity ?? '')" inputmode="numeric" required />
<x-catalogue-field name="fee" :value="old('fee', isset($offer) ? number_format($offer->fee_minor / 100, 2, '.', '') : '0')" inputmode="decimal" required />
<label>
    <span data-i18n="payments.timing">{{ __('payments.timing') }}</span>
    <select name="payment_timing">
        @foreach (['after_submission', 'after_approval'] as $timing)
            <option value="{{ $timing }}" @selected(old('payment_timing', $offer->payment_timing ?? 'after_submission') === $timing) data-i18n="payments.{{ $timing }}">{{ __('payments.'.$timing) }}</option>
        @endforeach
    </select>
</label>
@foreach (['payment_instructions_bn' => 'instructions_bn', 'payment_instructions_en' => 'instructions_en'] as $field => $label)
    <label>
        <span data-i18n="payments.{{ $label }}">{{ __('payments.'.$label) }}</span>
        <textarea name="{{ $field }}" maxlength="1200" rows="2">{{ old($field, $offer->{$field} ?? '') }}</textarea>
    </label>
@endforeach
@foreach (['male', 'female', 'third_gender'] as $group)
    @php
        $field = 'stipend_'.$group;
        $value = array_key_exists($group, $stipends) ? number_format($stipends[$group] / 100, 2, '.', '') : '';
    @endphp
    <x-catalogue-field :name="$field" :value="old($field, $value)" inputmode="decimal" />
@endforeach
<x-catalogue-checkbox name="is_active" :checked="old('is_active', $offer->is_active ?? false)" />
<small class="full-width" data-i18n="catalogue.money_hint">{{ __('catalogue.money_hint') }}</small>
