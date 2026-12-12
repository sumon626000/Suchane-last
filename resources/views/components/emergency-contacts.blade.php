@props(['contacts' => []])
@if ($contacts)
<section class="panel portal-stack emergency-contacts" aria-labelledby="emergency-heading">
    <h2 class="panel-heading emergency-heading" id="emergency-heading">
        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m7 3 3 5-2 2a15 15 0 0 0 6 6l2-2 5 3-1 4C10 23 1 14 3 4Z" /></svg>
        <span data-i18n="portal.emergency_contacts">{{ __('portal.emergency_contacts') }}</span>
    </h2>
    <p class="metadata" data-i18n="portal.tap_to_call">{{ __('portal.tap_to_call') }}</p>
    <ul class="emergency-contact-list">
        @foreach ($contacts as [$number, $nameBn, $nameEn])
            @php($numberBn = strtr($number, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']))
            <li>
                <a class="emergency-contact" href="tel:{{ $number }}">
                    <x-localized-copy class="emergency-contact-name" :bn="$nameBn" :en="$nameEn" />
                    <span class="emergency-contact-number"><x-localized-copy dir="ltr" :bn="$numberBn" :en="$number" /><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m7 3 3 5-2 2a15 15 0 0 0 6 6l2-2 5 3-1 4C10 23 1 14 3 4Z" /></svg></span>
                </a>
            </li>
        @endforeach
    </ul>
    <a class="text-link" href="https://bangladesh.gov.bd/pages/static-pages/69a55ba386514399668e4e89" data-i18n="portal.hotline_source">{{ __('portal.hotline_source') }}</a>
</section>
@endif
