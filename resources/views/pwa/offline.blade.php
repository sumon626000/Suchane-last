<!DOCTYPE html>
<html lang="bn" data-offline-page>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#087d34">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('pwa.offline', [], 'bn') }}</title>
    <link rel="stylesheet" href="/css/pwa.css">
    <script src="/js/pwa.js" type="module"></script>
</head>
<body class="offline-page">
    <main class="offline-card">
        <img src="/images/pwa/icon-192.png" width="68" height="68" alt="">
        @foreach (['bn', 'en'] as $locale)
            <section lang="{{ $locale }}" @if ($locale === 'en') hidden @endif data-offline-locale="{{ $locale }}">
                <h1>{{ __('pwa.offline', [], $locale) }}</h1>
                <p>{{ __('pwa.offline_help', [], $locale) }}</p>
                <div class="offline-actions">
                    <button type="button" data-reconnect>{{ __('pwa.retry', [], $locale) }}</button>
                    <a href="{{ route('home', absolute: false) }}">{{ __('errors.home', [], $locale) }}</a>
                    <button type="button" data-offline-language="{{ $locale === 'bn' ? 'en' : 'bn' }}" lang="{{ $locale === 'bn' ? 'en' : 'bn' }}">{{ $locale === 'bn' ? 'English' : 'বাংলা' }}</button>
                </div>
            </section>
        @endforeach
    </main>
</body>
</html>
