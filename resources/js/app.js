//
// Leaflet (~150 kB) only on pages that have a map.
// Leaflet only on pages with a map, and only once a map is (almost) on screen: the home map sits far down the page.
const routeMaps = document.querySelectorAll('[data-route-map]');
if (routeMaps.length) {
    const mapLoader = new IntersectionObserver((entries) => {
        if (!entries.some((entry) => entry.isIntersecting)) return;
        mapLoader.disconnect();
        import('./map');
    }, { rootMargin: '600px 0px' });
    routeMaps.forEach((el) => mapLoader.observe(el));
}
import './wall';


// Scroll reveal: [data-reveal] elements float in once they come into view (styles in app.css).
document.documentElement.classList.add('js');
const revealer = new IntersectionObserver((entries) => {
    entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
        entry.target.classList.add('is-visible');
        revealer.unobserve(entry.target);
    });
}, { rootMargin: '0px 0px -8% 0px' });
document.querySelectorAll('[data-reveal]').forEach((el) => revealer.observe(el));

// Floating navigation: solid background once the page is scrolled; close the mobile menu on outside click.
const nav = document.querySelector('[data-nav]');
if (nav) {
    const toTop = document.querySelector('[data-to-top]');
    const onScroll = () => {
        nav.classList.toggle('is-scrolled', window.scrollY > 24);
        toTop?.classList.toggle('is-visible', window.scrollY > 900);
    };
    toTop?.addEventListener('click', (event) => {
        event.preventDefault();
        window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    });
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    document.addEventListener('click', (event) => {
        if (!event.target.closest('.nav-menu')) nav.querySelector('.nav-menu')?.removeAttribute('open');
    });
}

// Sensitive images (articles and gallery lightbox): reveal after the visitor chooses to see them.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-sensitive-reveal]');
    if (!button) return;
    event.preventDefault();
    button.closest('[data-sensitive]')?.classList.add('is-revealed');
});

// Numbers that count to their value when they come into view (status block on the home page):
// data-count-from → data-count-to, shown with data-format ("#" is replaced by the number).
const counters = document.querySelectorAll('[data-count-to]');
if (counters.length && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const format = new Intl.NumberFormat(document.documentElement.lang || 'en');
    const show = (el, value) => { el.textContent = el.dataset.format.replace('#', format.format(Math.round(value))); };
    const counter = new IntersectionObserver((entries) => {
        entries.filter((entry) => entry.isIntersecting).forEach(({ target }) => {
            counter.unobserve(target);
            const [from, to] = [Number(target.dataset.countFrom), Number(target.dataset.countTo)];
            const start = performance.now();
            const step = (now) => {
                const t = Math.min(1, (now - start) / 1600);
                show(target, from + (to - from) * (1 - (1 - t) ** 3)); // ease out
                if (t < 1) requestAnimationFrame(step);
            };
            show(target, from);
            requestAnimationFrame(step);
        });
    }, { threshold: 0.5 });
    counters.forEach((el) => counter.observe(el));
}
// Google Analytics: only after the visitor says yes (banner in the layout); the choice is kept in this browser.
const analyticsId = document.body.dataset.analytics;
if (analyticsId) {
    const banner = document.querySelector('[data-cookie-banner]');
    const storage = {
        get: () => { try { return localStorage.getItem('twc-analytics'); } catch { return null; } },
        set: (value) => { try { localStorage.setItem('twc-analytics', value); } catch { /* blocked */ } },
    };
    const load = () => {
        if (window.gtag) return;
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () { window.dataLayer.push(arguments); };
        window.gtag('js', new Date());
        window.gtag('config', analyticsId);
        const script = document.createElement('script');
        script.async = true;
        script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(analyticsId)}`;
        document.head.append(script);
    };
    // "notice" mode (CMS setting): measure unless switched off; a notice shows once and goes away after 10 seconds.
    const notice = document.body.dataset.analyticsMode === 'notice';
    const showNotice = () => {
        const off = storage.get() === 'no';
        banner.querySelectorAll('[data-notice-on]').forEach((el) => { el.hidden = off; });
        banner.querySelectorAll('[data-notice-off]').forEach((el) => { el.hidden = !off; });
        banner.hidden = false;
    };
    let noticeTimer;
    const choice = storage.get();
    if (notice) {
        if (choice !== 'no') load();
        let seen = false;
        try { seen = localStorage.getItem('twc-analytics-notice') === '1'; localStorage.setItem('twc-analytics-notice', '1'); } catch { /* blocked */ }
        if (!seen && !choice && banner) { showNotice(); noticeTimer = setTimeout(() => banner.querySelector('[data-cookie-choice="ok"]')?.click(), 10000); }
    } else {
        if (choice === 'yes') load();
        if (!choice && banner) banner.hidden = false;
    }
    banner?.addEventListener('click', (event) => {
        const button = event.target.closest('[data-cookie-choice]');
        if (!button) return;
        clearTimeout(noticeTimer);
        if (button.dataset.cookieChoice !== 'ok') storage.set(button.dataset.cookieChoice);
        // Fly off (app.css), then hide; straight away when motion is reduced.
        banner.classList.add('is-leaving');
        setTimeout(() => { banner.hidden = true; banner.classList.remove('is-leaving'); }, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 500);
        if (button.dataset.cookieChoice === 'ok') return;
        if (button.dataset.cookieChoice === 'yes') load();
        else {
            // Saying no after yes: remove GA's cookies (set on the main domain) and stop the script.
            const domain = location.hostname.replace(/^www\./, '');
            document.cookie.split(';').map((c) => c.trim().split('=')[0]).filter((name) => name.startsWith('_ga'))
                .forEach((name) => [domain, `.${domain}`, ''].forEach((d) => {
                    document.cookie = `${name}=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/${d ? `; domain=${d}` : ''}`;
                }));
            if (window.gtag) window.location.reload();
        }
    });
    document.querySelector('[data-cookie-settings]')?.addEventListener('click', () => { if (!banner) return; clearTimeout(noticeTimer); if (notice) showNotice(); else banner.hidden = false; });
}

// Countdown to departure (home page): the server renders the starting values, this keeps them ticking.
const countdown = document.querySelector('[data-countdown]');
if (countdown) {
    const target = new Date(countdown.dataset.countdown).getTime();
    const parts = Object.fromEntries([...countdown.querySelectorAll('[data-countdown-part]')].map((el) => [el.dataset.countdownPart, el]));
    const set = (unit, value) => {
        const el = parts[unit];
        const text = unit === 'days' ? String(value) : String(value).padStart(2, '0');
        if (!el || el.textContent === text) return;
        el.textContent = text;
        el.classList.remove('is-flipping');
        void el.offsetWidth; // restart the flip
        el.classList.add('is-flipping');
    };
    const tick = () => {
        const left = Math.max(0, Math.floor((target - Date.now()) / 1000));
        set('days', Math.floor(left / 86400));
        set('hours', Math.floor((left % 86400) / 3600));
        set('minutes', Math.floor((left % 3600) / 60));
        set('seconds', left % 60);
        if (left === 0) {
            countdown.querySelector('[data-countdown-running]').hidden = true;
            countdown.querySelector('[data-countdown-done]').hidden = false;
            return;
        }
        setTimeout(tick, 1000 - (Date.now() % 1000));
    };
    tick();
}

// Journey page: the list of countries beside the map has its own scrollbar on computers; open it at the current country.
document.querySelectorAll('[data-scroll-current]').forEach((box) => {
    const current = box.querySelector('[data-current]');
    if (!current || box.scrollHeight <= box.clientHeight) return; // no scroll box (phones) or everything fits
    box.scrollTop += current.getBoundingClientRect().top - box.getBoundingClientRect().top - box.clientHeight / 3;
});

// FAQ: a link to #faq-12 (e.g. "Pagina bekijken" in the CMS) opens that question.
const openFromHash = () => {
    const target = location.hash && document.getElementById(location.hash.slice(1));
    if (target instanceof HTMLDetailsElement) target.open = true;
};
openFromHash();
window.addEventListener('hashchange', openFromHash);

// Admin bar: hide / show with the eye (remembered in this browser).
document.querySelectorAll('[data-admin-bar-toggle]').forEach((button) => button.addEventListener('click', () => {
    const hidden = document.documentElement.classList.toggle('admin-bar-hidden');
    try { localStorage.setItem('twc-admin-bar', hidden ? 'hidden' : 'shown'); } catch {}
}));
