@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="workflow.applications">{{ __('workflow.applications') }}</h1>
        <nav class="form-actions">
            <a class="portal-action" href="{{ route('office.applications.index', ['status' => 'pending']) }}">{{ __('review.pending') }}</a>
            <a class="portal-action" href="{{ route('office.applications.index', ['assigned' => 'mine']) }}">{{ __('review.mine') }}</a>
            <a class="portal-action" href="{{ route('office.applications.index', ['assigned' => 'unassigned']) }}">{{ __('review.unassigned') }}</a>
        </nav>
        <details>
            <summary data-i18n="review.workload">{{ __('review.workload') }}</summary>
            <ul>
                @foreach ($reviewers as $reviewer)
                    <li>{{ $reviewer->name }} — {{ $workload->get($reviewer->id, 0) }}</li>
                @endforeach
            </ul>
        </details>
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
                <p><x-localized-copy :bn="__('review.submitted_days', ['days' => (int) Carbon\CarbonImmutable::parse($application->submitted_at)->diffInDays(now(), absolute: true)], 'bn')" :en="__('review.submitted_days', ['days' => (int) Carbon\CarbonImmutable::parse($application->submitted_at)->diffInDays(now(), absolute: true)], 'en')" /></p>
                <form method="post" action="{{ route('office.applications.assign', $application->id) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="previous_reviewer" value="{{ $application->assigned_reviewer_id }}">
                    <label><span data-i18n="review.reviewer">{{ __('review.reviewer') }}</span>
                        <select name="reviewer">
                            <option value="" data-i18n="review.unassigned">{{ __('review.unassigned') }}</option>
                            @foreach ($reviewers as $reviewer)
                                <option value="{{ $reviewer->id }}" @selected($application->assigned_reviewer_id === $reviewer->id)>{{ $reviewer->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="portal-action" type="submit" data-i18n="review.save_assignment">{{ __('review.save_assignment') }}</button>
                </form>
            </article>
        @empty
            <p data-i18n="workflow.none">{{ __('workflow.none') }}</p>
        @endforelse
        {{ $applications->links('portal.pagination') }}
    </section>
@endsection
