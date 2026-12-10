(() => {
    const storageKey = 'explore-majaku-theme';
    const root = document.documentElement;

    const applyTheme = (theme, persist = false) => {
        root.dataset.theme = theme;
        root.style.colorScheme = theme;

        const toggle = document.querySelector('[data-theme-toggle]');
        if (toggle) {
            toggle.setAttribute('aria-checked', String(theme === 'dark'));
            toggle.title = theme === 'dark' ? 'Mode gelap aktif' : 'Mode terang aktif';
        }

        if (persist) {
            try {
                localStorage.setItem(storageKey, theme);
            } catch (error) {
                console.warn('[Tema] Preferensi tema tidak dapat disimpan:', error);
            }
        }
    };

    try {
        applyTheme(localStorage.getItem(storageKey) === 'dark' ? 'dark' : 'light');
    } catch (error) {
        console.warn('[Tema] Preferensi tema tidak dapat dibaca:', error);
        applyTheme('light');
    }

    const bindToggle = () => {
        const toggle = document.querySelector('[data-theme-toggle]');
        if (!toggle) return;

        toggle.addEventListener('click', () => {
            applyTheme(root.dataset.theme === 'dark' ? 'light' : 'dark', true);
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindToggle, { once: true });
    } else {
        bindToggle();
    }

    window.addEventListener('storage', event => {
        if (event.key === storageKey) {
            applyTheme(event.newValue === 'dark' ? 'dark' : 'light');
        }
    });
})();
