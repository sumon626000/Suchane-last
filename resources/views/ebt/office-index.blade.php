@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="workflow.applications">{{ __('workflow.applications') }}</h1>
        <form class="form-grid" method="get" action="{{ route('office.applications.index') }}">
            <label>
                <span data-i18n="workflow.reference">{{ __('workflow.reference') }}</span>
                <input name="reference" value="{{ request('reference') }}" maxlength="48">
            </label>
            <label>
                <span data-i18n="workflow.student_search">{{ __('workflow.student_search') }}</span>
                <input name="student" value="{{ request('student') }}" maxlength="120">
            </label>
            <label>
                <span data-i18n="workflow.branch">{{ __('workflow.branch') }}</span>
                <select name="branch">
                    <option value="" data-i18n="workflow.show_all">{{ __('workflow.show_all') }}</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(request('branch') == $branch->id) data-copy-bn="{{ $branch->name_bn }}" data-copy-en="{{ $branch->name_en }}">{{ app()->isLocale('bn') ? $branch->name_bn : $branch->name_en }}</option>
                    @endforeach
                </select>
            </label>
            @foreach (['course' => $courses, 'session' => $sessions] as $filter => $options)
                <label>
                    <span data-i18n="workflow.{{ $filter }}">{{ __('workflow.'.$filter) }}</span>
                    <select name="{{ $filter }}">
                        <option value="" data-i18n="workflow.show_all">{{ __('workflow.show_all') }}</option>
                        @foreach ($options as $option)
                            <option value="{{ $option->id }}" @selected(request($filter) == $option->id) data-copy-bn="{{ $option->title_bn }}" data-copy-en="{{ $option->title_en }}">{{ app()->isLocale('bn') ? $option->title_bn : $option->title_en }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <label>
                <span data-i18n="workflow.status">{{ __('workflow.status') }}</span>
                <select name="status">
                    <option value="" data-i18n="workflow.show_all">{{ __('workflow.show_all') }}</option>
                    @foreach (App\Support\AdmissionWorkflow::Statuses as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status) data-i18n="workflow.{{ $status }}">{{ __('workflow.'.$status) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="form-actions full-width">
                <button class="portal-action" type="submit" data-i18n="workflow.filter">{{ __('workflow.filter') }}</button>
                <a class="text-link" href="{{ route('office.applications.export', request()->only(['reference', 'student', 'branch', 'course', 'session', 'status'])) }}" data-i18n="workflow.export">{{ __('workflow.export') }}</a>
            </div>
        </form>
        @forelse ($applications as $application)
            @php
                $status = App\Support\AdmissionWorkflow::status($application->status);
            @endphp
            <article class="item-card">
                <h2><a href="{{ route('office.applications.show', $application->id) }}">{{ $application->tracking_number }}</a></h2>
                <p>{{ $application->student_name }} · <x-localized-copy :bn="$application->course_bn" :en="$application->course_en" /> · <x-localized-copy :bn="$application->branch_bn" :en="$application->branch_en" /></p>
                <p data-i18n="workflow.{{ $status }}">{{ __('workflow.'.$status) }}</p>
            </article>
        @empty
            <p data-i18n="workflow.none">{{ __('workflow.none') }}</p>
        @endforelse
        {{ $applications->links('portal.pagination') }}
    </section>
@endsection
