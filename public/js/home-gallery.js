document.querySelectorAll('[data-home-gallery]').forEach(gallery => {
    const slides = [...gallery.querySelectorAll('[data-gallery-slide]')];
    if (slides.length < 2) return;
    const controls = gallery.querySelector('[data-gallery-controls]');
    const thumbnails = gallery.querySelector('[data-gallery-thumbnails]');
    const thumbs = [...gallery.querySelectorAll('[data-gallery-thumb]')];
    const play = gallery.querySelector('[data-gallery-play]');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let index = 0;
    let playing = gallery.dataset.autoplay === '1' && !motion.matches;
    let hovering = false;
    let visible = true;
    let timer;
    controls.hidden = false;
    thumbnails.hidden = false;
    function schedule() {
        clearTimeout(timer);
        if (playing && visible && !document.hidden && !hovering && !gallery.contains(document.activeElement)) {
            timer = setTimeout(() => show(index + 1), Math.max(3000, Math.min(30000, Number(gallery.dataset.interval) || 5000)));
        }
    }
    function updatePlay() {
        const key = playing ? 'gallery_pause' : 'gallery_play';
        const label = play.querySelector('span');
        label.dataset.i18n = 'portal.' + key;
        const catalog = JSON.parse(document.getElementById('language-catalog').textContent);
        label.textContent = catalog[document.documentElement.lang].portal[key];
        play.setAttribute('aria-pressed', String(playing));
    }
    function show(next) {
        index = (next + slides.length) % slides.length;
        slides.forEach((slide, i) => { slide.hidden = i !== index; });
        thumbs.forEach((thumb, i) => thumb.setAttribute('aria-current', String(i === index)));
        gallery.querySelector('[data-gallery-count]').textContent = `${index + 1} / ${slides.length}`;
        schedule();
    }
    gallery.querySelector('[data-gallery-prev]').addEventListener('click', () => show(index - 1));
    gallery.querySelector('[data-gallery-next]').addEventListener('click', () => show(index + 1));
    thumbs.forEach((thumb, i) => thumb.addEventListener('click', () => show(i)));
    play.addEventListener('click', () => { playing = !playing; updatePlay(); schedule(); });
    gallery.addEventListener('mouseenter', () => { hovering = true; schedule(); });
    gallery.addEventListener('mouseleave', () => { hovering = false; schedule(); });
    gallery.addEventListener('focusin', schedule);
    gallery.addEventListener('focusout', () => setTimeout(schedule, 0));
    document.addEventListener('visibilitychange', schedule);
    motion.addEventListener('change', () => { if (motion.matches) { playing = false; updatePlay(); schedule(); } });
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; schedule(); }).observe(gallery);
    }
    updatePlay();
    show(0);
});
