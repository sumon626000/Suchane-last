@extends('layouts.portal', ['titleBn' => __('catalogue.selection', [], 'bn'), 'titleEn' => __('catalogue.selection', [], 'en')])

@section('content')
    <section class="panel portal-stack auth-panel">
        <h1 class="panel-heading" data-i18n="catalogue.selection">{{ __('catalogue.selection') }}</h1>
        <a class="text-link" href="{{ route('account.dashboard') }}" data-i18n="academic.student">{{ __('academic.student') }}</a>
        @include('accounts.messages')
        @if ($selection)
            <p class="form-message" role="status" data-i18n="catalogue.selection_saved">{{ __('catalogue.selection_saved') }}</p>
            <dl class="item-details">
                @foreach (['branch' => ['portal.branch_name', 'name'], 'course' => ['catalogue.courses', 'title'], 'session' => ['catalogue.sessions', 'title'], 'batch' => ['catalogue.batches', 'title']] as $type => [$label, $field])
                    @if ($selection[$type])
                        <dt data-i18n="{{ $label }}">{{ __($label) }}</dt>
                        <dd><x-localized-copy :bn="$selection[$type]->{$field.'_bn'}" :en="$selection[$type]->{$field.'_en'}" /></dd>
                    @endif
                @endforeach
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
            <nav class="portal-stack" aria-label="{{ __('catalogue.application_options') }}" data-i18n-aria-label="catalogue.application_options">
                @foreach (['course_application', 'stipend_application', 'experience_certificate'] as $option)
                    <a class="portal-action" href="{{ route('courses.index') }}" data-i18n="catalogue.{{ $option }}">{{ __('catalogue.'.$option) }}</a>
                @endforeach
            </nav>
        @endif

    </section>
@endsection
