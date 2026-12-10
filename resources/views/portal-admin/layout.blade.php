@php
    $languageCatalog = [];
    foreach (['bn', 'en'] as $locale) {
        foreach (['landing', 'language', 'portal', 'accounts', 'catalogue', 'ebt', 'workflow', 'payments', 'academic', 'certificates', 'communications', 'api_contract', 'operations', 'pwa'] as $group) {
            $languageCatalog[$locale][$group] = __($group, [], $locale);
        }
    }
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" data-theme="{{ $portalAppearance['default_theme'] ?? 'light' }}" data-accent="{{ $portalAppearance['accent_color'] ?? 'green' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title data-i18n="accounts.office_dashboard">{{ __('accounts.office_dashboard') }}</title>
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}">
    <x-portal-theme :settings="$portalAppearance" />
</head>
<body>
    <a class="skip-link" href="#content" data-i18n="landing.skip">{{ __('landing.skip') }}</a>
    <p class="portal-shell connection-notice" data-connection-notice data-i18n="pwa.notice" role="status" hidden>{{ __('pwa.notice') }}</p>
    <header class="portal-shell utility-bar">
        <a class="wordmark" href="{{ route('office.dashboard') }}" data-i18n="accounts.office_dashboard">{{ __('accounts.office_dashboard') }}</a>
        <div class="utility-actions">
            <a href="{{ route('home') }}" data-i18n="portal.back_to_site">{{ __('portal.back_to_site') }}</a>
            <x-language-switch />
        </div>
    </header>
    <div class="portal-shell portal-main admin-grid">
        <nav class="panel admin-nav" aria-label="{{ __('portal.admin_title') }}" data-i18n-aria-label="portal.admin_title">
            <a href="{{ route('office.dashboard') }}" @if (request()->routeIs('office.dashboard')) aria-current="page" @endif data-i18n="accounts.office_dashboard">{{ __('accounts.office_dashboard') }}</a>
            <a href="{{ route('office.settings') }}" @if (request()->routeIs('office.settings')) aria-current="page" @endif data-i18n="accounts.office_settings">{{ __('accounts.office_settings') }}</a>
            @can('review-applications')
                <a href="{{ route('office.applications.index') }}" @if (request()->routeIs('office.applications.*')) aria-current="page" @endif data-i18n="workflow.applications">{{ __('workflow.applications') }}</a>
            @endcan
            @can('manage-payments')
                <a href="{{ route('office.payments.index') }}" @if (request()->routeIs('office.payments.*')) aria-current="page" @endif data-i18n="payments.title">{{ __('payments.title') }}</a>
            @endcan
            @can('manage-office-tokens')
                <a href="{{ route('office.smtp.index') }}" @if (request()->routeIs('office.smtp.*')) aria-current="page" @endif data-i18n="communications.smtp_title">{{ __('communications.smtp_title') }}</a>
                <a href="{{ route('office.api-tokens.index') }}" data-i18n="api_contract.title">{{ __('api_contract.title') }}</a>
            @endcan
            @can('manage-operations')
                <a href="{{ route('office.operations.index') }}" data-i18n="operations.title">{{ __('operations.title') }}</a>
            @endcan
            @can('manage-certificates')
                <a href="{{ route('office.certificates.index') }}" data-i18n="certificates.title">{{ __('certificates.title') }}</a>
            @endcan
            @can('manage-communications')
                <a href="{{ route('office.communications.inbox') }}" data-i18n="communications.inbox">{{ __('communications.inbox') }}</a>
                <a href="{{ route('office.communications.index') }}" data-i18n="communications.title">{{ __('communications.title') }}</a>
            @endcan
            @if ($catalogueNav['branch'])
                <a href="{{ route('catalogue.directory.index', 'branches') }}" data-i18n="catalogue.branches">{{ __('catalogue.branches') }}</a>
                <a href="{{ route('catalogue.sessions.index') }}" data-i18n="catalogue.sessions">{{ __('catalogue.sessions') }}</a>
            @endif
            @if ($catalogueNav['global'])
                @foreach (['courses', 'districts', 'upazilas'] as $directory)
                    <a href="{{ route('catalogue.directory.index', $directory) }}" data-i18n="catalogue.{{ $directory }}">{{ __('catalogue.'.$directory) }}</a>
                @endforeach
            @endif
            @if ($catalogueNav['reports'])
                <a href="{{ route('catalogue.reports.index') }}" data-i18n="catalogue.reports">{{ __('catalogue.reports') }}</a>
                <a href="{{ route('office.attendance.report') }}" data-i18n="academic.report">{{ __('academic.report') }}</a>
            @endif
            @can('manage-portal-content')
                @foreach (['admin_contents' => 'contents.index', 'admin_menu' => 'menu.index', 'admin_settings' => 'settings.edit'] as $key => $page)
                    <a href="{{ route('portal-admin.'.$page) }}" @if (request()->routeIs('portal-admin.'.strtok($page, '.').'.*')) aria-current="page" @endif data-i18n="portal.{{ $key }}">{{ __('portal.'.$key) }}</a>
                @endforeach
            @endcan
            <form method="post" action="{{ route('office.logout') }}">
                @csrf
                <button class="portal-action portal-logout" type="submit" data-i18n="accounts.logout">{{ __('accounts.logout') }}</button>
            </form>
        </nav>
        <main id="content" class="portal-stack" tabindex="-1">
            <p class="language-status visually-hidden" data-language-status role="status"></p>
            @include('accounts.messages')
            @yield('content')
        </main>
    </div>
    <script type="application/json" id="language-catalog">@json($languageCatalog)</script>
    <script src="{{ asset('js/language-switch.js') }}?v={{ filemtime(public_path('js/language-switch.js')) }}" type="module"></script>
    <script src="{{ asset('js/pwa.js') }}?v={{ filemtime(public_path('js/pwa.js')) }}" type="module"></script>
    @stack('scripts')
</body>
</html>
