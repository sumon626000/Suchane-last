const navigation = document.getElementById('portal-navigation');
const menuToggle = document.querySelector('[data-menu-toggle]');
const themeToggle = document.querySelector('[data-theme-toggle]');

if (navigation && menuToggle) {
    const mobileMenu = matchMedia('(max-width: 760px)');
    function setMenuOpen(open) {
        navigation.dataset.menuOpen = String(open);
        menuToggle.setAttribute('aria-expanded', String(open));
    }

    menuToggle.hidden = false;
    setMenuOpen(!mobileMenu.matches);
    mobileMenu.addEventListener('change', () => setMenuOpen(!mobileMenu.matches));
    menuToggle.addEventListener('click', () => {
        setMenuOpen(navigation.dataset.menuOpen !== 'true');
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
