<section class="panel portal-stack">
    <h2 class="panel-heading" data-i18n="ebt.addresses">{{ __('ebt.addresses') }}</h2>
    @foreach (['present', 'permanent'] as $address)
        <fieldset class="form-grid ebt-fieldset" data-ebt-address="{{ $address }}">
            <legend data-i18n="ebt.{{ $address }}">{{ __('ebt.'.$address) }}</legend>
            @if ($address === 'permanent')
                <button class="portal-action full-width" type="button" data-ebt-copy-address hidden data-i18n="ebt.copy_address">{{ __('ebt.copy_address') }}</button>
            @endif
            @foreach (['village_bn', 'village_en', 'post_office_bn', 'post_office_en'] as $field)
                <x-ebt-field :field="$address.'.'.$field" :label="$field" :value="$data[$address][$field] ?? null" maxlength="160" />
            @endforeach
            <label data-ebt-field="{{ $address }}.district_id">
                <span data-i18n="ebt.district_id">{{ __('ebt.district_id') }}</span>
                <select name="fields[{{ $address }}][district_id]" data-ebt-district>
                    <option value="" data-i18n="ebt.choose">{{ __('ebt.choose') }}</option>
                    @foreach ($districts as $district)
                        <option value="{{ $district->id }}" @selected((string) $district->id === (string) ($data[$address]['district_id'] ?? ''))
                            data-copy-bn="{{ $district->name_bn }}" data-copy-en="{{ $district->name_en }}">{{ app()->isLocale('en') ? $district->name_en : $district->name_bn }}</option>
                    @endforeach
                </select>
                <small class="field-error" data-field-error hidden></small>
            </label>
            <label data-ebt-field="{{ $address }}.upazila_id">
                <span data-i18n="ebt.upazila_id">{{ __('ebt.upazila_id') }}</span>
                <select name="fields[{{ $address }}][upazila_id]" data-ebt-upazila>
                    <option value="" data-i18n="ebt.choose">{{ __('ebt.choose') }}</option>
                    @foreach ($upazilas as $upazila)
                        <option value="{{ $upazila->id }}" data-district="{{ $upazila->district_id }}"
                            @selected((string) $upazila->id === (string) ($data[$address]['upazila_id'] ?? ''))
                            data-copy-bn="{{ $upazila->name_bn }}" data-copy-en="{{ $upazila->name_en }}">{{ app()->isLocale('en') ? $upazila->name_en : $upazila->name_bn }}</option>
                    @endforeach
                </select>
                <small class="field-error" data-field-error hidden></small>
            </label>
        </fieldset>
    @endforeach
</section>
