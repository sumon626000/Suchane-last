@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="certificates.title">{{ __('certificates.title') }}</h1>
        <details class="item-card" @if ($errors->any() || request('student')) open @endif>
            <summary data-i18n="certificates.manual">{{ __('certificates.manual') }}</summary>
            <form class="form-grid" method="get" action="{{ route('office.certificates.index') }}">
                <label><span data-i18n="workflow.student_search">{{ __('workflow.student_search') }}</span><input name="student" value="{{ request('student') }}" maxlength="120"></label>
                <div><button class="portal-action" data-i18n="workflow.filter">{{ __('workflow.filter') }}</button></div>
            </form>
            <form class="form-grid" method="post" action="{{ route('office.certificates.store') }}" enctype="multipart/form-data">
                @csrf
                <label>
                    <span data-i18n="workflow.student">{{ __('workflow.student') }}</span>
                    <select name="holder_id" required>
                        <option value="" data-i18n="ebt.choose">{{ __('ebt.choose') }}</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}" @selected(old('holder_id') == $student->id)>{{ $student->name }} · {{ $student->id }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span data-i18n="workflow.course">{{ __('workflow.course') }}</span>
                    <select name="course_id" required>
                        <option value="" data-i18n="ebt.choose">{{ __('ebt.choose') }}</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected(old('course_id') == $course->id) data-copy-bn="{{ $course->title_bn }}" data-copy-en="{{ $course->title_en }}">{{ app()->isLocale('en') ? $course->title_en : $course->title_bn }}</option>
                        @endforeach
                    </select>
                </label>
                <label><span data-i18n="certificates.pdf_file">{{ __('certificates.pdf_file') }}</span><input type="file" name="pdf_file" accept="application/pdf"></label>
                <label class="ebt-choice full-width"><input type="checkbox" name="confirm_completion" value="1" required><span data-i18n="certificates.completion">{{ __('certificates.completion') }}</span></label>
                <div><button class="portal-action" data-i18n="certificates.issue">{{ __('certificates.issue') }}</button></div>
            </form>
        </details>
        <details class="item-card">
            <summary data-i18n="certificates.auto">{{ __('certificates.auto') }}</summary>
            @if ($approved->isNotEmpty())
                <form class="portal-stack" method="post" action="{{ route('office.certificates.auto') }}">
                    @csrf
                    @foreach ($approved as $application)
                        <label class="ebt-choice"><input type="checkbox" name="applications[]" value="{{ $application->id }}"><span>{{ $application->name }} · {{ $application->tracking_number }} · <x-localized-copy :bn="$application->title_bn" :en="$application->title_en" /></span></label>
                    @endforeach
                    <label class="ebt-choice"><input type="checkbox" name="confirm_completion" value="1" required><span data-i18n="certificates.completion">{{ __('certificates.completion') }}</span></label>
                    <div><button class="portal-action" data-i18n="certificates.issue">{{ __('certificates.issue') }}</button></div>
                </form>
                {{ $approved->links('portal.pagination') }}
            @else
                <p data-i18n="certificates.no_approved">{{ __('certificates.no_approved') }}</p>
            @endif
        </details>
    </section>
    <section class="panel portal-stack">
        <form class="form-grid" method="get" action="{{ route('office.certificates.index') }}">
            <label><span data-i18n="certificates.number">{{ __('certificates.number') }}</span><input name="reference" maxlength="60" value="{{ request('reference') }}"></label>
            <div><button class="portal-action" data-i18n="workflow.filter">{{ __('workflow.filter') }}</button></div>
        </form>
        @forelse ($certificates as $certificate)
            @php
                $snapshot = json_decode($certificate->certificate_snapshot, true);
                $valid = $certificate->status === 'issued' && ! $certificate->revoked_at;
            @endphp
            <article class="item-card portal-stack">
                <h2>{{ $certificate->certificate_number }}</h2>
                <p><x-localized-copy :bn="$snapshot['holder_bn'] ?? ''" :en="$snapshot['holder_en'] ?? ''" /> · <x-localized-copy :bn="$snapshot['course_bn'] ?? ''" :en="$snapshot['course_en'] ?? ''" /></p>
                <a class="text-link" href="{{ route('verify.code', $certificate->verification_code) }}" data-i18n="certificates.verify">{{ __('certificates.verify') }}</a>
                @if ($valid)
                    <div class="form-actions">
                        <a class="text-link" href="{{ route('certificate.show', $certificate->certificate_number) }}" data-i18n="ebt.print">{{ __('ebt.print') }}</a>
                        <a class="text-link" href="{{ route('certificate.pdf', $certificate->certificate_number) }}" data-i18n="certificates.pdf">{{ __('certificates.pdf') }}</a>
                    </div>
                    <form class="form-grid" method="post" action="{{ route('office.certificates.upload', $certificate->id) }}" enctype="multipart/form-data">
                        @csrf
                        <label><span data-i18n="certificates.pdf_file">{{ __('certificates.pdf_file') }}</span><input type="file" name="pdf_file" accept="application/pdf" required></label>
                        <div><button class="portal-action" data-i18n="certificates.upload">{{ __('certificates.upload') }}</button></div>
                    </form>
                    <form method="post" action="{{ route('office.certificates.showcase', $certificate->id) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="featured" value="{{ $certificate->showcased ? 0 : 1 }}">
                        <button class="portal-action" data-i18n="certificates.{{ $certificate->showcased ? 'unfeature' : 'feature' }}">{{ __('certificates.'.($certificate->showcased ? 'unfeature' : 'feature')) }}</button>
                    </form>
                @else
                    <p data-i18n="certificates.revoked">{{ __('certificates.revoked') }}</p>
                @endif
            </article>
        @empty
            <p data-i18n="certificates.no_certificates">{{ __('certificates.no_certificates') }}</p>
        @endforelse
        {{ $certificates->links('portal.pagination') }}
    </section>
@endsection
