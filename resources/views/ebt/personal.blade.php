<section class="panel portal-stack">
    <h2 class="panel-heading" data-i18n="ebt.personal">{{ __('ebt.personal') }}</h2>
    <div class="form-grid">
        @foreach (['applicant', 'father', 'mother'] as $person)
            @foreach (['bn', 'en'] as $locale)
                @php
                    $field = $person.'_'.$locale;
                @endphp
                <x-ebt-field :field="$field" :value="$data[$field] ?? null" :lang="$locale" maxlength="120" :autocapitalize="$locale === 'en' ? 'characters' : 'off'" />
            @endforeach
        @endforeach
        <label data-ebt-field="identity_type">
            <span data-i18n="ebt.identity_type">{{ __('ebt.identity_type') }}</span>
            <select name="fields[identity_type]" data-ebt-identity>
                @foreach ($policy->identities() as $type)
                    @php
                        $identityLabel = $type === 'nid' ? 'nid_number' : 'birth_registration_number';
                    @endphp
                    <option value="{{ $type }}" @selected(($data['identity_type'] ?? 'nid') === $type) data-i18n="ebt.{{ $identityLabel }}">{{ __('ebt.'.$identityLabel) }}</option>
                @endforeach
            </select>
            <small class="field-error" data-field-error hidden></small>
        </label>
        <x-ebt-field field="identity_number" :label="($data['identity_type'] ?? 'nid') === 'nid' ? 'nid_number' : 'birth_registration_number'"
            :value="$data['identity_number'] ?? null" inputmode="numeric" maxlength="30" autocomplete="off" />
        <x-ebt-field field="email" type="email" :value="$data['email'] ?? null" maxlength="120" autocomplete="email" />
        <x-ebt-field field="mobile" type="tel" :value="$data['mobile'] ?? null" maxlength="32" autocomplete="tel" />
        <x-ebt-field field="birth_date" type="date" :value="$data['birth_date'] ?? null" />
        <div class="ebt-age">
            <span data-i18n="ebt.age">{{ __('ebt.age') }}</span>
            <output data-ebt-age data-age="{{ $data['age'] ?? '' }}">{{ isset($data['age']) ? App\Support\LocalizedValues::digits($data['age'], App\Support\SiteLanguage::from(app()->getLocale())) : '—' }}</output>
            @if ($policy->ageReference)
                <small data-i18n="catalogue.age_reference_date">{{ __('catalogue.age_reference_date') }}</small>
                <small>{{ $policy->ageReference }}</small>
            @endif
        </div>
        <label data-ebt-field="gender">
            <span data-i18n="ebt.gender">{{ __('ebt.gender') }}</span>
            <select name="fields[gender]" data-ebt-gender>
                <option value="" data-i18n="ebt.choose">{{ __('ebt.choose') }}</option>
                @foreach (App\Support\EbtFields::Genders as $gender)
                    <option value="{{ $gender }}" @selected(($data['gender'] ?? null) === $gender) data-i18n="ebt.{{ $gender }}">{{ __('ebt.'.$gender) }}</option>
                @endforeach
            </select>
            <small class="field-error" data-field-error hidden></small>
        </label>
        <label data-ebt-field="blood_group">
            <span data-i18n="ebt.blood_group">{{ __('ebt.blood_group') }}</span>
            <select name="fields[blood_group]">
                <option value="" data-i18n="ebt.optional">{{ __('ebt.optional') }}</option>
                @foreach (App\Support\EbtFields::BloodGroups as $group)
                    <option value="{{ $group }}" @selected(($data['blood_group'] ?? null) === $group)>{{ $group }}</option>
                @endforeach
            </select>
            <small class="field-error" data-field-error hidden></small>
        </label>
        <x-ebt-field field="nationality" :value="$data['nationality'] ?? null" maxlength="80" />
        <x-ebt-field field="religion" :value="$data['religion'] ?? null" maxlength="80" />
        @foreach (['disability', 'overseas_work'] as $field)
            <fieldset class="ebt-fieldset" data-ebt-field="{{ $field }}">
                <legend data-i18n="ebt.{{ $field }}">{{ __('ebt.'.$field) }}</legend>
                <div class="form-actions">
                    @foreach (['yes' => true, 'no' => false] as $option => $value)
                        <label class="ebt-choice">
                            <input type="radio" name="fields[{{ $field }}]" value="{{ $value ? '1' : '0' }}" @checked(($data[$field] ?? null) === $value)>
                            <span data-i18n="ebt.{{ $option }}">{{ __('ebt.'.$option) }}</span>
                        </label>
                    @endforeach
                </div>
                <small class="field-error" data-field-error hidden></small>
            </fieldset>
        @endforeach
    </div>
</section>
