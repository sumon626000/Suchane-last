<section id="session-forms" class="panel portal-stack">
    <h2 class="panel-heading" data-i18n="catalogue.versions">{{ __('catalogue.versions') }}</h2>
    @foreach ($versions as $version)
        @php
            $documents = json_decode($version->document_rules, true) ?? [];
            $rules = json_decode($version->field_rules ?? '{}', true) ?? [];
            $status = $version->published_at ? 'published' : 'draft';
        @endphp
        <details class="item-card">
            <summary>
                <strong data-i18n="catalogue.version">{{ __('catalogue.version') }}</strong> {{ $version->version }}
                <span class="metadata" data-i18n="catalogue.{{ $status }}">{{ __('catalogue.'.$status) }}</span>
            </summary>
            <p class="entry-text"><x-localized-copy :bn="$version->declaration_bn" :en="$version->declaration_en" /></p>
            <p class="entry-text"><x-localized-copy :bn="$rules['eligibility_bn'] ?? ''" :en="$rules['eligibility_en'] ?? ''" /></p>
            @if (isset($documents['identity_document']))
                <p data-i18n="catalogue.{{ $documents['identity_document'] }}">{{ __('catalogue.'.$documents['identity_document']) }}</p>
            @endif
            <p data-i18n="catalogue.fixed_documents">{{ __('catalogue.fixed_documents') }}</p>
            @foreach (['min_age', 'max_age'] as $field)
                @if (isset($rules[$field]))
                    <p><span data-i18n="catalogue.{{ $field }}">{{ __('catalogue.'.$field) }}</span> {{ $rules[$field] }}</p>
                @endif
            @endforeach
            <p class="entry-text"><x-localized-copy :bn="$documents['extra_documents_bn'] ?? ''" :en="$documents['extra_documents_en'] ?? ''" /></p>
            @foreach (['identity_sides' => 'single', 'passport_submission' => 'physical', 'citizenship_submission' => 'physical'] as $field => $default)
                @php
                    $choice = $documents[$field] ?? $default;
                @endphp
                <p>
                    <span data-i18n="catalogue.{{ $field }}">{{ __('catalogue.'.$field) }}</span>
                    <strong data-i18n="catalogue.{{ $choice }}">{{ __('catalogue.'.$choice) }}</strong>
                </p>
            @endforeach
            <p class="entry-text"><x-localized-copy :bn="$documents['document_due_bn'] ?? ''" :en="$documents['document_due_en'] ?? ''" /></p>
            @unless ($version->published_at)
                <form method="post" action="{{ route('catalogue.versions.publish', [$admissionSession->id, $version->id]) }}">
                    @csrf
                    <button class="portal-action" type="submit" data-i18n="portal.publish">{{ __('portal.publish') }}</button>
                </form>
            @endunless
        </details>
    @endforeach
    <details class="item-card" @if ($versions->isEmpty() || old('declaration_bn')) open @endif>
        <summary data-i18n="catalogue.new_version">{{ __('catalogue.new_version') }}</summary>
        <form method="post" class="form-grid" action="{{ route('catalogue.versions.store', $admissionSession->id) }}">
            @csrf
            @foreach (['declaration_bn', 'declaration_en'] as $field)
                <x-catalogue-field :name="$field" type="textarea" :value="old($field)" rows="5" maxlength="12000" required />
            @endforeach
            @foreach (['eligibility_bn', 'eligibility_en', 'extra_documents_bn', 'extra_documents_en'] as $field)
                <x-catalogue-field :name="$field" type="textarea" :value="old($field)" rows="4" maxlength="3000" />
            @endforeach
            @foreach (['min_age', 'max_age'] as $field)
                <x-catalogue-field :name="$field" :value="old($field)" inputmode="numeric" maxlength="3" />
            @endforeach
            <label>
                <span data-i18n="catalogue.identity_document">{{ __('catalogue.identity_document') }}</span>
                <select name="identity_document" required>
                    @foreach (['nid', 'nid_or_birth'] as $kind)
                        <option value="{{ $kind }}" @selected(old('identity_document', 'nid') === $kind) data-i18n="catalogue.{{ $kind }}">{{ __('catalogue.'.$kind) }}</option>
                    @endforeach
                </select>
            </label>
            <x-catalogue-checkbox name="education_document" :checked="old('education_document', false)" />
            @foreach (['identity_sides' => ['single', 'front_back'], 'passport_submission' => ['physical', 'online'], 'citizenship_submission' => ['physical', 'online']] as $field => $options)
                <label>
                    <span data-i18n="catalogue.{{ $field }}">{{ __('catalogue.'.$field) }}</span>
                    <select name="{{ $field }}">
                        @foreach ($options as $option)
                            <option value="{{ $option }}" @selected(old($field, $options[0]) === $option) data-i18n="catalogue.{{ $option }}">{{ __('catalogue.'.$option) }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <x-catalogue-checkbox name="bank_required_for_stipend" :checked="old('bank_required_for_stipend', true)" />
            @foreach (['document_due_bn', 'document_due_en'] as $field)
                <x-catalogue-field :name="$field" type="textarea" :value="old($field)" rows="3" maxlength="600" />
            @endforeach
            <p class="full-width" data-i18n="catalogue.fixed_documents">{{ __('catalogue.fixed_documents') }}</p>
            <button class="portal-action" type="submit" data-i18n="portal.save">{{ __('portal.save') }}</button>
        </form>
    </details>
</section>
