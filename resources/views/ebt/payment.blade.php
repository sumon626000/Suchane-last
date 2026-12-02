<section class="panel portal-stack ebt-print-actions" id="application-payment">
    <h2 class="panel-heading" data-i18n="payments.fee_title">{{ __('payments.fee_title') }}</h2>
    @php
        $attempt = $payment['attempt'];
        $receipt = $payment['receipt'];
    @endphp
    <p><strong data-i18n="payments.amount">{{ __('payments.amount') }}</strong> {{ $draft->currency }} {{ App\Support\MerchantGateway::amount($draft->fee_minor ?? 0) }}</p>
    @if (filled($payment['instructions_bn']) || filled($payment['instructions_en']))
        <p class="entry-text"><x-localized-copy :bn="$payment['instructions_bn'] ?? ''" :en="$payment['instructions_en'] ?? ''" /></p>
    @endif
    @if ($draft->fee_minor === 0)
        <p data-i18n="payments.free">{{ __('payments.free') }}</p>
    @elseif ($receipt)
        <p class="form-message" data-i18n="payments.paid">{{ __('payments.paid') }}</p>
        <a class="text-link" href="{{ route('account.ebt.payments.receipt', $draft->id) }}" data-i18n="payments.receipt">{{ __('payments.receipt') }}</a>
    @else
        @if ($attempt)
            <p><span data-i18n="payments.{{ $attempt->provider }}">{{ __('payments.'.$attempt->provider) }}</span> · <bdi>{{ $attempt->merchant_reference }}</bdi></p>
            @if ($attempt->environment === 'sandbox')
                <p class="metadata" data-i18n="payments.sandbox_notice">{{ __('payments.sandbox_notice') }}</p>
            @endif
            <p class="form-message" role="status" data-i18n="payments.{{ $attempt->status }}">{{ __('payments.'.$attempt->status) }}</p>
            @if ($attempt->gateway_reference && in_array($attempt->status, App\Support\ApplicationPayments::Open, true))
                <form class="form-actions" method="post" action="{{ route('account.ebt.payments.verify', [$draft->id, $attempt->checkout_key]) }}">
                    @csrf
                    <button class="portal-action" data-i18n="payments.check">{{ __('payments.check') }}</button>
                    @if ($attempt->checkout_url && $attempt->status === 'pending')
                        <a class="text-link" href="{{ $attempt->checkout_url }}" rel="noreferrer" data-i18n="payments.resume">{{ __('payments.resume') }}</a>
                    @endif
                </form>
            @endif
        @endif
        @if (! $attempt || ! in_array($attempt->status, App\Support\ApplicationPayments::Open, true))
            @if ($payment['ready'])
                <div class="form-actions">
                    @forelse ($payment['providers'] as $provider => $environment)
                        <form method="post" action="{{ route('account.ebt.payments.start', [$draft->id, $provider]) }}">
                            @csrf
                            <button class="portal-action" type="submit"><span data-i18n="payments.{{ $provider }}">{{ __('payments.'.$provider) }}</span> @if ($environment === 'sandbox') · <span data-i18n="payments.sandbox">{{ __('payments.sandbox') }}</span> @endif</button>
                        </form>
                    @empty
                        <p data-i18n="payments.unavailable">{{ __('payments.unavailable') }}</p>
                    @endforelse
                </div>
            @else
                @php
                    $why = ! $draft->submitted_at ? 'submit_due' : ($payment['timing'] === 'after_approval' && $draft->status !== 'cancelled' ? 'approval_due' : 'not_due');
                @endphp
                <p data-i18n="payments.{{ $why }}">{{ __('payments.'.$why) }}</p>
            @endif
        @endif
    @endif
</section>
