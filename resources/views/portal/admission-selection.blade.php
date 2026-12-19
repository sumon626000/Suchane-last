@extends('layouts.portal', ['titleBn' => __('catalogue.selection', [], 'bn'), 'titleEn' => __('catalogue.selection', [], 'en')])

@section('content')
    <section class="panel portal-stack auth-panel admission-actions-panel">
        <h1 class="panel-heading" data-i18n="catalogue.selection">{{ __('catalogue.selection') }}</h1>
        <a class="admission-dashboard-button" href="{{ route('account.dashboard') }}">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="3" width="7" height="7" rx="1.5" /><rect x="14" y="3" width="7" height="7" rx="1.5" /><rect x="3" y="14" width="7" height="7" rx="1.5" /><rect x="14" y="14" width="7" height="7" rx="1.5" /></svg>
            <span data-i18n="academic.student">{{ __('academic.student') }}</span>
        </a>
        @include('accounts.messages')
        @if ($selection)
            <p class="form-message" role="status" data-i18n="catalogue.selection_saved">{{ __('catalogue.selection_saved') }}</p>
            <dl class="item-details">
                @foreach (['branch' => ['portal.branch_name', 'name'], 'course' => ['catalogue.courses', 'title'], 'batch' => ['catalogue.batches', 'title']] as $type => [$label, $field])
                    @if ($selection[$type])
                        <dt data-i18n="{{ $label }}">{{ __($label) }}</dt>
                        <dd><x-localized-copy :bn="$selection[$type]->{$field.'_bn'}" :en="$selection[$type]->{$field.'_en'}" /></dd>
                    @endif
                @endforeach
                @if (filled($selection['course']?->level))
                    <dt data-i18n="catalogue.level">{{ __('catalogue.level') }}</dt>
                    <dd>{{ $selection['course']->level }}</dd>
                @endif
            </dl>
            <form method="post" action="{{ route('account.ebt.start') }}">
                @csrf
                <button class="portal-action" type="submit" data-i18n="ebt.start">{{ __('ebt.start') }}</button>
            </form>
            <a class="text-link" href="{{ route('account.admission-selection', ['change' => 1]) }}" data-i18n="academic.change_selection">{{ __('academic.change_selection') }}</a>
        @else
            @if ($expired)
                <p class="form-message" data-i18n="catalogue.selection_expired">{{ __('catalogue.selection_expired') }}</p>
            @endif
            <nav class="application-options" aria-label="{{ __('catalogue.application_options') }}" data-i18n-aria-label="catalogue.application_options">
                @foreach (['course_application', 'stipend_application', 'experience_certificate'] as $option)
                    <a class="application-option" href="{{ route('courses.index') }}">
                        <span class="application-option-icon" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                @if ($option === 'course_application')
                                    <path d="m2 8 10-5 10 5-10 5-10-5Zm4 2v7c4 3 8 3 12 0v-7M22 8v7" />
                                @elseif ($option === 'stipend_application')
                                    <rect x="3" y="5" width="18" height="14" rx="2" /><circle cx="12" cy="12" r="3" /><path d="M6 9h1m10 6h1" />
                                @else
                                    <path d="M13 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v6M7 7h8m-8 4h5m4 7-1 4 3-2 3 2-1-4" /><circle cx="18" cy="15" r="3" />
                                @endif
                            </svg>
                        </span>
                        <span class="application-option-label" data-i18n="catalogue.{{ $option }}">{{ __('catalogue.'.$option) }}</span>
                        <svg class="application-option-arrow" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 5 7 7-7 7" /></svg>
                    </a>
                @endforeach
            </nav>
        @endif

    </section>
@endsection
