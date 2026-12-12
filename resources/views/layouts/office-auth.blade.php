@php
    $languageCatalog = [];
    foreach (['bn', 'en'] as $locale) {
        foreach (['landing', 'language', 'accounts', 'portal'] as $group) {
            $languageCatalog[$locale][$group] = __($group, [], $locale);
        }
    }
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#087d34">
    <title data-copy-bn="{{ $titleBn }}" data-copy-en="{{ $titleEn }}">{{ app()->isLocale('en') ? $titleEn : $titleBn }}</title>
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}">
</head>
<body>
    <a class="skip-link" href="#content" data-i18n="landing.skip">{{ __('landing.skip') }}</a>
    <header class="portal-shell utility-bar">
        <a class="wordmark" href="{{ route('office.entry') }}">Suchana</a>
        <div class="utility-actions">
            <a href="{{ route('home') }}" data-i18n="portal.back_to_site">{{ __('portal.back_to_site') }}</a>
            <x-language-switch />
        </div>
    </header>
    <main id="content" class="portal-shell portal-main" tabindex="-1">
        <p class="language-status visually-hidden" data-language-status role="status"></p>
        @yield('content')
    </main>
    <script type="application/json" id="language-catalog">@json($languageCatalog)</script>
    <script src="{{ asset('js/language-switch.js') }}?v={{ filemtime(public_path('js/language-switch.js')) }}" type="module"></script>
    <script src="{{ asset('js/account-forms.js') }}?v={{ filemtime(public_path('js/account-forms.js')) }}" type="module"></script>
</body>
</html>
