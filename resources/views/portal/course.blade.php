@extends('layouts.portal', ['titleBn' => $course->title_bn, 'titleEn' => $course->title_en])

@section('content')
    <article class="panel portal-stack entry-content">
        <a class="text-link" href="{{ route('courses.index') }}" data-i18n="portal.courses">{{ __('portal.courses') }}</a>
        <h1 class="panel-heading"><x-localized-copy :bn="$course->title_bn" :en="$course->title_en" /></h1>
        @include('accounts.messages')
        @if ($photo)
            <x-portal-asset :asset="$photo" />
        @endif
        <p class="entry-text"><x-localized-copy :bn="$course->summary_bn" :en="$course->summary_en" /></p>
        <dl class="item-details">
            @if ($course->level)
                <dt data-i18n="catalogue.level">{{ __('catalogue.level') }}</dt>
                <dd>{{ $course->level }}</dd>
            @endif
            @if ($course->duration_bn || $course->duration_en)
                <dt data-i18n="portal.duration">{{ __('portal.duration') }}</dt>
                <dd><x-localized-copy :bn="$course->duration_bn" :en="$course->duration_en" /></dd>
            @endif
            @if ($course->eligibility_bn || $course->eligibility_en)
                <dt data-i18n="portal.eligibility">{{ __('portal.eligibility') }}</dt>
                <dd class="entry-text"><x-localized-copy :bn="$course->eligibility_bn" :en="$course->eligibility_en" /></dd>
            @endif
        </dl>
        <div class="catalog-grid">
            @forelse ($offerings as $offering)
                @php
                    $deadline = Carbon\CarbonImmutable::parse($offering->closes_at, 'UTC');
                    $stipends = json_decode($offering->stipend_rules ?? '{}', true) ?? [];
                    $rules = $formRules->get($offering->published_form_id, []);
                    $available = max(0, $offering->capacity - $offering->reserved_seats);
                    $options = $batches->get($offering->id, collect());
                    $hasSeats = $available > 0 && ($options->isEmpty() || $options->contains(fn ($batch) => $batch->occupied < $batch->capacity));
                    $opens = Carbon\CarbonImmutable::parse($offering->opens_at, 'UTC');
                    $upcoming = $opens->isFuture();
                @endphp
                <section class="item-card course-offering">
                    <h2><x-localized-copy :bn="$offering->name_bn" :en="$offering->name_en" /></h2>
                    <p class="metadata"><x-localized-copy :bn="$offering->session_bn" :en="$offering->session_en" /></p>
                    <p class="metadata" data-i18n="catalogue.{{ $upcoming ? 'upcoming' : 'open' }}">{{ __('catalogue.'.($upcoming ? 'upcoming' : 'open')) }}</p>
                    <dl class="item-details">
                        <dt data-i18n="catalogue.opens_at">{{ __('catalogue.opens_at') }}</dt>
                        <dd><x-localized-copy :bn="App\Support\LocalizedValues::dateTime($opens, App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::dateTime($opens, App\Support\SiteLanguage::English)" /></dd>
                        <dt data-i18n="portal.fee">{{ __('portal.fee') }}</dt>
                        <dd><x-localized-copy :bn="App\Support\LocalizedValues::taka($offering->fee_minor, App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::taka($offering->fee_minor, App\Support\SiteLanguage::English)" /></dd>
                        <dt data-i18n="portal.deadline">{{ __('portal.deadline') }}</dt>
                        <dd><x-localized-copy :bn="App\Support\LocalizedValues::dateTime($deadline, App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::dateTime($deadline, App\Support\SiteLanguage::English)" /></dd>
                        @foreach (['capacity' => $offering->capacity, 'available' => $available] as $key => $count)
                            <dt data-i18n="catalogue.{{ $key }}">{{ __('catalogue.'.$key) }}</dt>
                            <dd><x-localized-copy :bn="App\Support\LocalizedValues::digits($count, App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::digits($count, App\Support\SiteLanguage::English)" /></dd>
                        @endforeach
                        @foreach (['male', 'female', 'third_gender'] as $group)
                            @if (isset($stipends[$group]))
                                <dt data-i18n="catalogue.stipend_{{ $group }}">{{ __('catalogue.stipend_'.$group) }}</dt>
                                <dd><x-localized-copy :bn="App\Support\LocalizedValues::taka($stipends[$group], App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::taka($stipends[$group], App\Support\SiteLanguage::English)" /></dd>
                            @endif
                        @endforeach
                        @if (filled($rules['eligibility_bn'] ?? null) || filled($rules['eligibility_en'] ?? null))
                            <dt data-i18n="portal.eligibility">{{ __('portal.eligibility') }}</dt>
                            <dd class="entry-text"><x-localized-copy :bn="$rules['eligibility_bn'] ?? ''" :en="$rules['eligibility_en'] ?? ''" /></dd>
                        @endif
                        @foreach (['min_age', 'max_age'] as $key)
                            @if (isset($rules[$key]))
                                <dt data-i18n="catalogue.{{ $key }}">{{ __('catalogue.'.$key) }}</dt>
                                <dd><x-localized-copy :bn="App\Support\LocalizedValues::digits($rules[$key], App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::digits($rules[$key], App\Support\SiteLanguage::English)" /></dd>
                            @endif
                        @endforeach
                        @if ($offering->age_reference_date && (isset($rules['min_age']) || isset($rules['max_age'])))
                            @php
                                $referenceDate = Carbon\CarbonImmutable::parse($offering->age_reference_date, 'Asia/Dhaka');
                            @endphp
                            <dt data-i18n="catalogue.age_reference_date">{{ __('catalogue.age_reference_date') }}</dt>
                            <dd><x-localized-copy :bn="App\Support\LocalizedValues::date($referenceDate, App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::date($referenceDate, App\Support\SiteLanguage::English)" /></dd>
                        @endif
                    </dl>
                    @if ($options->isNotEmpty())
                        <ul class="notice-list course-batches">
                            @foreach ($options as $batch)
                                <li>
                                    <strong><x-localized-copy :bn="$batch->title_bn" :en="$batch->title_en" /></strong>
                                    @if ($batch->schedule_bn || $batch->schedule_en)
                                        <div class="metadata"><x-localized-copy :bn="$batch->schedule_bn" :en="$batch->schedule_en" /></div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($upcoming)
                        <p class="metadata" data-i18n="catalogue.admission_not_started">{{ __('catalogue.admission_not_started') }}</p>
                    @elseif ($offering->published_form_id && $hasSeats)
                        @if (auth('web')->guest())
                            <a class="text-link" href="{{ route('login') }}" data-i18n="catalogue.sign_in_select">{{ __('catalogue.sign_in_select') }}</a>
                        @elseif (auth('web')->user()->primary_branch_id === $offering->branch_id)
                            @include('portal.offering-selection', ['offering' => $offering, 'options' => $options])
                        @endif
                    @elseif (! $hasSeats)
                        <p class="metadata" data-i18n="catalogue.offering_unavailable">{{ __('catalogue.offering_unavailable') }}</p>
                    @endif
                </section>
            @empty
                <p data-i18n="catalogue.no_current_offerings">{{ __('catalogue.no_current_offerings') }}</p>
            @endforelse
        </div>
    </article>
@endsection
