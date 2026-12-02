@extends('layouts.portal', ['titleBn' => __('certificates.title', [], 'bn'), 'titleEn' => __('certificates.title', [], 'en')])

@section('content')
    <section class="panel portal-stack">
        <h1 data-i18n="certificates.title">{{ __('certificates.title') }}</h1>
        <p class="form-message is-error" data-i18n="certificates.pdf_unavailable">{{ __('certificates.pdf_unavailable') }}</p>
        <p><span data-i18n="operations.reference">{{ __('operations.reference') }}</span> <bdi>{{ $reference }}</bdi></p>
        <a class="text-link" href="{{ route('certificate.show', $number) }}" data-i18n="ebt.print">{{ __('ebt.print') }}</a>
    </section>
@endsection
