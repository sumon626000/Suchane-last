const toggle = document.querySelector('[data-password-toggle]');
if (toggle) {
    const fields = [...toggle.form.querySelectorAll('input[type=password]')];
    const catalog = JSON.parse(document.getElementById('language-catalog').textContent);
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const show = toggle.getAttribute('aria-pressed') === 'false';
        const key = show ? 'password_hide' : 'password_show';
        fields.forEach((field) => { field.type = show ? 'text' : 'password'; });
        toggle.setAttribute('aria-pressed', String(show));
        toggle.dataset.i18n = 'accounts.' + key;
        toggle.textContent = catalog[document.documentElement.lang].accounts[key];
    });
}
