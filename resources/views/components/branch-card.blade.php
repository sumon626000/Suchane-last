@props(['branch', 'asset' => null, 'heading' => 'h2'])

@php
    $address = $branch->address_en ?: $branch->address_bn;
    $map = $branch->map_url;
    if (! $map || ! filter_var($map, FILTER_VALIDATE_URL) || ! in_array(parse_url($map, PHP_URL_SCHEME), ['http', 'https'], true)) {
        $map = $address ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address) : null;
    }
    $phone = preg_replace('/[^\d+]/', '', $branch->phone ?? '');
@endphp
<article class="item-card branch-card" data-branch-card="{{ $branch->code }}">
    @if ($asset)
        <x-portal-asset :asset="$asset" />
    @endif
    <{{ $heading }}><x-localized-copy :bn="$branch->name_bn" :en="$branch->name_en" /></{{ $heading }}>
    @if ($address)
        <p class="entry-text"><x-localized-copy :bn="$branch->address_bn ?: $branch->address_en" :en="$branch->address_en ?: $branch->address_bn" /></p>
    @elseif ($branch->upazila_bn ?? null)
        <p class="metadata"><x-localized-copy :bn="$branch->upazila_bn.', '.$branch->district_bn" :en="$branch->upazila_en.', '.$branch->district_en" /></p>
    @endif
    @if ($map)
        <div><a class="text-link" href="{{ $map }}" target="_blank" rel="noopener noreferrer" data-i18n="portal.open_map">{{ __('portal.open_map') }}</a></div>
    @endif
    @if ($phone !== '')
        <div><a href="tel:{{ $phone }}">{{ $branch->phone }}</a></div>
    @endif
    @if ($branch->email)
        <div><a href="mailto:{{ $branch->email }}">{{ $branch->email }}</a></div>
    @endif
</article>
