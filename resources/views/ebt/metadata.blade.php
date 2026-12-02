<dl class="ebt-metadata">
    @foreach (['branch' => 'portal.branch_name', 'course' => 'catalogue.courses', 'session' => 'catalogue.sessions', 'batch' => 'catalogue.batches'] as $name => $label)
        @if (filled($draft->admission_snapshot[$name.'_bn'] ?? null) || filled($policy->offering->{$name.'_bn'} ?? null))
            <div>
                <dt data-i18n="{{ $label }}">{{ __($label) }}</dt>
                <dd><x-localized-copy :bn="$draft->admission_snapshot[$name.'_bn'] ?? $policy->offering->{$name.'_bn'}" :en="$draft->admission_snapshot[$name.'_en'] ?? $policy->offering->{$name.'_en'}" /></dd>
            </div>
        @endif
    @endforeach
    <div>
        <dt data-i18n="ebt.version">{{ __('ebt.version') }}</dt>
        <dd>{{ $policy->version->version }}</dd>
    </div>
</dl>
