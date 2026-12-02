@props(['person'])
<article class="panel management-card" data-management-profile="{{ $person->slug }}">
    <h3 class="panel-heading"><x-localized-copy :bn="$person->details['role_bn'] ?? ''" :en="$person->details['role_en'] ?? ''" /></h3>
    @if ($portrait = $person->assets->first())
        <x-portal-asset :asset="$portrait" />
    @endif
    <p><a href="{{ route('portal.entry', [$person->kind, $person->slug]) }}"><x-localized-copy :bn="$person->title_bn" :en="$person->title_en" /></a></p>
    <div class="metadata"><x-localized-copy :bn="$person->details['organization_bn'] ?? ''" :en="$person->details['organization_en'] ?? ''" /></div>
</article>
