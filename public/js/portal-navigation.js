const navigation = document.getElementById('portal-navigation');
const menuToggle = document.querySelector('[data-menu-toggle]');
const themeToggle = document.querySelector('[data-theme-toggle]');

if (navigation && menuToggle) {
    menuToggle.hidden = false;
    navigation.dataset.menuOpen = 'false';
    menuToggle.addEventListener('click', () => {
        const open = navigation.dataset.menuOpen !== 'true';
        navigation.dataset.menuOpen = String(open);
        menuToggle.setAttribute('aria-expanded', String(open));
    });
}

if (themeToggle) {
    const key = 'suchana-theme';
    const stored = localStorage.getItem(key);
    function applyTheme(theme) {
        document.documentElement.dataset.theme = theme;
        themeToggle.setAttribute('aria-pressed', String(theme === 'dark'));
    }

    applyTheme(stored === 'light' || stored === 'dark' ? stored : document.documentElement.dataset.theme);
    themeToggle.hidden = false;
    themeToggle.addEventListener('click', () => {
        const theme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        applyTheme(theme);
        localStorage.setItem(key, theme);
    });
}
