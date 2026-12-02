@extends('layouts.portal', ['titleBn' => __('certificates.title', [], 'bn'), 'titleEn' => __('certificates.title', [], 'en')])

@section('content')
    <article class="panel portal-stack ebt-print certificate">
        <div class="form-actions ebt-print-actions">
            <a class="portal-action" href="{{ route('certificate.pdf', $certificate->certificate_number) }}" data-i18n="certificates.pdf">{{ __('certificates.pdf') }}</a>
            <button class="portal-action" type="button" data-ebt-print hidden data-i18n="ebt.print">{{ __('ebt.print') }}</button>
        </div>
        <h1 class="panel-heading" data-i18n="certificates.print_title">{{ __('certificates.print_title') }}</h1>
        <p data-i18n="certificates.awarded">{{ __('certificates.awarded') }}</p>
        <h2><x-localized-copy :bn="$info['holder_bn'] ?? ''" :en="$info['holder_en'] ?? ''" /></h2>
        <p data-i18n="certificates.course_completion">{{ __('certificates.course_completion') }}</p>
        <h3><x-localized-copy :bn="$info['course_bn'] ?? ''" :en="$info['course_en'] ?? ''" /></h3>
        <p><bdi>{{ $certificate->certificate_number }}</bdi> · {{ Carbon\CarbonImmutable::parse($certificate->issued_at, 'UTC')->tz('Asia/Dhaka')->format('d-m-Y') }}</p>
        <img width="155" height="155" src="data:image/png;base64,{{ $image }}" alt="{{ __('certificates.qr_alt') }}" data-i18n-alt="certificates.qr_alt">
        <p class="academic-code"><a href="{{ $verification }}">{{ $verification }}</a></p>
    </article>
@endsection

@push('scripts')
    <script type="module" src="{{ asset('js/ebt-application.js') }}?v={{ filemtime(public_path('js/ebt-application.js')) }}"></script>
@endpush
