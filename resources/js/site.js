/*
| Public website interactions. Vanilla JS on purpose: the Blade site does not
| need Vue/Inertia for this.
*/

const initMobileMenu = () => {
    const panel = document.getElementById('mobile-menu');

    if (!panel) {
        return;
    }

    const openButtons = document.querySelectorAll('[data-menu-open]');
    const closeButtons = panel.querySelectorAll('[data-menu-close]');
    const firstLink = panel.querySelector('[data-menu-link]');
    let lastFocused = null;

    const open = () => {
        lastFocused = document.activeElement;
        panel.hidden = false;
        document.body.classList.add('overflow-hidden');
        openButtons.forEach((button) =>
            button.setAttribute('aria-expanded', 'true'),
        );
        firstLink?.focus({ preventScroll: true });
    };

    const close = () => {
        panel.hidden = true;
        document.body.classList.remove('overflow-hidden');
        openButtons.forEach((button) =>
            button.setAttribute('aria-expanded', 'false'),
        );

        if (lastFocused instanceof HTMLElement) {
            lastFocused.focus({ preventScroll: true });
        }
    };

    openButtons.forEach((button) => {
        button.setAttribute('aria-expanded', 'false');
        button.addEventListener('click', open);
    });

    closeButtons.forEach((button) => button.addEventListener('click', close));

    panel
        .querySelectorAll('a')
        .forEach((link) => link.addEventListener('click', close));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            close();
        }
    });
};

const initHeaderShadow = () => {
    const header = document.getElementById('site-header');

    if (!header) {
        return;
    }

    const update = () => {
        header.classList.toggle(
            'shadow-[0_1px_0_0_var(--color-line)]',
            window.scrollY > 8,
        );
    };

    update();
    window.addEventListener('scroll', update, { passive: true });
};

const initListing = () => {
    const form = document.querySelector('[data-filter-form]');
    const results = document.getElementById('property-results');

    if (!form || !results) {
        return;
    }

    const clearLink = form.querySelector('[data-clear-filters]');
    let inFlight = null;

    const buildUrl = () => {
        const url = new URL(form.action, window.location.origin);

        new FormData(form).forEach((value, key) => {
            if (typeof value === 'string' && value !== '') {
                url.searchParams.set(key, value);
            }
        });

        return url;
    };

    // Keeps the controls in sync with the URL (pagination, back/forward, "Limpiar").
    const fillForm = (url) => {
        form.querySelectorAll('[data-filter]').forEach((field) => {
            const value = url.searchParams.get(field.name) ?? '';

            if (field.type === 'radio') {
                field.checked = field.value === value;
            } else {
                field.value = value;
            }
        });
    };

    const syncClearLink = () => {
        if (!clearLink) {
            return;
        }

        const hasFilters = [...form.querySelectorAll('[data-filter]')].some(
            (field) =>
                field.type === 'radio'
                    ? field.checked && field.value !== ''
                    : field.value !== '',
        );

        clearLink.classList.toggle('hidden', !hasFilters);
    };

    const load = async (url, { push = true, scroll = false } = {}) => {
        inFlight?.abort();
        inFlight = new AbortController();

        results.setAttribute('aria-busy', 'true');
        results.classList.add('opacity-60');

        try {
            const response = await fetch(url, {
                headers: { 'X-Partial': 'listing' },
                signal: inFlight.signal,
            });

            if (!response.ok) {
                throw new Error(response.statusText);
            }

            results.innerHTML = await response.text();

            if (push) {
                window.history.pushState({}, '', url.toString());
            }

            fillForm(url);

            if (scroll) {
                results.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        } catch (error) {
            // On any failure (network, abrupt abort included) fall back to a
            // normal navigation so the listing always stays usable.
            if (error.name !== 'AbortError') {
                window.location.assign(url.toString());
            }
        } finally {
            results.removeAttribute('aria-busy');
            results.classList.remove('opacity-60');
            syncClearLink();
        }
    };

    form.addEventListener('change', (event) => {
        if (!event.target.matches('[data-filter]')) {
            return;
        }

        void load(buildUrl());
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        void load(buildUrl());
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-listing-link]');

        if (!link) {
            return;
        }

        event.preventDefault();
        void load(new URL(link.href), {
            scroll: link.dataset.scroll === 'true',
        });
    });

    window.addEventListener('popstate', () => {
        void load(new URL(window.location.href), { push: false });
    });

    syncClearLink();
};

const initGallery = () => {
    const gallery = document.querySelector('[data-gallery]');

    if (!gallery) {
        return;
    }

    const main = gallery.querySelector('[data-gallery-main]');
    const thumbs = [...gallery.querySelectorAll('[data-gallery-thumb]')];

    if (!main || thumbs.length < 2) {
        return;
    }

    thumbs.forEach((thumb) => {
        thumb.addEventListener('click', () => {
            main.src = thumb.dataset.src;

            thumbs.forEach((item) => {
                item.classList.toggle('border-ink', item === thumb);
                item.classList.toggle('border-transparent', item !== thumb);
            });
        });
    });
};

const boot = () => {
    initMobileMenu();
    initHeaderShadow();
    initListing();
    initGallery();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
