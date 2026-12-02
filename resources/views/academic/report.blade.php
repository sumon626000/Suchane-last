@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="academic.report">{{ __('academic.report') }}</h1>
        <form class="form-grid" method="get" action="{{ route('office.attendance.report') }}">
            @foreach (['branch' => $branches, 'course' => $courses, 'batch' => $batches] as $filter => $options)
                <label>
                    <span data-i18n="{{ $filter === 'batch' ? 'academic.batch' : 'workflow.'.$filter }}">{{ __($filter === 'batch' ? 'academic.batch' : 'workflow.'.$filter) }}</span>
                    <select name="{{ $filter }}">
                        <option value="" data-i18n="workflow.show_all">{{ __('workflow.show_all') }}</option>
                        @foreach ($options as $option)
                            <option value="{{ $option->id }}" @selected(request($filter) == $option->id) data-copy-bn="{{ $option->name_bn }}" data-copy-en="{{ $option->name_en }}">{{ app()->isLocale('en') ? $option->name_en : $option->name_bn }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            @foreach (['from', 'to'] as $filter)
                <label><span data-i18n="academic.{{ $filter }}">{{ __('academic.'.$filter) }}</span><input type="date" name="{{ $filter }}" value="{{ request($filter) }}"></label>
            @endforeach
            <label>
                <span data-i18n="workflow.status">{{ __('workflow.status') }}</span>
                <select name="status">
                    <option value="" data-i18n="workflow.show_all">{{ __('workflow.show_all') }}</option>
                    @foreach (App\Support\AcademicAttendance::Statuses as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status) data-i18n="academic.{{ $status }}">{{ __('academic.'.$status) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="form-actions full-width">
                <button class="portal-action" data-i18n="workflow.filter">{{ __('workflow.filter') }}</button>
                <a class="text-link" href="{{ route('office.attendance.export', request()->only(['branch', 'course', 'batch', 'status', 'from', 'to'])) }}" data-i18n="workflow.export">{{ __('workflow.export') }}</a>
            </div>
        </form>
        <dl class="summary-grid">
            @foreach (App\Support\AcademicAttendance::Statuses as $status)
                <div><dt data-i18n="academic.{{ $status }}">{{ __('academic.'.$status) }}</dt><dd>{{ $totals->get($status, 0) }}</dd></div>
            @endforeach
        </dl>
        @forelse ($items as $item)
            <article class="item-card">
                <h2>{{ $item->student }}</h2>
                <p><x-localized-copy :bn="$item->course_bn" :en="$item->course_en" /> · <x-localized-copy :bn="$item->branch_bn" :en="$item->branch_en" /> · <x-localized-copy :bn="$item->batch_bn" :en="$item->batch_en" /></p>
                <p>{{ $item->session_date }} · {{ $item->slot }} · <span data-i18n="academic.{{ $item->status }}">{{ __('academic.'.$item->status) }}</span> · <span data-i18n="academic.{{ $item->source }}">{{ __('academic.'.$item->source) }}</span></p>
            </article>
        @empty
            <p data-i18n="academic.no_marks">{{ __('academic.no_marks') }}</p>
        @endforelse
        {{ $items->links('portal.pagination') }}
    </section>
@endsection
