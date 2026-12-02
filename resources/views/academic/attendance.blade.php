@extends('layouts.portal', ['titleBn' => __('academic.attendance', [], 'bn'), 'titleEn' => __('academic.attendance', [], 'en')])

@section('content')
    <section class="panel portal-stack">
        <a class="text-link" href="{{ route('attendance.trainer') }}" data-i18n="academic.trainer">{{ __('academic.trainer') }}</a>
        <h1 class="panel-heading"><x-localized-copy :bn="$group->title_bn" :en="$group->title_en" /></h1>
        <p><x-localized-copy :bn="$group->course_bn" :en="$group->course_en" /></p>
        @include('accounts.messages')
        <form class="form-grid" action="{{ route('attendance.index', $group->id) }}" method="get">
            <label><span data-i18n="academic.date">{{ __('academic.date') }}</span><input type="date" name="date" value="{{ $date }}" max="{{ today('Asia/Dhaka')->toDateString() }}" required></label>
            <label><span data-i18n="academic.slot">{{ __('academic.slot') }}</span><input type="number" name="slot" value="{{ $slot }}" min="1" max="20" required></label>
            <div><button class="portal-action" data-i18n="workflow.filter">{{ __('workflow.filter') }}</button></div>
        </form>
    </section>
    <section class="panel portal-stack">
        <h2 class="panel-heading" data-i18n="academic.qr">{{ __('academic.qr') }}</h2>
        @if ($date === today('Asia/Dhaka')->toDateString())
            @if ($code)
                <img width="240" height="240" src="{{ route('attendance.qr', ['batch' => $group->id, 'date' => $date, 'slot' => $slot]) }}" alt="{{ __('academic.qr') }}" data-i18n-alt="academic.qr">
                <a class="text-link academic-code" href="{{ route('attendance.capture', $code) }}"><bdi>{{ $code }}</bdi></a>
                <p><span data-i18n="academic.closes">{{ __('academic.closes') }}</span> {{ Carbon\CarbonImmutable::parse($session->check_in_closes_at, 'UTC')->tz('Asia/Dhaka')->format('H:i') }}</p>
                <form method="post" action="{{ route('attendance.close', $group->id) }}">
                    @csrf
                    <input type="hidden" name="slot" value="{{ $slot }}">
                    <button class="portal-action" data-i18n="academic.close">{{ __('academic.close') }}</button>
                </form>
            @endif
            <form method="post" class="form-grid" action="{{ route('attendance.open', $group->id) }}">
                @csrf
                <input type="hidden" name="slot" value="{{ $slot }}">
                <label><span data-i18n="academic.minutes">{{ __('academic.minutes') }}</span><input type="number" name="minutes" min="2" max="90" value="15" required></label>
                <label><span data-i18n="academic.late_after">{{ __('academic.late_after') }}</span><input type="number" name="late_after" min="0" max="89" value="8" required></label>
                <div><button class="portal-action" data-i18n="academic.{{ $code ? 'renew' : 'open' }}">{{ __('academic.'.($code ? 'renew' : 'open')) }}</button></div>
            </form>
        @else
            <p data-i18n="academic.today_only">{{ __('academic.today_only') }}</p>
        @endif
    </section>
    <section class="panel portal-stack">
        <h2 class="panel-heading" data-i18n="academic.manual">{{ __('academic.manual') }}</h2>
        @if ($roster->isNotEmpty())
            <form method="post" action="{{ route('attendance.store', $group->id) }}" class="form-grid">
                @csrf
                <input type="hidden" name="date" value="{{ $date }}">
                <input type="hidden" name="slot" value="{{ $slot }}">
                @foreach ($roster as $student)
                    <label>
                        <span>{{ $student->name }}</span>
                        <select name="marks[{{ $student->id }}]">
                            <option value="" data-i18n="academic.unmarked">{{ __('academic.unmarked') }}</option>
                            @foreach (App\Support\AcademicAttendance::Statuses as $status)
                                <option value="{{ $status }}" @selected($marks->get($student->id) === $status) data-i18n="academic.{{ $status }}">{{ __('academic.'.$status) }}</option>
                            @endforeach
                        </select>
                    </label>
                @endforeach
                <div class="full-width"><button class="portal-action" data-i18n="academic.save_marks">{{ __('academic.save_marks') }}</button></div>
            </form>
            {{ $roster->links('portal.pagination') }}
        @else
            <p data-i18n="academic.no_roster">{{ __('academic.no_roster') }}</p>
        @endif
        @if ($history?->isNotEmpty())
            <h3 data-i18n="academic.history">{{ __('academic.history') }}</h3>
            <ul class="ebt-instruction-list">
                @foreach ($history as $change)
                    <li>{{ $change->student }} · <span data-i18n="academic.{{ $change->previous_status }}">{{ __('academic.'.$change->previous_status) }}</span> → <span data-i18n="academic.{{ $change->resulting_status }}">{{ __('academic.'.$change->resulting_status) }}</span> · {{ $change->actor }} · {{ $change->created_at }}</li>
                @endforeach
            </ul>
            {{ $history->links('portal.pagination') }}
        @endif
    </section>
@endsection
