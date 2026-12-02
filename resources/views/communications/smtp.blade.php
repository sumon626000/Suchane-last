@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="admin-title" data-i18n="communications.smtp_title">{{ __('communications.smtp_title') }}</h1>
        <p data-i18n="communications.{{ $active ? 'smtp_active' : 'smtp_inactive' }}">{{ __('communications.'.($active ? 'smtp_active' : 'smtp_inactive')) }}</p>
        <dl class="item-details">
            <dt data-i18n="communications.smtp_transport">{{ __('communications.smtp_transport') }}</dt><dd>{{ $driver ?? '—' }}</dd>
            <dt data-i18n="communications.smtp_relay">{{ __('communications.smtp_relay') }}</dt><dd>{{ $relay ?? __('communications.smtp_private_relay') }}</dd>
            <dt data-i18n="communications.smtp_sender">{{ __('communications.smtp_sender') }}</dt><dd>{{ $sender }}</dd>
            <dt data-i18n="communications.smtp_tls">{{ __('communications.smtp_tls') }}</dt><dd>{{ $tls ? __('communications.smtp_required') : __('communications.smtp_optional') }}</dd>
        </dl>
        <p data-i18n="communications.smtp_config_help">{{ __('communications.smtp_config_help') }}</p>
        <code>MAIL_MAILER, MAIL_SCHEME, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS, MAIL_REQUIRE_TLS</code>
        @if ($active)
            <form method="post" action="{{ route('office.smtp.test') }}" class="form-grid">
                @csrf
                <x-account-field name="current_password" label="current_password" type="password" autocomplete="current-password" />
                <button type="submit" class="portal-action" data-i18n="communications.smtp_test">{{ __('communications.smtp_test') }}</button>
            </form>
        @endif
    </section>
@endsection
