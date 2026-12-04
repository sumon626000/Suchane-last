@props(['asset', 'zoom' => false])
@if ($asset->isImage())
    <figure class="entry-figure">
        @if ($zoom)
            <button class="asset-zoom" type="button" data-asset-zoom aria-haspopup="dialog">
        @endif
        <img src="{{ route('portal.media', $asset) }}" alt="{{ app()->isLocale('en') ? $asset->alt_en : $asset->alt_bn }}"
            data-alt-bn="{{ $asset->alt_bn }}" data-alt-en="{{ $asset->alt_en }}" loading="lazy" decoding="async">
        @if ($zoom)
            </button>
        @endif
        @if ($asset->caption_bn || $asset->caption_en)
            <figcaption><x-localized-copy :bn="$asset->caption_bn" :en="$asset->caption_en" /></figcaption>
        @endif
    </figure>
@else
    <div>
        @if ($asset->caption_bn || $asset->caption_en)
            <p><x-localized-copy :bn="$asset->caption_bn" :en="$asset->caption_en" /></p>
        @endif
        <a class="portal-action" href="{{ route('portal.media', $asset) }}" data-i18n="portal.download_file">{{ __('portal.download_file') }}</a>
    </div>
@endif
