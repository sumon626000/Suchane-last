<section class="panel portal-stack">
    <h2 class="panel-heading" data-i18n="ebt.instructions">{{ __('ebt.instructions') }}</h2>
    <p data-i18n="ebt.paper_mobile">{{ __('ebt.paper_mobile') }}</p>
    @if (filled($policy->documents['extra_documents_bn'] ?? null) || filled($policy->documents['extra_documents_en'] ?? null))
        <p class="entry-text"><x-localized-copy :bn="$policy->documents['extra_documents_bn'] ?? ''" :en="$policy->documents['extra_documents_en'] ?? ''" /></p>
    @endif
    <h3 data-i18n="ebt.physical">{{ __('ebt.physical') }}</h3>
    <ul class="ebt-instruction-list">
        <li data-i18n="ebt.paper_photo">{{ __('ebt.paper_photo') }}</li>
        @unless ($policy->documents['education_document'] ?? false)
            <li data-i18n="ebt.paper_education_physical">{{ __('ebt.paper_education_physical') }}</li>
        @endunless
        @if (($policy->documents['passport_submission'] ?? 'physical') === 'physical')
            <li data-i18n="ebt.paper_passport">{{ __('ebt.paper_passport') }}</li>
        @endif
        @if (($policy->documents['citizenship_submission'] ?? 'physical') === 'physical')
            <li data-i18n="ebt.paper_citizenship">{{ __('ebt.paper_citizenship') }}</li>
        @endif
    </ul>
    @if (filled($policy->documents['document_due_bn'] ?? null) || filled($policy->documents['document_due_en'] ?? null))
        <p class="entry-text"><x-localized-copy :bn="$policy->documents['document_due_bn'] ?? ''" :en="$policy->documents['document_due_en'] ?? ''" /></p>
    @else
        <p class="metadata" data-i18n="ebt.paper_due">{{ __('ebt.paper_due') }}</p>
    @endif
</section>
