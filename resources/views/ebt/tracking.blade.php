@extends('layouts.portal', ['titleBn' => __('workflow.title', [], 'bn'), 'titleEn' => __('workflow.title', [], 'en')])

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="workflow.title">{{ __('workflow.title') }}</h1>
        @include('accounts.messages')
        <form method="post" action="{{ route('applications.track.lookup') }}" class="form-grid">
            @csrf
            <label>
                <span data-i18n="workflow.reference">{{ __('workflow.reference') }}</span>
                <input name="reference" maxlength="48" autocomplete="off" required>
            </label>
            <div><button class="portal-action" type="submit" data-i18n="workflow.lookup">{{ __('workflow.lookup') }}</button></div>
        </form>
        @isset($lookedUp)
            @php
                $resultText = isset($result) ? $result : 'not_found';
            @endphp
            <p class="form-message" role="status" data-i18n="workflow.{{ $resultText }}">{{ __('workflow.'.$resultText) }}</p>
            @if (isset($result))
                <a class="text-link" href="{{ route('account.ebt.index') }}" data-i18n="workflow.track_account">{{ __('workflow.track_account') }}</a>
            @endif
        @endisset
    </section>
@endsection
