@extends('portal-admin.layout')

@section('content')
    @php
        $state = App\Support\AdmissionCatalogue::sessionState($admissionSession);
        $action = in_array($state, ['archived', 'draft'], true) ? 'publish' : 'archive';
    @endphp
    <section class="panel portal-stack">
        <a class="text-link" href="{{ route('catalogue.sessions.index') }}" data-i18n="catalogue.sessions">{{ __('catalogue.sessions') }}</a>
        <h1 class="admin-title"><x-localized-copy :bn="$admissionSession->title_bn" :en="$admissionSession->title_en" /></h1>
        <p><strong>{{ $admissionSession->code }}</strong> <span data-i18n="catalogue.{{ $state }}">{{ __('catalogue.'.$state) }}</span></p>
        <dl class="item-details">
            @foreach (['opens_at', 'closes_at'] as $field)
                @php
                    $date = Carbon\CarbonImmutable::parse($admissionSession->{$field}, 'UTC');
                @endphp
                <dt data-i18n="catalogue.{{ $field }}">{{ __('catalogue.'.$field) }}</dt>
                <dd><x-localized-copy :bn="App\Support\LocalizedValues::dateTime($date, App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::dateTime($date, App\Support\SiteLanguage::English)" /></dd>
            @endforeach
        </dl>
        @if ($global)
            <div class="form-actions">
                <a class="text-link" href="{{ route('catalogue.sessions.edit', $admissionSession->id) }}" data-i18n="catalogue.edit_session">{{ __('catalogue.edit_session') }}</a>
                <form method="post" action="{{ route('catalogue.sessions.publication', $admissionSession->id) }}">
                    @csrf
                    <button class="portal-action" type="submit" name="publication" value="{{ $action }}" data-i18n="portal.{{ $action }}">{{ __('portal.'.$action) }}</button>
                </form>
            </div>
        @endif
    </section>
    <section class="panel portal-stack">
        <h2 class="panel-heading" data-i18n="catalogue.publication_checklist">{{ __('catalogue.publication_checklist') }}</h2>
        <p data-i18n="catalogue.session_setup_hint">{{ __('catalogue.session_setup_hint') }}</p>
        @if (in_array($state, ['draft', 'archived'], true))
            <p data-i18n="catalogue.visibility_{{ $state }}">{{ __('catalogue.visibility_'.$state) }}</p>
        @endif
        @if ($publicationIssues !== [])
            <ul>
                @foreach ($publicationIssues as $issue)
                    <li data-i18n="catalogue.{{ $issue }}">{{ __('catalogue.'.$issue) }}</li>
                @endforeach
            </ul>
        @elseif (in_array($state, ['open', 'upcoming'], true))
            <p data-i18n="catalogue.visibility_ready">{{ __('catalogue.visibility_ready') }}</p>
        @endif
        <a class="text-link" href="#session-offerings" data-i18n="catalogue.complete_offerings">{{ __('catalogue.complete_offerings') }}</a>
        @if ($global)
            <a class="text-link" href="#session-forms" data-i18n="catalogue.complete_forms">{{ __('catalogue.complete_forms') }}</a>
        @endif
    </section>
    <section id="session-offerings" class="panel portal-stack">
        <h2 class="panel-heading" data-i18n="catalogue.offers">{{ __('catalogue.offers') }}</h2>
        @forelse ($offers as $offer)
            <article class="item-card">
                <h3>
                    <a href="{{ route('catalogue.offerings.show', [$admissionSession->id, $offer->id]) }}">
                        <x-localized-copy :bn="$offer->title_bn" :en="$offer->title_en" />
                    </a>
                </h3>
                <x-localized-copy :bn="$offer->name_bn" :en="$offer->name_en" />
                @php
                    $status = $offer->is_active ? 'active' : 'inactive';
                @endphp
                <span class="metadata" data-i18n="catalogue.{{ $status }}">{{ __('catalogue.'.$status) }}</span>
                @unless ($offer->branch_active)
                    <p class="metadata" data-i18n="catalogue.branch_inactive">{{ __('catalogue.branch_inactive') }}</p>
                @endunless
                @unless ($offer->course_active)
                    <p class="metadata" data-i18n="catalogue.course_inactive">{{ __('catalogue.course_inactive') }}</p>
                @endunless
                @if ($courses->contains('id', $offer->course_id))
                    <a class="text-link" href="{{ route('courses.show', $offer->course_code) }}" data-i18n="catalogue.view_course_page">{{ __('catalogue.view_course_page') }}</a>
                @endif
            </article>
        @empty
            <p data-i18n="portal.empty">{{ __('portal.empty') }}</p>
        @endforelse
        @if ($branches->isNotEmpty() && $courses->isNotEmpty())
            <details class="item-card" @if (old('branch_id')) open @endif>
                <summary data-i18n="catalogue.add_offer">{{ __('catalogue.add_offer') }}</summary>
                <form class="form-grid" method="post" action="{{ route('catalogue.offerings.store', $admissionSession->id) }}">
                    @csrf
                    <label>
                        <span data-i18n="portal.branch_name">{{ __('portal.branch_name') }}</span>
                        <select name="branch_id" required>
                            <option value="" data-i18n="catalogue.choose">{{ __('catalogue.choose') }}</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) $branch->id === (string) old('branch_id')) data-copy-bn="{{ $branch->name_bn }}" data-copy-en="{{ $branch->name_en }}">{{ app()->isLocale('en') ? $branch->name_en : $branch->name_bn }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        <span data-i18n="catalogue.courses">{{ __('catalogue.courses') }}</span>
                        <select name="course_id" required>
                            <option value="" data-i18n="catalogue.choose">{{ __('catalogue.choose') }}</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}" @selected((string) $course->id === (string) old('course_id')) data-copy-bn="{{ $course->title_bn }}" data-copy-en="{{ $course->title_en }}">{{ app()->isLocale('en') ? $course->title_en : $course->title_bn }}</option>
                            @endforeach
                        </select>
                    </label>
                    @include('catalogue-admin.money-fields', ['offer' => null])
                    <button class="portal-action" type="submit" data-i18n="portal.save">{{ __('portal.save') }}</button>
                </form>
            </details>
        @endif
    </section>
    @if ($global)
        @include('catalogue-admin.versions')
    @endif
@endsection
