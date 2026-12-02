@extends('layouts.portal', ['titleBn' => __('ebt.my_applications', [], 'bn'), 'titleEn' => __('ebt.my_applications', [], 'en')])

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="ebt.my_applications">{{ __('ebt.my_applications') }}</h1>
        @include('accounts.messages')
        <div class="form-actions">
            <a class="portal-action" href="{{ route('account.admission-selection') }}" data-i18n="academic.new_application">{{ __('academic.new_application') }}</a>
            <a class="text-link" href="{{ route('account.dashboard') }}" data-i18n="academic.student">{{ __('academic.student') }}</a>
        </div>
        @forelse ($drafts as $draft)
            <article class="item-card">
                <h2><x-localized-copy :bn="$draft->admission_snapshot['course_bn'] ?? __('ebt.title', [], 'bn')" :en="$draft->admission_snapshot['course_en'] ?? __('ebt.title', [], 'en')" /></h2>
                <p><x-localized-copy :bn="$draft->admission_snapshot['session_bn'] ?? ''" :en="$draft->admission_snapshot['session_en'] ?? ''" /></p>
                @php
                    $status = App\Support\AdmissionWorkflow::status($draft->status);
                @endphp
                <p data-i18n="workflow.{{ $status }}">{{ __('workflow.'.$status) }}</p>
                @if ($draft->submitted_at)
                    <a class="text-link" href="{{ route('account.ebt.preview', $draft->id) }}">{{ $draft->tracking_number }}</a>
                @else
                    <a class="text-link" href="{{ route('account.ebt.edit', $draft->id) }}" data-i18n="ebt.continue_draft">{{ __('ebt.continue_draft') }}</a>
                @endif
            </article>
        @empty
            <p data-i18n="ebt.none">{{ __('ebt.none') }}</p>
        @endforelse
        {{ $drafts->links('portal.pagination') }}
    </section>
@endsection
