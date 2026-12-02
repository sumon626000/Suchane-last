const catalogElement = document.getElementById('language-catalog');

if (catalogElement) {
    const catalog = JSON.parse(catalogElement.textContent);
    const forms = document.querySelectorAll('[data-language-form]');
    const status = document.querySelector('[data-language-status]');
    const labels = { bn: 'বাংলা', en: 'English' };

    function translation(locale, key) {
        const [group, line] = key.split('.', 2);
        return catalog[locale]?.[group]?.[line];
    }

    function applyLanguage(locale) {
        document.documentElement.lang = locale;
        const languageKey = locale === 'bn' ? 'Bn' : 'En';
        document.querySelectorAll('[data-copy-bn][data-copy-en]').forEach((element) => {
            element.textContent = element.dataset[`copy${languageKey}`];
        });
        document.querySelectorAll('[data-alt-bn][data-alt-en]').forEach((element) => {
            element.alt = element.dataset[`alt${languageKey}`];
        });
        document.querySelectorAll('[data-i18n]').forEach((element) => {
            const text = translation(locale, element.dataset.i18n);

            if (typeof text === 'string') {
                element.textContent = text;
            }
        });

        for (const attribute of ['alt', 'aria-label', 'content', 'placeholder']) {
            document.querySelectorAll(`[data-i18n-${attribute}]`).forEach((element) => {
                const text = translation(locale, element.getAttribute(`data-i18n-${attribute}`));

                if (typeof text === 'string') {
                    element.setAttribute(attribute, text);
                }
            });
        }

        const target = locale === 'bn' ? 'en' : 'bn';
        forms.forEach((form) => {
            form.action = form.dataset[`${target}Action`];
            form.querySelector('button').setAttribute('aria-label', `${translation(locale, 'landing.language')}: ${labels[target]}`);
            const label = form.querySelector('button span');
            label.lang = target;
            label.textContent = labels[target];
        });
    }

    forms.forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const button = form.querySelector('button');
            button.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error('Language preference was not saved.');
                }

                const { locale } = await response.json();
                if (locale !== 'bn' && locale !== 'en') {
                    throw new Error('Unsupported locale.');
                }

                applyLanguage(locale);
                if (status) {
                    status.classList.add('visually-hidden');
                    status.textContent = translation(locale, 'language.changed');
                }
            } catch {
                if (status) {
                    status.textContent = translation(document.documentElement.lang, 'language.failed');
                    status.classList.remove('visually-hidden');
                }
            } finally {
                button.disabled = false;
            }
        });
    });
}
