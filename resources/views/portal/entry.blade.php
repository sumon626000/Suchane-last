@extends('layouts.portal', ['titleBn' => $entry->title_bn, 'titleEn' => $entry->title_en])

@section('content')
    <article class="panel portal-stack entry-content">
        @if ($preview ?? false)
            <p class="form-message" data-i18n="portal.preview_notice">{{ __('portal.preview_notice') }}</p>
        @else
            <a class="text-link" href="{{ route('portal.section', $entry->kind) }}" data-i18n="portal.{{ $entry->kind->value }}">{{ __('portal.'.$entry->kind->value) }}</a>
        @endif
        <h1 class="panel-heading"><x-localized-copy :bn="$entry->title_bn" :en="$entry->title_en" /></h1>
        @if ($entry->kind === App\Support\PortalSection::Management)
            <div>
                <strong><x-localized-copy :bn="$entry->details['role_bn'] ?? ''" :en="$entry->details['role_en'] ?? ''" /></strong><br>
                <x-localized-copy :bn="$entry->details['organization_bn'] ?? ''" :en="$entry->details['organization_en'] ?? ''" />
            </div>
        @endif
        @if ($entry->kind === App\Support\PortalSection::Research && filled($entry->details['research_date'] ?? null))
            @php($researchDate = Carbon\CarbonImmutable::parse($entry->details['research_date'], 'Asia/Dhaka'))
            <time class="metadata" datetime="{{ $entry->details['research_date'] }}">
                <x-localized-copy :bn="App\Support\LocalizedValues::date($researchDate, App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::date($researchDate, App\Support\SiteLanguage::English)" />
            </time>
        @endif
        @if ($entry->body_bn || $entry->body_en)
            <p class="entry-text"><x-localized-copy :bn="$entry->body_bn" :en="$entry->body_en" /></p>
        @endif
        @if ($entry->kind === App\Support\PortalSection::Charter && filled($entry->details))
            <dl class="item-details">
                @foreach ($entry->kind->bilingualDetails() as $key)
                    @if (filled($entry->details[$key.'_bn'] ?? null))
                        <dt data-i18n="portal.{{ $key }}">{{ __('portal.'.$key) }}</dt>
                        <dd><x-localized-copy :bn="$entry->details[$key.'_bn']" :en="$entry->details[$key.'_en']" /></dd>
                    @endif
                @endforeach
            </dl>
        @endif
        @if ($entry->destination_url)
            <div><a class="portal-action" href="{{ $entry->destination_url }}" data-i18n="portal.visit_link">{{ __('portal.visit_link') }}</a></div>
        @endif
        @if ($entry->assets->isNotEmpty())
            <div class="asset-grid">
                @foreach ($entry->assets as $asset)
                    <x-portal-asset :asset="$asset" />
                @endforeach
            </div>
        @endif
        @if (app()->environment('local') && $entry->kind === App\Support\PortalSection::Downloads && str_starts_with($entry->slug, 'demo-'))
            <a class="portal-action" href="{{ route('portal.demo-download', $entry->slug) }}" data-i18n="portal.download_file">{{ __('portal.download_file') }}</a>
        @endif
    </article>
@endsection
