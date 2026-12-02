@extends('layouts.portal', ['titleBn' => __('payments.receipt', [], 'bn'), 'titleEn' => __('payments.receipt', [], 'en')])

@section('content')
    <article class="panel portal-stack ebt-print">
        <div class="form-actions ebt-print-actions">
            <a class="text-link" href="{{ route('account.ebt.preview', $application) }}" data-i18n="ebt.preview">{{ __('ebt.preview') }}</a>
            <button class="portal-action" type="button" data-ebt-print hidden data-i18n="ebt.print">{{ __('ebt.print') }}</button>
        </div>
        <h1 class="panel-heading" data-i18n="payments.receipt">{{ __('payments.receipt') }}</h1>
        @if ($receipt->environment === 'sandbox')
            <p data-i18n="payments.sandbox_notice">{{ __('payments.sandbox_notice') }}</p>
        @endif
        <dl class="ebt-preview-data">
            <div><dt data-i18n="payments.receipt_number">{{ __('payments.receipt_number') }}</dt><dd>{{ $receipt->receipt_number }}</dd></div>
            <div><dt data-i18n="payments.amount">{{ __('payments.amount') }}</dt><dd>{{ $receipt->currency }} {{ App\Support\MerchantGateway::amount($receipt->amount_minor) }}</dd></div>
            <div><dt data-i18n="payments.provider">{{ __('payments.provider') }}</dt><dd data-i18n="payments.{{ $receipt->provider }}">{{ __('payments.'.$receipt->provider) }}</dd></div>
            <div><dt data-i18n="payments.reference">{{ __('payments.reference') }}</dt><dd>{{ $receipt->merchant_reference }}</dd></div>
            <div><dt data-i18n="payments.transaction">{{ __('payments.transaction') }}</dt><dd>{{ $receipt->transaction_reference }}</dd></div>
            <div><dt data-i18n="payments.issued_at">{{ __('payments.issued_at') }}</dt><dd>{{ Carbon\CarbonImmutable::parse($receipt->issued_at, 'UTC')->tz('Asia/Dhaka')->format('d-m-Y H:i') }}</dd></div>
        </dl>
    </article>
@endsection

@push('scripts')
    <script type="module" src="{{ asset('js/ebt-application.js') }}?v={{ filemtime(public_path('js/ebt-application.js')) }}"></script>
@endpush
