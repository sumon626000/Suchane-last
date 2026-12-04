@extends('layouts.portal', ['titleBn' => __('portal.'.$section->value, [], 'bn'), 'titleEn' => __('portal.'.$section->value, [], 'en')])

@section('content')
    <div class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="portal.{{ $section->value }}">{{ __('portal.'.$section->value) }}</h1>
        @if ($section === App\Support\PortalSection::Services)
            <div class="service-grid">
                @foreach (['courses' => route('courses.index'), 'branches' => route('branches.index'), 'downloads' => route('portal.section', 'downloads'), 'citizens-charter' => route('portal.section', 'citizens-charter'), 'certificate-issuance' => route('portal.section', 'certificate-issuance'), 'certificate-information' => route('portal.section', 'certificate-information')] as $key => $url)
                    <a class="service-card" href="{{ $url }}"><span data-i18n="portal.{{ $key }}">{{ __('portal.'.$key) }}</span><span aria-hidden="true">→</span></a>
                @endforeach
            </div>
        @endif
        @if ($section === App\Support\PortalSection::Contact)
            <div class="contact-card">
                <p data-i18n="landing.support_copy">{{ __('landing.support_copy') }}</p>
                <a class="text-link" href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>
            </div>
            @include('communications.support-form')
            @if ($branches->isNotEmpty())
                <h2 class="panel-heading" data-i18n="portal.branches">{{ __('portal.branches') }}</h2>
                <div class="catalog-grid">
                    @foreach ($branches as $branch)
                        <x-branch-card :branch="$branch" :asset="$branchPhotos->get($branch->code)?->assets->first()" />
                    @endforeach
                </div>
            @endif
        @endif
        @if ($section === App\Support\PortalSection::CertificateVerification)
            <a class="portal-action" href="{{ route('verify') }}" data-i18n="certificates.verify">{{ __('certificates.verify') }}</a>
        @endif
        @if ($showcased->isNotEmpty())
            <div class="catalog-grid">
                @foreach ($showcased as $certificate)
                    @php
                        $snapshot = json_decode($certificate->certificate_snapshot, true);
                    @endphp
                    <article class="item-card">
                        <h2><x-localized-copy :bn="$snapshot['course_bn'] ?? ''" :en="$snapshot['course_en'] ?? ''" /></h2>
                        <a class="text-link" href="{{ route('verify.code', $certificate->verification_code) }}">{{ $certificate->certificate_number }}</a>
                    </article>
                @endforeach
            </div>
        @endif
        @if ($entries->isNotEmpty())
            <div @class([
                'portal-stack' => $section === App\Support\PortalSection::Notices,
                'catalog-grid' => $section !== App\Support\PortalSection::Notices,
                'portal-showcase gallery-grid' => $section === App\Support\PortalSection::Gallery,
                'portal-showcase certificate-grid' => $section === App\Support\PortalSection::Showcase,
            ])>
                @foreach ($entries as $entry)
                    @if ($section === App\Support\PortalSection::Management)
                        <x-management-card :person="$entry" />
                        @continue
                    @endif
                    @if ($section === App\Support\PortalSection::Faq)
                        <details class="item-card">
                            <summary><x-localized-copy :bn="$entry->title_bn" :en="$entry->title_en" /></summary>
                            <p class="entry-text"><x-localized-copy :bn="$entry->body_bn" :en="$entry->body_en" /></p>
                            @if ($entry->destination_url || $entry->assets->isNotEmpty())
                                <a class="text-link" href="{{ route('portal.entry', [$section, $entry->slug]) }}" data-i18n="portal.read_more">{{ __('portal.read_more') }}</a>
                            @endif
                        </details>
                        @continue
                    @endif
                    <article class="item-card">
                        @if (in_array($section, [App\Support\PortalSection::Gallery, App\Support\PortalSection::Showcase], true) && $entry->assets->first())
                            <x-portal-asset :asset="$entry->assets->first()" zoom />
                        @endif
                        <h2><a href="{{ route('portal.entry', [$section, $entry->slug]) }}"><x-localized-copy :bn="$entry->title_bn" :en="$entry->title_en" /></a></h2>
                        @if ($section === App\Support\PortalSection::Policies && filled($entry->body_bn))
                            <p><x-localized-copy :bn="Illuminate\Support\Str::limit($entry->body_bn, 180)" :en="Illuminate\Support\Str::limit($entry->body_en ?? '', 180)" /></p>
                        @endif
                        @if ($section === App\Support\PortalSection::Notices)
                            <time datetime="{{ $entry->published_at->toDateString() }}" class="metadata">
                                <x-localized-copy :bn="App\Support\LocalizedValues::date($entry->published_at, App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::date($entry->published_at, App\Support\SiteLanguage::English)" />
                            </time>
                        @endif
                        @if ($section === App\Support\PortalSection::Partners && $entry->destination_url)
                            <a class="text-link" href="{{ $entry->destination_url }}" data-i18n="portal.visit_link">{{ __('portal.visit_link') }}</a>
                        @endif
                    </article>
                @endforeach
            </div>
            {{ $entries->links('portal.pagination') }}
        @elseif (! in_array($section, [App\Support\PortalSection::Contact, App\Support\PortalSection::Services], true) && $showcased->isEmpty())
            <p data-i18n="portal.empty">{{ __('portal.empty') }}</p>
        @endif
        @if ($management->isNotEmpty())
            <section class="portal-stack" aria-labelledby="about-management">
                <h2 class="panel-heading" id="about-management" data-i18n="portal.management">{{ __('portal.management') }}</h2>
                <div class="catalog-grid">
                    @foreach ($management as $person)
                        <x-management-card :person="$person" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
