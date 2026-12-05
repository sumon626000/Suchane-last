@extends('layouts.portal', ['titleBn' => __('pwa.install', [], 'bn'), 'titleEn' => __('pwa.install', [], 'en')])

@section('content')
    <section class="app-install" aria-labelledby="app-install-title">
        <header class="app-install-header">
            <img src="{{ asset('images/pwa/icon-192.png') }}" alt="" width="68" height="68">
            <div>
                <h1 id="app-install-title" data-i18n="pwa.install">{{ __('pwa.install') }}</h1>
                <p data-i18n="pwa.install_summary">{{ __('pwa.install_summary') }}</p>
            </div>
        </header>

        <div class="app-install-body">
            <p class="app-install-status" role="status" data-pwa-installed data-i18n="pwa.installed" hidden>{{ __('pwa.installed') }}</p>
            <div data-pwa-browser-guide>
                <button type="button" class="app-install-button" data-pwa-install data-i18n="pwa.install_now" hidden>{{ __('pwa.install_now') }}</button>
                <div class="app-install-guides">
                    <section>
                        <h2>Android · Chrome</h2>
                        <ol>
                            <li data-i18n="pwa.chrome_menu">{{ __('pwa.chrome_menu') }}</li>
                            <li data-i18n="pwa.chrome_install">{{ __('pwa.chrome_install') }}</li>
                        </ol>
                    </section>
                    <section>
                        <h2>iPhone / iPad · Safari</h2>
                        <ol>
                            <li data-i18n="pwa.safari_share">{{ __('pwa.safari_share') }}</li>
                            <li data-i18n="pwa.safari_install">{{ __('pwa.safari_install') }}</li>
                        </ol>
                    </section>
                </div>
            </div>

            <section class="app-install-apk">
                <h2 data-i18n="pwa.android_package">{{ __('pwa.android_package') }}</h2>
                @if ($androidAvailable)
                    <a class="app-install-button" href="{{ route('pwa.android') }}" data-i18n="pwa.download_apk">{{ __('pwa.download_apk') }}</a>
                    <p data-i18n="pwa.apk_steps">{{ __('pwa.apk_steps') }}</p>
                @else
                    <p data-i18n="pwa.apk_pending">{{ __('pwa.apk_pending') }}</p>
                @endif
            </section>
        </div>
    </section>
@endsection
