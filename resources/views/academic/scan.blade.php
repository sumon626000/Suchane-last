@extends('layouts.portal', ['titleBn' => __('academic.scan', [], 'bn'), 'titleEn' => __('academic.scan', [], 'en')])

@section('content')
    <section class="panel portal-stack">
        <a class="text-link" href="{{ route('account.dashboard') }}" data-i18n="academic.student">{{ __('academic.student') }}</a>
        <h1 class="panel-heading" data-i18n="academic.scan">{{ __('academic.scan') }}</h1>
        @include('accounts.messages')
        <p data-i18n="academic.scan_help">{{ __('academic.scan_help') }}</p>
        <button class="portal-action" type="button" data-start-camera hidden data-i18n="academic.camera">{{ __('academic.camera') }}</button>
        <video class="academic-camera" data-attendance-camera playsinline muted hidden></video>
        <p class="form-message is-error" data-camera-error data-i18n="academic.camera_fail" role="status" hidden>{{ __('academic.camera_fail') }}</p>
        <form class="form-grid" method="post" action="{{ route('attendance.check') }}">
            @csrf
            <label><span data-i18n="academic.code">{{ __('academic.code') }}</span><input name="token" value="{{ $code }}" maxlength="160" autocomplete="off" spellcheck="false" required></label>
            <div><button class="portal-action" data-i18n="academic.check">{{ __('academic.check') }}</button></div>
        </form>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/attendance-scan.js') }}?v={{ filemtime(public_path('js/attendance-scan.js')) }}" type="module"></script>
@endpush
