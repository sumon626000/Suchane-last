@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="payments.title">{{ __('payments.title') }}</h1>
        @unless ($live)
            <p class="metadata" data-i18n="payments.live_disabled">{{ __('payments.live_disabled') }}</p>
        @endunless
        @foreach (App\Support\MerchantGateway::CredentialFields as $provider => $fields)
            <details class="item-card" @if ($errors->any()) open @endif>
                <summary data-i18n="payments.{{ $provider }}">{{ __('payments.'.$provider) }}</summary>
                <div class="portal-stack">
                    <p><span data-i18n="payments.callback">{{ __('payments.callback') }}</span> <bdi>{{ rtrim(config('app.url'), '/') . route('payments.return', ['provider' => $provider], absolute: false) }}</bdi></p>
                    @foreach (['sandbox', 'live'] as $environment)
                        @if ($profile = $profiles->get($provider.'|'.$environment))
                            <p class="metadata"><span data-i18n="payments.{{ $environment }}">{{ __('payments.'.$environment) }}</span> · <span data-i18n="payments.saved_credentials">{{ __('payments.saved_credentials') }}</span> · <span data-i18n="payments.{{ $profile->enabled ? 'enabled' : 'disabled' }}">{{ __('payments.'.($profile->enabled ? 'enabled' : 'disabled')) }}</span></p>
                        @endif
                    @endforeach
                    <p data-i18n="payments.new_credentials">{{ __('payments.new_credentials') }}</p>
                    <form class="form-grid" method="post" action="{{ route('office.payments.configure', $provider) }}">
                        @csrf
                        <label>
                            <span data-i18n="payments.environment">{{ __('payments.environment') }}</span>
                            <select name="environment">
                                <option value="sandbox" data-i18n="payments.sandbox">{{ __('payments.sandbox') }}</option>
                                <option value="live" data-i18n="payments.live">{{ __('payments.live') }}</option>
                            </select>
                        </label>
                        <label>
                            <span data-i18n="payments.enabled">{{ __('payments.enabled') }}</span>
                            <select name="enabled">
                                <option value="0" data-i18n="payments.disabled">{{ __('payments.disabled') }}</option>
                                <option value="1" data-i18n="payments.enabled">{{ __('payments.enabled') }}</option>
                            </select>
                        </label>
                        @foreach ($fields as $field)
                            <label @class(['full-width' => str_ends_with($field, '_key') && $provider === 'nagad'])>
                                <span data-i18n="payments.{{ $field }}">{{ __('payments.'.$field) }}</span>
                                @if (in_array($field, ['gateway_public_key', 'merchant_private_key'], true))
                                    <textarea name="credentials[{{ $field }}]" rows="3" maxlength="6000" autocomplete="off" spellcheck="false"></textarea>
                                @else
                                    <input name="credentials[{{ $field }}]" type="{{ $field === 'server_ipv4' ? 'text' : 'password' }}" maxlength="256" autocomplete="off">
                                @endif
                            </label>
                        @endforeach
                        <label><span data-i18n="payments.current_password">{{ __('payments.current_password') }}</span><input type="password" name="current_password" autocomplete="current-password" required></label>
                        <div class="full-width"><button class="portal-action" data-i18n="portal.save">{{ __('portal.save') }}</button></div>
                    </form>
                </div>
            </details>
        @endforeach
    </section>
    <section class="panel portal-stack">
        <form class="form-grid" method="get" action="{{ route('office.payments.index') }}">
            @foreach (['provider' => App\Support\MerchantGateway::Providers, 'environment' => ['sandbox', 'live'], 'status' => App\Support\ApplicationPayments::States] as $field => $choices)
                <label>
                    <span data-i18n="{{ $field === 'status' ? 'workflow.status' : 'payments.'.$field }}">{{ __($field === 'status' ? 'workflow.status' : 'payments.'.$field) }}</span>
                    <select name="{{ $field }}">
                        <option value="" data-i18n="workflow.show_all">{{ __('workflow.show_all') }}</option>
                        @foreach ($choices as $choice)
                            <option value="{{ $choice }}" @selected(request($field) === $choice) data-i18n="payments.{{ $choice }}">{{ __('payments.'.$choice) }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <label><span data-i18n="payments.reference">{{ __('payments.reference') }}</span><input name="reference" maxlength="48" value="{{ request('reference') }}"></label>
            <div class="form-actions full-width">
                <button class="portal-action" data-i18n="workflow.filter">{{ __('workflow.filter') }}</button>
                <a class="text-link" href="{{ route('office.payments.export', request()->only(['provider', 'environment', 'status', 'reference'])) }}" data-i18n="workflow.export">{{ __('workflow.export') }}</a>
            </div>
        </form>
        @forelse ($attempts as $attempt)
            <article class="item-card portal-stack">
                <h2><bdi>{{ $attempt->merchant_reference }}</bdi></h2>
                <p><span data-i18n="payments.{{ $attempt->provider }}">{{ __('payments.'.$attempt->provider) }}</span> · <span data-i18n="payments.{{ $attempt->environment }}">{{ __('payments.'.$attempt->environment) }}</span> · {{ $attempt->currency }} {{ App\Support\MerchantGateway::amount($attempt->amount_minor) }}</p>
                <p><span data-i18n="payments.{{ $attempt->status }}">{{ __('payments.'.$attempt->status) }}</span> · <a href="{{ route('office.applications.show', $attempt->application_id) }}">{{ $attempt->tracking_number }}</a></p>
                @if ($attempt->status !== 'paid')
                    <form class="form-grid" method="post" action="{{ route('office.payments.verify', $attempt->id) }}">
                        @csrf
                        @unless ($attempt->gateway_reference)
                            <label><span data-i18n="payments.gateway_reference">{{ __('payments.gateway_reference') }}</span><input name="gateway_reference" maxlength="120" required></label>
                        @endunless
                        <div><button class="portal-action" data-i18n="payments.check">{{ __('payments.check') }}</button></div>
                    </form>
                @else
                    <details class="item-card">
                        <summary data-i18n="payments.refund">{{ __('payments.refund') }}</summary>
                        @foreach ($refunds->get($attempt->id, collect()) as $refund)
                            <p>{{ $refund->provider_reference }} · {{ $refund->currency }} {{ App\Support\MerchantGateway::amount($refund->amount_minor) }} · {{ $refund->settled_at }}</p>
                        @endforeach
                        <form class="form-grid" action="{{ route('office.payments.refund', $attempt->id) }}" method="post">
                            @csrf
                            @foreach (['refund_reference', 'refund_amount', 'current_password'] as $field)
                                <label>
                                    <span data-i18n="payments.{{ $field }}">{{ __('payments.'.$field) }}</span>
                                    <input name="{{ $field }}" type="{{ $field === 'current_password' ? 'password' : 'text' }}" required>
                                </label>
                            @endforeach
                            <label class="ebt-choice full-width"><input type="checkbox" name="confirm_refund" value="1" required><span data-i18n="payments.refund_confirm">{{ __('payments.refund_confirm') }}</span></label>
                            <div><button class="portal-action" data-i18n="payments.refund_record">{{ __('payments.refund_record') }}</button></div>
                        </form>
                    </details>
                @endif
            </article>
        @empty
            <p data-i18n="payments.none">{{ __('payments.none') }}</p>
        @endforelse
        {{ $attempts->links('portal.pagination') }}
    </section>
@endsection
