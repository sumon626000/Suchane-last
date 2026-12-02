@extends('layouts.portal', ['titleBn' => __('certificates.verify', [], 'bn'), 'titleEn' => __('certificates.verify', [], 'en')])

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="certificates.verify">{{ __('certificates.verify') }}</h1>
        @include('accounts.messages')
        <form class="form-grid" action="{{ route('verify.post') }}" method="post">
            @csrf
            <label><span data-i18n="certificates.number">{{ __('certificates.number') }}</span><input name="certificate_no" maxlength="128" autocomplete="off" required></label>
            <div><button class="portal-action" data-i18n="certificates.verify">{{ __('certificates.verify') }}</button></div>
        </form>
        @if ($searched ?? false)
            @php
                $result = ! $certificate ? 'no_match' : ($certificate->status === 'issued' && ! $certificate->revoked_at ? 'verified' : 'revoked');
            @endphp
            <p class="form-message" role="status" data-i18n="certificates.{{ $result }}">{{ __('certificates.'.$result) }}</p>
            @if ($result === 'verified')
                <p><bdi>{{ $certificate->certificate_number }}</bdi> · <x-localized-copy :bn="$info['course_bn'] ?? ''" :en="$info['course_en'] ?? ''" /></p>
                <p><span data-i18n="certificates.issued_at">{{ __('certificates.issued_at') }}</span> {{ Carbon\CarbonImmutable::parse($certificate->issued_at, 'UTC')->tz('Asia/Dhaka')->format('d-m-Y') }}</p>
            @endif
        @endif
    </section>
@endsection
