@extends('layouts.portal')

@section('content')
    <nav class="portal-shortcuts" aria-label="{{ __('portal.services') }}" data-i18n-aria-label="portal.services">
        <a class="portal-action" href="{{ route('apply.legacy') }}">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7Zm0 0v4h4M8 11h6m-6 4h6" /></svg>
            <span data-i18n="pwa.apply">{{ __('pwa.apply') }}</span>
        </a>
        <a class="portal-action" href="{{ route('applications.track') }}">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="5.5" /><path d="m15 15 5 5" /></svg>
            <span data-i18n="workflow.title">{{ __('workflow.title') }}</span>
        </a>
        <a class="portal-action" href="{{ route('verify') }}">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="m12 3 7 3v5c0 4.4-3 7.8-7 10-4-2.2-7-5.6-7-10V6Zm-3 9 2 2 4-4" /></svg>
            <span data-i18n="certificates.verify">{{ __('certificates.verify') }}</span>
        </a>
        <a class="portal-action" href="{{ route('register') }}">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3" /><path d="M3 20v-2a6 6 0 0 1 12 0v2m4-11v6m-3-3h6" /></svg>
            <span data-i18n="portal.student_registration">{{ __('portal.student_registration') }}</span>
        </a>
        <details class="registration-shortcut">
            <summary class="portal-action">
                <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="m2 9 10-5 10 5-10 5Zm4 2v5c2 2.5 10 2.5 12 0v-5m4-2v6" /></svg>
                <span data-i18n="portal.stp_registration">{{ __('portal.stp_registration') }}</span>
            </summary>
            <p data-i18n="portal.registration_coming_soon">{{ __('portal.registration_coming_soon') }}</p>
        </details>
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
    <div class="homepage-grid">
        <div class="portal-stack">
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

            @if ($homeFeatures->isNotEmpty())
                <section class="home-feature-grid" aria-label="{{ __('portal.home-features') }}" data-i18n-aria-label="portal.home-features">
                    @foreach ($homeFeatures as $feature)
                        <article class="panel home-feature-card">
                            <h2>
                                @if ($icon = $feature->assets->first())
                                    <img src="{{ route('portal.media', $icon) }}" alt="" width="42" height="42" loading="lazy">
                                @elseif (in_array($feature->slug, ['right-to-information', 'laws-and-policies'], true))
                                    <span class="home-feature-icon information-feature-icon" aria-hidden="true">
                                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                            @if ($feature->slug === 'right-to-information')
                                                <circle cx="12" cy="12" r="9" /><path d="M12 11v6m0-10v.1M3 12H1m22 0h-2M12 1v2m0 18v2" />
                                            @else
                                                <path d="M12 3v17M5 21h14M3 7h18M6 7l-4 8h8L6 7Zm12 0-4 8h8l-4-8Z" />
                                            @endif
                                        </svg>
                                    </span>
                                @else
                                    <span class="home-feature-icon" aria-hidden="true">{{ ['▤', '✓', '✦', '☷', '↗', '◇'][$loop->index % 6] }}</span>
                                @endif
                                @if ($feature->destination_url)
                                    <a href="{{ $feature->destination_url }}"><x-localized-copy :bn="$feature->title_bn" :en="$feature->title_en" /></a>
                                @else
                                    <x-localized-copy :bn="$feature->title_bn" :en="$feature->title_en" />
                                @endif
                            </h2>
                            @if ($feature->body_bn)
                                <p><x-localized-copy :bn="$feature->body_bn" :en="$feature->body_en" /></p>
                            @endif
                            @if (! empty($feature->details['links']))
                                <ul>
                                    @foreach ($feature->details['links'] as $link)
                                        <li>
                                            @if (! empty($link['url']))
                                                <a href="{{ $link['url'] }}"><x-localized-copy :bn="$link['label_bn']" :en="$link['label_en']" /></a>
                                            @else
                                                <x-localized-copy :bn="$link['label_bn']" :en="$link['label_en']" />
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </article>
                    @endforeach
                </section>
            @endif

            <x-home-media :images="$galleryImages" :settings="$homeMediaSettings" />

            <section class="panel">
                <h2 class="panel-heading" data-i18n="landing.about">{{ __('landing.about') }}</h2>
                @if ($introduction)
                    <p class="entry-text"><x-localized-copy :bn="$introduction->body_bn" :en="$introduction->body_en" /></p>
                @else
                    <p data-i18n="landing.about_copy">{{ __('landing.about_copy') }}</p>
                @endif
                <a class="text-link" href="{{ route('portal.section', 'about') }}" data-i18n="portal.read_more">{{ __('portal.read_more') }}</a>
            </section>

            @if ($courses->isNotEmpty())
                <section class="panel">
                    <a class="homepage-courses-button" href="{{ route('courses.index') }}">
                        <span data-copy-bn="কোর্স দেখুন" data-copy-en="View courses">{{ app()->isLocale('en') ? 'View courses' : 'কোর্স দেখুন' }}</span>
                        <span aria-hidden="true">→</span>
                    </a>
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

            <a class="panel-heading homepage-branches-link" href="{{ route('branches.index') }}" data-i18n="portal.our_branches">{{ __('portal.our_branches') }}</a>

            @if ($homepageLogos->isNotEmpty())
                <section class="panel homepage-logos" aria-labelledby="homepage-logos-heading">
                    <h2 class="panel-heading" id="homepage-logos-heading" data-i18n="portal.homepage-logos">{{ __('portal.homepage-logos') }}</h2>
                    <ul class="homepage-logo-grid">
                        @foreach ($homepageLogos as $logo)
                            <li>
                                @if ($logo->destination_url)<a href="{{ $logo->destination_url }}">@endif
                                @if ($image = $logo->assets->first())
                                    <x-portal-asset :asset="$image" />
                                @else
                                    <x-localized-copy class="homepage-logo-wordmark" :bn="$logo->title_bn" :en="$logo->title_en" />
                                @endif
                                @if ($logo->destination_url)</a>@endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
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
            <x-emergency-contacts :contacts="$emergencyContacts" />
        </aside>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/home-gallery.js') }}?v={{ filemtime(public_path('js/home-gallery.js')) }}" type="module"></script>
@endpush
