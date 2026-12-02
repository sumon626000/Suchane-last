const languageKey = 'suchana-fresh-display-language';
const offline = document.documentElement.hasAttribute('data-offline-page');

function rememberLanguage(locale) {
    try { localStorage.setItem(languageKey, locale); } catch { /* The page remains usable without storage. */ }
}

function showOfflineLanguage(locale) {
    document.documentElement.lang = locale;
    for (const panel of document.querySelectorAll('[data-offline-locale]')) {
        panel.hidden = panel.dataset.offlineLocale !== locale;
        if (!panel.hidden) document.title = panel.querySelector('h1').textContent;
    }
}

if (offline) {
    let locale = 'bn';
    try {
        if (localStorage.getItem(languageKey) === 'en') locale = 'en';
    } catch { /* Keep the default language. */ }
    showOfflineLanguage(locale);
    for (const button of document.querySelectorAll('[data-offline-language]')) {
        button.addEventListener('click', () => {
            const next = button.dataset.offlineLanguage;
            rememberLanguage(next);
            showOfflineLanguage(next);
            document.querySelector('[data-offline-locale]:not([hidden]) [data-offline-language]').focus();
        });
    }
    for (const button of document.querySelectorAll('[data-reconnect]')) {
        button.addEventListener('click', () => {
            if (location.pathname === '/offline') location.assign('/');
            else location.reload();
        });
    }
} else {
    const manifest = document.querySelector('link[rel=manifest]');
    const install = document.querySelector('[data-pwa-install]');
    const notice = document.querySelector('[data-connection-notice]');
    const synchronizeLanguage = () => {
        const locale = document.documentElement.lang === 'en' ? 'en' : 'bn';
        rememberLanguage(locale);
        if (manifest) {
            const url = new URL(manifest.href);
            if (url.searchParams.get('lang') !== locale) {
                url.searchParams.set('lang', locale);
                manifest.href = url.href;
            }
        }
    };
    synchronizeLanguage();
    new MutationObserver(synchronizeLanguage).observe(document.documentElement, { attributeFilter: ['lang'] });

    if (notice) {
        const updateConnection = () => { notice.hidden = navigator.onLine; };
        window.addEventListener('online', updateConnection);
        window.addEventListener('offline', updateConnection);
        updateConnection();
    }

    if (install) {
        let deferredInstall;
        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            deferredInstall = event;
            install.hidden = false;
        });
        install.addEventListener('click', async () => {
            const prompt = deferredInstall;
            deferredInstall = undefined;
            install.hidden = true;
            if (prompt) await prompt.prompt();
        });
        window.addEventListener('appinstalled', () => {
            deferredInstall = undefined;
            install.hidden = true;
        });
    }

    if (window.isSecureContext && 'serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js', { scope: '/', updateViaCache: 'none' }).catch(() => {
            // The regular site remains available if the browser disallows worker registration.
        });
    }
}
