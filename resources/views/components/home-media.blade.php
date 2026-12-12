@props(['images', 'settings'])
@if (($settings['home_gallery_enabled'] ?? true) && $images->isNotEmpty())
    <section class="panel portal-stack home-gallery" data-home-gallery data-interval="{{ ($settings['home_gallery_interval'] ?? 5) * 1000 }}" data-autoplay="{{ ($settings['home_gallery_autoplay'] ?? true) ? '1' : '0' }}" aria-labelledby="home-gallery-heading">
        <h2 class="panel-heading" id="home-gallery-heading" data-i18n="portal.gallery">{{ __('portal.gallery') }}</h2>
        <div class="home-gallery-stage">
            @foreach ($images as $image)
                <div data-gallery-slide @if (! $loop->first) hidden @endif>
                    <x-portal-asset :asset="$image" :zoom="true" />
                </div>
            @endforeach
        </div>
        @if ($images->count() > 1)
            <div class="home-gallery-controls" data-gallery-controls hidden>
                <button type="button" class="gallery-control" data-gallery-prev aria-label="{{ __('portal.previous_photo') }}" data-i18n-aria-label="portal.previous_photo">←</button>
                <span data-gallery-count aria-live="off">1 / {{ $images->count() }}</span>
                <button type="button" class="gallery-control gallery-play" data-gallery-play aria-pressed="false"><span data-i18n="portal.gallery_play">{{ __('portal.gallery_play') }}</span></button>
                <button type="button" class="gallery-control" data-gallery-next aria-label="{{ __('portal.next_photo') }}" data-i18n-aria-label="portal.next_photo">→</button>
            </div>
            <div class="home-gallery-thumbnails" data-gallery-thumbnails hidden>
                @foreach ($images as $image)
                    <button type="button" data-gallery-thumb="{{ $loop->index }}" aria-current="{{ $loop->first ? 'true' : 'false' }}">
                        <img src="{{ route('portal.media', $image) }}" alt="{{ app()->isLocale('en') ? $image->alt_en : $image->alt_bn }}" data-alt-bn="{{ $image->alt_bn }}" data-alt-en="{{ $image->alt_en }}" width="80" height="56" loading="lazy" decoding="async">
                    </button>
                @endforeach
            </div>
        @endif
        <a class="text-link" href="{{ route('portal.section', 'gallery') }}" data-i18n="portal.all_photos">{{ __('portal.all_photos') }}</a>
    </section>
@endif
@php($channels = collect(['facebook', 'youtube', 'instagram', 'whatsapp', 'linkedin', 'x'])->filter(fn ($channel) => filled($settings[$channel.'_url'] ?? null)))
@if (($settings['home_social_enabled'] ?? true) && $channels->isNotEmpty())
    <section class="panel portal-stack">
        <h2 class="panel-heading" data-i18n="portal.social_channels">{{ __('portal.social_channels') }}</h2>
        <nav class="home-social-icons" aria-label="{{ __('portal.social_channels') }}" data-i18n-aria-label="portal.social_channels">
            @foreach ($channels as $channel)
                <a class="home-social-icon" href="{{ $settings[$channel.'_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ ucfirst($channel) }}" title="{{ ucfirst($channel) }}">
                    <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        @switch($channel)
                            @case('facebook') <path d="M15 3h-3a4 4 0 0 0-4 4v4H5v4h3v6h4v-6h3l1-4h-4V7h3Z" /> @break
                            @case('youtube') <rect x="2" y="5" width="20" height="14" rx="4" /><path d="m10 9 5 3-5 3Z" /> @break
                            @case('instagram') <rect x="3" y="3" width="18" height="18" rx="5" /><circle cx="12" cy="12" r="4" /><path d="M17.5 6.5h.01" /> @break
                            @case('whatsapp') <path d="M4 17a9 9 0 1 1 3 3l-5 2 2-5Z" /><path d="m8 7 2 3-1 1 3 3 1-1 3 2c-1 4-9-1-9-6Z" /> @break
                            @case('linkedin') <path d="M4 9v12M4 4v.1M10 21V9h4v2c4-4 7-1 7 3v7M14 12v9" /> @break
                            @case('x') <path d="m3 3 18 18M21 3 3 21" /> @break
                        @endswitch
                    </svg>
                </a>
            @endforeach
        </nav>
    </section>
@endif
@if (($settings['home_video_enabled'] ?? true) && filled($settings['home_video_url'] ?? null))
    <section class="panel home-video">
        <a class="home-video-link" href="{{ $settings['home_video_url'] }}" target="_blank" rel="noopener noreferrer">
            <span class="home-video-icon" aria-hidden="true"><svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" focusable="false"><path d="m9 5 11 7-11 7Z" /></svg></span>
            <x-localized-copy :bn="($settings['home_video_label_bn'] ?? null) ?: __('portal.watch_video', [], 'bn')" :en="($settings['home_video_label_en'] ?? null) ?: __('portal.watch_video', [], 'en')" />
            <span aria-hidden="true">↗</span>
        </a>
    </section>
@endif
