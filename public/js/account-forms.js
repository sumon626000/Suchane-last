const catalog = JSON.parse(document.getElementById('language-catalog').textContent);
document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    const field = document.getElementById(toggle.getAttribute('aria-controls'));
    if (!field) return;
    toggle.hidden = false;
    toggle.addEventListener('click', (event) => {
        event.preventDefault();
        const show = toggle.getAttribute('aria-pressed') === 'false';
        const key = show ? 'password_hide' : 'password_show';
        field.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(show));
        toggle.dataset.i18nAriaLabel = 'accounts.' + key;
        toggle.setAttribute('aria-label', catalog[document.documentElement.lang].accounts[key]);
    });
});
