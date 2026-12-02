const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const topLink = document.querySelector('.back-to-top');
const header = document.getElementById('page-top');

if ('IntersectionObserver' in window && topLink && header) {
    const visibility = new IntersectionObserver(([entry]) => {
        // A keyboard user may still be on the link while scrolling up.
        if (document.activeElement !== topLink) topLink.hidden = entry.isIntersecting;
    });
    visibility.observe(header);

    topLink.addEventListener('blur', () => {
        topLink.hidden = header.getBoundingClientRect().bottom > 0;
    });
    topLink.addEventListener('click', (event) => {
        if (event.button !== 0 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        header.focus({ preventScroll: true });
        window.scrollTo({ top: 0, behavior: reducedMotion.matches ? 'instant' : 'smooth' });
    });
}

const content = document.querySelector('[data-scroll-panels]');
if ('IntersectionObserver' in window && content && !reducedMotion.matches) {
    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            observer.unobserve(entry.target);
            if (!reducedMotion.matches && !entry.target.contains(document.activeElement)) {
                entry.target.classList.add('scroll-revealed');
            }
        }
    }, { threshold: 0.08 });

    for (const panel of content.querySelectorAll('.homepage-grid .panel, .catalog-grid > :is(.item-card, .management-card), .home-stat, .student-dashboard > .panel')) {
        if (panel.getBoundingClientRect().top >= window.innerHeight) observer.observe(panel);
    }
}
const supportDialog = document.getElementById('support-dialog');
const supportLink = document.querySelector('[data-open-support]');
const pictureDialog = document.getElementById('picture-dialog');

function enhancedClick(event) {
    return event.button === 0 && !event.altKey && !event.ctrlKey && !event.metaKey && !event.shiftKey;
}

if (supportDialog && supportLink && typeof supportDialog.showModal === 'function') {
    supportLink.addEventListener('click', (event) => {
        if (!enhancedClick(event)) return;
        event.preventDefault();
        supportDialog.showModal();
    });
}

if (pictureDialog && typeof pictureDialog.showModal === 'function') {
    const preview = pictureDialog.querySelector('img');
    for (const link of document.querySelectorAll('[data-asset-zoom]')) {
        link.addEventListener('click', (event) => {
            if (!enhancedClick(event)) return;
            event.preventDefault();
            preview.alt = link.querySelector('img').alt;
            preview.src = link.href;
            pictureDialog.showModal();
        });
    }
    pictureDialog.addEventListener('close', () => preview.removeAttribute('src'));
}
const masthead = document.querySelector('[data-masthead]');
const mastheadButton = masthead?.querySelector('[data-masthead-toggle]');
if (mastheadButton) {
    const pictures = [...masthead.querySelectorAll('.masthead-photos img')];
    let current = 0;
    let timer;
    let paused = false;

    function schedulePhotos() {
        clearInterval(timer);
        if (!paused && !reducedMotion.matches && !document.hidden) {
            const preload = () => {
                const next = pictures[(current + 1) % pictures.length];
                if (next.dataset.src) next.src = next.dataset.src;
            };
            preload();
            timer = setInterval(async () => {
                const next = (current + 1) % pictures.length;
                const picture = pictures[next];
                if (picture.dataset.src) picture.src = picture.dataset.src;
                try { await picture.decode(); } catch { return; }
                if (paused || document.hidden || reducedMotion.matches) return;
                picture.removeAttribute('data-src');
                pictures[current].classList.remove('is-visible');
                picture.classList.add('is-visible');
                current = next;
                preload();
            }, 10000);
        }
        mastheadButton.hidden = reducedMotion.matches;
    }

    mastheadButton.addEventListener('click', () => {
        paused = !paused;
        const key = paused ? 'masthead_play' : 'masthead_pause';
        const catalog = JSON.parse(document.getElementById('language-catalog').textContent);
        mastheadButton.dataset.i18n = 'portal.' + key;
        mastheadButton.textContent = catalog[document.documentElement.lang].portal[key];
        schedulePhotos();
    });
    document.addEventListener('visibilitychange', schedulePhotos);
    reducedMotion.addEventListener('change', schedulePhotos);
    schedulePhotos();
}
