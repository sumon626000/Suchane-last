@extends('layouts.portal')

@section('content')
    <nav class="portal-shortcuts" aria-label="{{ __('portal.services') }}" data-i18n-aria-label="portal.services">
        <a class="portal-action" href="{{ route('apply.legacy') }}" data-i18n="pwa.apply">{{ __('pwa.apply') }}</a>
        <a class="portal-action" href="{{ route('applications.track') }}" data-i18n="workflow.title">{{ __('workflow.title') }}</a>
        <a class="portal-action" href="{{ route('verify') }}" data-i18n="certificates.verify">{{ __('certificates.verify') }}</a>
    </nav>
    <section class="homepage-overview" aria-label="{{ __('portal.admission_overview') }}" data-i18n-aria-label="portal.admission_overview">
        <dl class="portal-metric-grid">
            @foreach ($overview as $key => $value)
                <div class="home-stat" data-metric="{{ $key }}">
                    <dt>
                        <span class="home-stat-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                @switch($key)
                                    @case('courses')
                                        <path d="M12 6a5 5 0 0 0-4-2H3v15h5a5 5 0 0 1 4 2m0-15a5 5 0 0 1 4-2h5v15h-5a5 5 0 0 0-4 2m0-15v15" />
                                        @break
                                    @case('total_seats')
                                        <path d="M6 11V7a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v4M5 16v3m14-3v3" />
                                        <rect x="4" y="11" width="16" height="5" rx="1.5" />
                                        @break
                                    @case('branches')
                                        <path d="M19 10c0 4.5-7 10-7 10S5 14.5 5 10a7 7 0 1 1 14 0Z" />
                                        <circle cx="12" cy="10" r="2.2" />
                                        @break
                                    @case('max_stipend')
                                        <path d="M20 8V6a2 2 0 0 0-2-2H6a3 3 0 0 0 0 6h14a1 1 0 0 1 1 1v7a2 2 0 0 1-2 2H6a3 3 0 0 1-3-3V7m18 6h-5a2 2 0 0 0 0 4h5" />
                                        @break
                                @endswitch
                            </svg>
                        </span>
                        <span data-i18n="portal.{{ $key }}">{{ __('portal.'.$key) }}</span>
                    </dt>
                    <dd>
                        @if ($key === 'max_stipend')
                            <x-localized-copy :bn="App\Support\LocalizedValues::taka($value, App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::taka($value, App\Support\SiteLanguage::English)" />
                        @else
                            <x-localized-copy :bn="App\Support\LocalizedValues::digits($value, App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::digits($value, App\Support\SiteLanguage::English)" />
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    </section>
    @if ($branches->isNotEmpty())
        <section class="panel portal-stack homepage-branches" aria-labelledby="homepage-branches-heading">
            <h2 class="panel-heading" id="homepage-branches-heading" data-i18n="portal.our_branches">{{ __('portal.our_branches') }}</h2>
            <div class="catalog-grid branch-grid">
                @foreach ($branches as $branch)
                    <x-branch-card :branch="$branch" :asset="$branchPhotos->get($branch->code)?->assets->first()" heading="h3" />
                @endforeach
            </div>
            <a class="portal-action" href="{{ route('branches.index') }}" data-i18n="portal.all_branches">{{ __('portal.all_branches') }}</a>
        </section>
    @endif
    <div class="homepage-grid">
        <div class="portal-stack">
            @if ($banners->isNotEmpty())
                <section class="panel banner-strip" aria-label="{{ __('portal.banners') }}" data-i18n-aria-label="portal.banners" tabindex="0">
                    @foreach ($banners as $banner)
                        <x-portal-asset :asset="$banner" />
                    @endforeach
                </section>
            @endif

            <section class="panel">
                <h2 class="panel-heading" data-i18n="portal.notices">{{ __('portal.notices') }}</h2>
                <ul class="notice-list">
                    @forelse ($notices as $notice)
                        <li>
                            <a href="{{ route('portal.entry', [$notice->kind, $notice->slug]) }}"><x-localized-copy :bn="$notice->title_bn" :en="$notice->title_en" /></a>
                            <time datetime="{{ $notice->published_at->toDateString() }}">
                                <x-localized-copy :bn="App\Support\LocalizedValues::date($notice->published_at, App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::date($notice->published_at, App\Support\SiteLanguage::English)" />
                            </time>
                        </li>
                    @empty
                        <li data-i18n="portal.empty">{{ __('portal.empty') }}</li>
                    @endforelse
                </ul>
                <a class="portal-action" href="{{ route('portal.section', 'notices') }}" data-i18n="portal.all_notices">{{ __('portal.all_notices') }}</a>
            </section>

            <section class="panel">
                <h2 class="panel-heading" data-i18n="landing.about">{{ __('landing.about') }}</h2>
                @if ($introduction)
                    <p class="entry-text"><x-localized-copy :bn="$introduction->body_bn" :en="$introduction->body_en" /></p>
                @else
                    <p data-i18n="landing.about_copy">{{ __('landing.about_copy') }}</p>
                @endif
                <a class="text-link" href="{{ route('portal.section', 'about') }}" data-i18n="portal.read_more">{{ __('portal.read_more') }}</a>
            </section>

            <section class="panel">
                <h2 class="panel-heading" data-i18n="portal.services">{{ __('portal.services') }}</h2>
                <div class="service-grid">
                    @foreach (['courses' => route('courses.index'), 'branches' => route('branches.index'), 'downloads' => route('portal.section', 'downloads'), 'citizens-charter' => route('portal.section', 'citizens-charter'), 'certificate-issuance' => route('portal.section', 'certificate-issuance'), 'certificate-information' => route('portal.section', 'certificate-information')] as $key => $url)
                        <a class="service-card" href="{{ $url }}"><span data-i18n="portal.{{ $key }}">{{ __('portal.'.$key) }}</span><span aria-hidden="true">→</span></a>
                    @endforeach
                </div>
            </section>

            @if ($courses->isNotEmpty())
                <section class="panel">
                    <h2 class="panel-heading"><a href="{{ route('courses.index') }}" data-i18n="portal.courses">{{ __('portal.courses') }}</a></h2>
                    <ul class="notice-list">
                        @foreach ($courses as $course)
                            <li class="catalogue-preview">
                                @if ($asset = $coursePhotos->get($course->code)?->assets->first())
                                    <x-portal-asset :asset="$asset" />
                                @endif
                                <a href="{{ route('courses.show', $course->code) }}"><x-localized-copy :bn="$course->title_bn" :en="$course->title_en" /></a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="panel">
                <h2 class="panel-heading" data-i18n="portal.batches">{{ __('portal.batches') }}</h2>
                <ul class="notice-list">
                    @forelse ($batches as $batch)
                        <li>
                            <a href="{{ route('courses.show', $batch->course_code) }}"><x-localized-copy :bn="$batch->title_bn" :en="$batch->title_en" /></a>
                            <div class="metadata"><x-localized-copy :bn="$batch->schedule_bn" :en="$batch->schedule_en" /></div>
                        </li>
                    @empty
                        <li data-i18n="portal.no_batches">{{ __('portal.no_batches') }}</li>
                    @endforelse
                </ul>
            </section>

            @foreach (['gallery' => $gallery, 'certificate-showcase' => $showcase] as $kind => $entries)
                @if ($entries->isNotEmpty())
                    <section class="panel">
                        <h2 class="panel-heading"><a href="{{ route('portal.section', $kind) }}" data-i18n="portal.{{ $kind }}">{{ __('portal.'.$kind) }}</a></h2>
                        <div class="service-grid portal-showcase {{ $kind === 'gallery' ? 'gallery-grid' : 'certificate-grid' }}">
                            @foreach ($entries as $entry)
                                <article class="item-card">
                                    @if ($entry->assets->first())
                                        <x-portal-asset :asset="$entry->assets->first()" zoom />
                                    @endif
                                    <a href="{{ route('portal.entry', [$entry->kind, $entry->slug]) }}"><x-localized-copy :bn="$entry->title_bn" :en="$entry->title_en" /></a>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach
        </div>

        <aside class="portal-stack management-list" aria-labelledby="management-heading">
            <h2 class="visually-hidden" id="management-heading" data-i18n="portal.management">{{ __('portal.management') }}</h2>
            @forelse ($management as $person)
                <x-management-card :person="$person" />
            @empty
                <section class="panel">
                    <h3 class="panel-heading" data-i18n="portal.management">{{ __('portal.management') }}</h3>
                    <p data-i18n="portal.empty">{{ __('portal.empty') }}</p>
                </section>
            @endforelse
            @if ($management->isNotEmpty())
                <a class="portal-action" href="{{ route('portal.section', 'management') }}" data-i18n="portal.all_management">{{ __('portal.all_management') }}</a>
            @endif
        </aside>
    </div>
@endsection
