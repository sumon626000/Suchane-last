@php
    $titleBn ??= __('landing.title', [], 'bn');
    $titleEn ??= __('landing.title', [], 'en');
    $supportEmail = $settings['support_email'] ?? 'help@suchana.bd';
    $suchanaLogo = $branding->get('suchana-logo')?->assets->first();
    $sfdbLogo = $branding->get('sfdb-logo')?->assets->first();
    $languageCatalog = [
        'bn' => ['landing' => __('landing', [], 'bn'), 'language' => __('language', [], 'bn'), 'portal' => __('portal', [], 'bn'), 'accounts' => __('accounts', [], 'bn'), 'catalogue' => __('catalogue', [], 'bn'), 'ebt' => __('ebt', [], 'bn'), 'workflow' => __('workflow', [], 'bn'), 'payments' => __('payments', [], 'bn'), 'review' => __('review', [], 'bn')],
        'en' => ['landing' => __('landing', [], 'en'), 'language' => __('language', [], 'en'), 'portal' => __('portal', [], 'en'), 'accounts' => __('accounts', [], 'en'), 'catalogue' => __('catalogue', [], 'en'), 'ebt' => __('ebt', [], 'en'), 'workflow' => __('workflow', [], 'en'), 'payments' => __('payments', [], 'en'), 'review' => __('review', [], 'en')],
    ];
    foreach (['bn', 'en'] as $locale) {
        foreach (['academic', 'certificates', 'communications', 'operations', 'pwa'] as $group) {
            $languageCatalog[$locale][$group] = __($group, [], $locale);
        }
    }
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="{{ $settings['default_theme'] ?? 'light' }}" data-accent="{{ $settings['accent_color'] ?? 'green' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('landing.description') }}" data-i18n-content="landing.description">
    <meta name="theme-color" content="#087d34">
    <link rel="manifest" href="{{ route('pwa.manifest', ['lang' => app()->getLocale()], false) }}">
    @if ($preview ?? false)
        <meta name="robots" content="noindex, nofollow">
    @endif
    <title data-copy-bn="{{ $titleBn }}" data-copy-en="{{ $titleEn }}">{{ app()->isLocale('en') ? $titleEn : $titleBn }}</title>
    <link rel="icon" href="{{ $suchanaLogo ? route('portal.media', $suchanaLogo) : asset('images/logo-suchana.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/pwa/apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}">
    <x-portal-theme :settings="$settings" />
</head>
<body>
    <a class="skip-link" href="#content" data-i18n="landing.skip">{{ __('landing.skip') }}</a>
    <p class="portal-shell connection-notice" data-connection-notice data-i18n="pwa.notice" role="status" hidden>{{ __('pwa.notice') }}</p>
    <header class="portal-shell" id="page-top" tabindex="-1">
        <div class="utility-bar">
            <a href="{{ route('home') }}" class="wordmark">Suchana</a>
            <div class="utility-actions">
                @if ($portalAccount)
                    <a class="account-avatar-link" href="{{ route('account.profile') }}" aria-label="{{ __('accounts.profile') }}" data-i18n-aria-label="accounts.profile">
                        @if ($portalAccount->profile_photo_path)
                            <img class="profile-photo" src="{{ route('account.photo') }}" alt="" width="32" height="32">
                        @else
                            <svg aria-hidden="true" focusable="false" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                                <circle cx="12" cy="8" r="3.5" />
                                <path d="M5 20v-1a7 7 0 0 1 14 0v1" />
                            </svg>
                        @endif
                    </a>
                @else
                    <a class="utility-login" href="{{ route('login') }}">
                        <span class="utility-login-icon" aria-hidden="true">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                <path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4M4 12h11m-4-4 4 4-4 4" />
                            </svg>
                        </span>
                        <span data-i18n="accounts.login">{{ __('accounts.login') }}</span>
                    </a>
                @endif
                <button type="button" hidden data-theme-toggle data-i18n="portal.theme_switch" aria-label="{{ __('portal.theme') }}" data-i18n-aria-label="portal.theme">{{ __('portal.theme_switch') }}</button>
                <x-language-switch />
                <a class="utility-install-app" href="{{ route('pwa.install') }}" data-i18n="pwa.app_link">{{ __('pwa.app_link') }}</a>
            </div>
        </div>
        <div class="masthead" @if ($mastheadImages->isNotEmpty()) data-masthead @endif>
            @if ($mastheadImages->isNotEmpty())
                <div class="masthead-photos" aria-hidden="true">
                    @foreach ($mastheadImages as $image)
                        <img @if ($loop->first) src="{{ route('portal.media', $image, false) }}" fetchpriority="high" class="is-visible" @else data-src="{{ route('portal.media', $image, false) }}" @endif alt="" decoding="async">
                    @endforeach
                </div>
            @endif
            <div class="masthead-content">
            <a class="institute-logos" href="{{ route('home') }}">
                @foreach (['suchana' => $suchanaLogo, 'sfdb' => $sfdbLogo] as $brand => $logo)
                    @if ($logo)
                        <img src="{{ route('portal.media', $logo) }}" alt="{{ app()->isLocale('en') ? $logo->alt_en : $logo->alt_bn }}" data-alt-bn="{{ $logo->alt_bn }}" data-alt-en="{{ $logo->alt_en }}" width="68" height="68">
                    @else
                        <img src="{{ asset('images/logo-'.$brand.'.jpg') }}" alt="{{ __('landing.'.$brand.'_logo') }}" data-i18n-alt="landing.{{ $brand }}_logo" width="68" height="68">
                    @endif
                @endforeach
            </a>
            @if (request()->routeIs('home'))
                <h1 class="masthead-bilingual-title">
                    <span lang="bn">{{ $settings['hero_title_bn'] ?? __('landing.institute', [], 'bn') }}</span>
                    <span lang="en">{{ $settings['hero_title_en'] ?? __('landing.institute', [], 'en') }}</span>
                </h1>
            @else
                <p class="masthead-name masthead-bilingual-title">
                    <span lang="bn">{{ $settings['hero_title_bn'] ?? __('landing.institute', [], 'bn') }}</span>
                    <span lang="en">{{ $settings['hero_title_en'] ?? __('landing.institute', [], 'en') }}</span>
                </p>
            @endif
                @if ($mastheadImages->count() > 1)
                    <button class="masthead-toggle" type="button" data-masthead-toggle data-i18n="portal.masthead_pause" hidden>{{ __('portal.masthead_pause') }}</button>
                @endif
            </div>
        </div>

        <div class="portal-menu-bar">
            <button type="button" class="portal-menu-toggle" data-menu-toggle hidden aria-expanded="true" aria-controls="portal-navigation"><span data-i18n="portal.menu">{{ __('portal.menu') }}</span></button>
            <nav class="main-nav portal-nav" id="portal-navigation" aria-label="{{ __('landing.navigation') }}" data-i18n-aria-label="landing.navigation">
                @foreach ($menu as $item)
                    @if ($item->children->isNotEmpty())
                        <details class="nav-group" name="portal-menu">
                            <summary><x-localized-copy :bn="$item->label_bn" :en="$item->label_en" /></summary>
                            <div class="nav-children">
                                @if ($item->destination)
                                    <a href="{{ $item->destination }}"><x-localized-copy :bn="$item->label_bn" :en="$item->label_en" /></a>
                                @endif
                                @foreach ($item->children as $child)
                                    @if ($child->destination)
                                        <a href="{{ $child->destination }}"><x-localized-copy :bn="$child->label_bn" :en="$child->label_en" /></a>
                                    @endif
                                @endforeach
                            </div>
                        </details>
                    @elseif ($item->destination)
                        <a href="{{ $item->destination }}" @if (request()->getPathInfo() === $item->destination) aria-current="page" @endif>
                            @if ($item->code === 'home' && $item->destination === '/')
                                <span class="portal-menu-home" aria-hidden="true">⌂</span>
                                <x-localized-copy class="visually-hidden" :bn="$item->label_bn" :en="$item->label_en" />
                            @else
                                <x-localized-copy :bn="$item->label_bn" :en="$item->label_en" />
                            @endif
                        </a>
                    @endif
                @endforeach
            </nav>
        </div>
    </header>

    <main class="portal-shell portal-main" id="content" tabindex="-1" @if (request()->routeIs('home', 'portal.section', 'courses.index', 'branches.index')) data-scroll-panels @endif>
        <p class="language-status visually-hidden" data-language-status role="status"></p>
        @yield('content')
    </main>

    <footer class="portal-shell footer">
        <div>
            <p data-i18n="landing.institute">{{ __('landing.institute') }}</p>
            <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>
            <a href="{{ route('applications.track') }}" data-i18n="workflow.title">{{ __('workflow.title') }}</a>
            <a href="{{ route('verify') }}" data-i18n="certificates.verify">{{ __('certificates.verify') }}</a>
        </div>
        <div class="footer-links">
            <a href="{{ route('pwa.install') }}" data-i18n="pwa.install">{{ __('pwa.install') }}</a>
            @foreach (['contact', 'faq', 'privacy', 'terms'] as $section)
                <a href="{{ route('portal.section', $section) }}" data-i18n="portal.{{ $section }}">{{ __('portal.'.$section) }}</a>
            @endforeach
            @foreach (['whatsapp_url', 'facebook_url', 'youtube_url', 'instagram_url', 'chat_url'] as $link)
                @if (filled($settings[$link] ?? null))
                    <a href="{{ $settings[$link] }}" data-i18n="portal.{{ $link }}">{{ __('portal.'.$link) }}</a>
                @endif
            @endforeach
        </div>
    </footer>
    @include('communications.quick-contact')
    @unless (request()->is('contact'))
        <dialog class="portal-dialog help-dialog" id="support-dialog" aria-label="{{ __('communications.quick_support') }}" data-i18n-aria-label="communications.quick_support">
            <form method="dialog" class="dialog-tools"><button class="portal-action" data-i18n="portal.close_preview">{{ __('portal.close_preview') }}</button></form>
            @include('communications.support-form')
        </dialog>
    @endunless
    @if (request()->routeIs('home', 'portal.section'))
        <dialog class="portal-dialog picture-dialog" id="picture-dialog" aria-label="{{ __('portal.image_preview') }}" data-i18n-aria-label="portal.image_preview">
            <form method="dialog" class="dialog-tools"><button class="portal-action" data-i18n="portal.close_preview">{{ __('portal.close_preview') }}</button></form>
            <img alt="">
        </dialog>
    @endif
    <a class="back-to-top" href="#page-top" aria-label="{{ __('portal.back_to_top') }}"
        data-i18n-aria-label="portal.back_to_top" hidden>↑</a>
    <script type="application/json" id="language-catalog">@json($languageCatalog)</script>
    <script src="{{ asset('js/language-switch.js') }}?v={{ filemtime(public_path('js/language-switch.js')) }}" type="module"></script>
    <script src="{{ asset('js/portal-navigation.js') }}?v={{ filemtime(public_path('js/portal-navigation.js')) }}" type="module"></script>
    <script src="{{ asset('js/pwa.js') }}?v={{ filemtime(public_path('js/pwa.js')) }}" type="module"></script>
    <script src="{{ asset('js/portal-motion.js') }}?v={{ filemtime(public_path('js/portal-motion.js')) }}" type="module"></script>
    <script src="{{ asset('js/account-forms.js') }}?v={{ filemtime(public_path('js/account-forms.js')) }}" type="module"></script>
    @stack('scripts')
</body>
</html>
