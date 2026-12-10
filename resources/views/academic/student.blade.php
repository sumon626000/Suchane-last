@extends('layouts.portal', ['titleBn' => __('academic.student', [], 'bn'), 'titleEn' => __('academic.student', [], 'en')])

@section('content')
    <div class="portal-stack student-dashboard">
        <section id="my-notifications" class="panel portal-stack">
            <h2 class="panel-heading" data-i18n="review.notifications_deadlines">{{ __('review.notifications_deadlines') }}</h2>
            @foreach ($deadlines as $deadline)
                @if ($deadline->closes_at)
                    <p>{{ __('workflow.'.$deadline->status) }} · {{ Carbon\CarbonImmutable::parse($deadline->closes_at)->tz('Asia/Dhaka')->format('d-m-Y H:i') }}
                        @if (Carbon\CarbonImmutable::parse($deadline->closes_at)->isPast()) · <span data-i18n="review.expired">{{ __('review.expired') }}</span> @endif
                        <a href="{{ route('account.ebt.preview', $deadline->id) }}">{{ __('review.view_application') }}</a>
                    </p>
                @endif
            @endforeach
            @forelse ($notifications as $notification)
                <article class="item-card">
                    <p>{{ __('communications.'.$notification->event_code) }} · <span data-i18n="review.{{ $notification->read_at ? 'read' : 'unread' }}">{{ __('review.'.($notification->read_at ? 'read' : 'unread')) }}</span></p>
                    <time>{{ Carbon\CarbonImmutable::parse($notification->created_at)->tz('Asia/Dhaka')->format('d-m-Y H:i') }}</time>
                    @unless ($notification->read_at)
                        <form method="post" action="{{ route('account.notifications.read', $notification->id) }}">
                            @csrf @method('PUT')
                            <button class="portal-action" type="submit" data-i18n="review.mark_read">{{ __('review.mark_read') }}</button>
                        </form>
                    @endunless
                </article>
            @empty
                <p data-i18n="review.no_notifications">{{ __('review.no_notifications') }}</p>
            @endforelse
            {{ $notifications->links('portal.pagination') }}
        </section>
        @if ($counts->get('draft', 0) || $counts->get('correction_requested', 0))
            <section class="panel portal-stack">
                <h2 class="panel-heading">{{ app()->isLocale('en') ? 'Your next steps' : 'আপনার করণীয়' }}</h2>
                @foreach (['draft', 'correction_requested'] as $actionStatus)
                    @if ($counts->get($actionStatus, 0))
                        <p>{{ __('workflow.'.$actionStatus) }} — {{ $counts->get($actionStatus) }}</p>
                    @endif
                @endforeach
                <a class="portal-action" href="{{ route('account.ebt.index') }}">{{ __('ebt.my_applications') }} →</a>
            </section>
        @endif
        <section class="panel portal-stack student-hero">
            <h1 class="panel-heading" data-i18n="academic.student">{{ __('academic.student') }}</h1>
            <div class="student-identity">
                @if ($student->profile_photo_path)
                    <img class="profile-photo" src="{{ route('account.photo') }}" alt="" width="64" height="64">
                @endif
                <div>
                    <h2><x-localized-copy :bn="__('academic.welcome', ['name' => $student->name], 'bn')" :en="__('academic.welcome', ['name' => $student->name], 'en')" /></h2>
                    <p class="metadata">
                        @if ($student->username)<bdi>{{ '@'.$student->username }}</bdi>@endif
                        @if ($branch)<x-localized-copy :bn="$branch->name_bn" :en="$branch->name_en" />@endif
                    </p>
                </div>
            </div>
            <nav class="student-shortcuts" aria-label="{{ __('academic.student') }}" data-i18n-aria-label="academic.student">
                <a class="portal-action" href="{{ route('account.admission-selection') }}" data-i18n="academic.new_application">{{ __('academic.new_application') }}</a>
                <a class="service-card" href="{{ route('applications.track') }}" data-i18n="workflow.title">{{ __('workflow.title') }}</a>
                <a class="service-card" href="{{ route('attendance.scan') }}" data-i18n="academic.scan">{{ __('academic.scan') }}</a>
                <a class="service-card" href="{{ route('account.profile') }}" data-i18n="academic.edit_profile">{{ __('academic.edit_profile') }}</a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="service-card portal-logout" type="submit" data-i18n="accounts.logout">{{ __('accounts.logout') }}</button>
                </form>
            </nav>
        </section>
        <div class="student-metrics">
            <a class="service-card" href="#my-applications"><span data-i18n="ebt.my_applications">{{ __('ebt.my_applications') }}</span><strong><x-localized-copy :bn="App\Support\LocalizedValues::digits($applications->total(), App\Support\SiteLanguage::Bangla)" :en="$applications->total()" /></strong></a>
            <a class="service-card" href="#my-attendance"><span data-i18n="academic.attendance_rate">{{ __('academic.attendance_rate') }}</span><strong>
                @if ($attendanceRate !== null)
                    <x-localized-copy :bn="App\Support\LocalizedValues::digits($attendanceRate, App\Support\SiteLanguage::Bangla).'%'" :en="$attendanceRate.'%'" />
                @else
                    <span aria-hidden="true">—</span><span class="visually-hidden" data-i18n="academic.no_marks">{{ __('academic.no_marks') }}</span>
                @endif
            </strong></a>
            <a class="service-card" href="#my-certificates"><span data-i18n="academic.certificates">{{ __('academic.certificates') }}</span><strong><x-localized-copy :bn="App\Support\LocalizedValues::digits($certificates->total(), App\Support\SiteLanguage::Bangla)" :en="$certificates->total()" /></strong></a>
        </div>
        <section class="panel portal-stack">
            <div class="student-section-title">
                <h2 data-i18n="accounts.profile">{{ __('accounts.profile') }}</h2>
                <a class="text-link" href="{{ route('account.profile') }}" data-i18n="academic.edit_profile">{{ __('academic.edit_profile') }}</a>
            </div>
            <dl class="summary-grid">
                <div><dt data-i18n="accounts.email">{{ __('accounts.email') }}</dt><dd><bdi>{{ $student->email }}</bdi></dd></div>
                @if ($student->mobile)
                    <div><dt data-i18n="accounts.mobile">{{ __('accounts.mobile') }}</dt><dd><bdi>{{ $student->mobile }}</bdi></dd></div>
                @endif
            </dl>
        </section>
        <section class="panel portal-stack" id="my-applications">
            <div class="student-section-title">
                <h2 data-i18n="ebt.my_applications">{{ __('ebt.my_applications') }}</h2>
                <a class="portal-action" href="{{ route('account.admission-selection') }}" data-i18n="academic.new_application">{{ __('academic.new_application') }}</a>
            </div>
            <dl class="summary-grid">
                <div><dt data-i18n="academic.total">{{ __('academic.total') }}</dt><dd>{{ $counts->sum() }}</dd></div>
                @foreach (['draft', 'pending', 'verified', 'approved', 'waitlist', 'correction_requested', 'cancelled'] as $status)
                    @php
                        $amount = $counts->get($status, 0) + ($status === 'pending' ? $counts->get('submitted', 0) : ($status === 'verified' ? $counts->get('under_review', 0) : 0));
                    @endphp
                    <div><dt data-i18n="workflow.{{ $status }}">{{ __('workflow.'.$status) }}</dt><dd>{{ $amount }}</dd></div>
                @endforeach
            </dl>
            @forelse ($applications as $application)
                @php
                    $snapshot = $application->admission_snapshot ?? [];
                    $status = App\Support\AdmissionWorkflow::status($application->status);
                @endphp
                <article class="item-card portal-stack">
                    <h3><x-localized-copy :bn="$snapshot['course_bn'] ?? __('ebt.title', [], 'bn')" :en="$snapshot['course_en'] ?? __('ebt.title', [], 'en')" /></h3>
                    <p><x-localized-copy :bn="$snapshot['branch_bn'] ?? ''" :en="$snapshot['branch_en'] ?? ''" /> @if ($snapshot['batch_bn'] ?? null) · <x-localized-copy :bn="$snapshot['batch_bn']" :en="$snapshot['batch_en']" /> @endif</p>
                    <p><span class="student-status" data-i18n="workflow.{{ $status }}">{{ __('workflow.'.$status) }}</span> @if ($application->submitted_at)<bdi>{{ $application->tracking_number }}</bdi>@endif</p>
                    @if (in_array($status, App\Support\AdmissionWorkflow::Statuses, true))
                        <p data-i18n="workflow.next_{{ $status }}">{{ __('workflow.next_'.$status) }}</p>
                    @endif
                    <div class="form-actions">
                        @if ($application->submitted_at)
                            <a class="portal-action" href="{{ route('account.ebt.preview', $application->id) }}" data-i18n="portal.read_more">{{ __('portal.read_more') }}</a>
                            @if ($status === 'correction_requested')
                                <a class="text-link" href="{{ route('account.ebt.edit', $application->id) }}" data-i18n="academic.correct_application">{{ __('academic.correct_application') }}</a>
                            @endif
                        @else
                            <a class="portal-action" href="{{ route('account.ebt.edit', $application->id) }}" data-i18n="ebt.continue_draft">{{ __('ebt.continue_draft') }}</a>
                        @endif
                        @if ($receipts->has($application->id))
                            <a class="text-link" href="{{ route('account.ebt.payments.receipt', $application->id) }}" data-i18n="payments.receipt">{{ __('payments.receipt') }}</a>
                        @elseif ($application->submitted_at && $application->fee_minor > 0)
                            <a class="text-link" href="{{ route('account.ebt.preview', $application->id) }}#application-payment" data-i18n="payments.fee_title">{{ __('payments.fee_title') }}</a>
                        @endif
                    </div>
                </article>
            @empty
                <p data-i18n="ebt.none">{{ __('ebt.none') }}</p>
            @endforelse
            {{ $applications->links('portal.pagination') }}
        </section>
        <section class="panel portal-stack" id="my-attendance">
            <h2 class="panel-heading" data-i18n="academic.courses">{{ __('academic.courses') }}</h2>
            @if ($attendanceRate !== null)
                <dl class="summary-grid">
                    @foreach (App\Support\AcademicAttendance::Statuses as $status)
                        <div><dt data-i18n="academic.{{ $status }}">{{ __('academic.'.$status) }}</dt><dd>{{ $attendanceCounts->get($status, 0) }}</dd></div>
                    @endforeach
                </dl>
            @endif
            <div class="catalog-grid">
                @forelse ($totals as $courseMarks)
                    <article class="item-card">
                        <h3><x-localized-copy :bn="$courseMarks->first()->title_bn" :en="$courseMarks->first()->title_en" /></h3>
                        <dl class="item-details">
                            @foreach (App\Support\AcademicAttendance::Statuses as $status)
                                <dt data-i18n="academic.{{ $status }}">{{ __('academic.'.$status) }}</dt><dd>{{ $courseMarks->firstWhere('status', $status)?->total ?? 0 }}</dd>
                            @endforeach
                        </dl>
                    </article>
                @empty
                    <p data-i18n="academic.no_marks">{{ __('academic.no_marks') }}</p>
                @endforelse
            </div>
            @if ($marks->isNotEmpty())
                <h3 data-i18n="academic.current">{{ __('academic.current') }}</h3>
                <ul class="ebt-instruction-list">
                    @foreach ($marks as $mark)
                        <li>{{ $mark->session_date }} · {{ $mark->slot }} · <x-localized-copy :bn="$mark->title_bn" :en="$mark->title_en" /> · <span data-i18n="academic.{{ $mark->status }}">{{ __('academic.'.$mark->status) }}</span></li>
                    @endforeach
                </ul>
                {{ $marks->links('portal.pagination') }}
            @endif
        </section>
        <section class="panel portal-stack" id="my-certificates">
            <h2 class="panel-heading" data-i18n="academic.certificates">{{ __('academic.certificates') }}</h2>
            @forelse ($certificates as $certificate)
                @php
                    $certificateDetails = json_decode($certificate->certificate_snapshot ?? '{}', true);
                    $issuedAt = $certificate->issued_at ? Carbon\CarbonImmutable::parse($certificate->issued_at) : null;
                @endphp
                <article class="item-card portal-stack">
                    @if (filled($certificateDetails['course_bn'] ?? null) || filled($certificateDetails['course_en'] ?? null))
                        <h3><x-localized-copy :bn="$certificateDetails['course_bn'] ?? $certificateDetails['course_en']" :en="$certificateDetails['course_en'] ?? $certificateDetails['course_bn']" /></h3>
                    @endif
                    <p class="metadata">
                        <bdi>{{ $certificate->certificate_number }}</bdi>
                        @if ($issuedAt)
                            · <time datetime="{{ $issuedAt->toDateString() }}"><x-localized-copy :bn="App\Support\LocalizedValues::date($issuedAt, App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::date($issuedAt, App\Support\SiteLanguage::English)" /></time>
                        @endif
                    </p>
                    <div class="form-actions">
                        <a class="portal-action" href="{{ route('certificate.pdf', $certificate->certificate_number) }}" data-i18n="certificates.pdf">{{ __('certificates.pdf') }}</a>
                        <a class="text-link" href="{{ route('certificate.show', $certificate->certificate_number) }}" data-i18n="academic.certificate_print">{{ __('academic.certificate_print') }}</a>
                        @if ($certificate->verification_code)
                            <a class="text-link" href="{{ route('verify.code', $certificate->verification_code) }}" data-i18n="certificates.verify">{{ __('certificates.verify') }}</a>
                        @endif
                    </div>
                </article>
            @empty
                <p data-i18n="academic.none_certificates">{{ __('academic.none_certificates') }}</p>
            @endforelse
            {{ $certificates->links('portal.pagination') }}
        </section>
    </div>
@endsection
