/*
 * Theme toggle of the example: follows the system preference until the visitor
 * picks one explicitly, then remembers it in localStorage.
 */
(() => {
    'use strict';

    const STORAGE_KEY = 'php-auth-theme';
    const root = document.documentElement;
    const toggle = document.querySelector('[data-theme-toggle]');

    const stored = () => {
        try {
            return window.localStorage.getItem(STORAGE_KEY);
        } catch (error) {
            return null;
        }
    };

    const remember = (theme) => {
        try {
            window.localStorage.setItem(STORAGE_KEY, theme);
        } catch (error) {
            // Storage can be unavailable in private modes: the theme still
            // applies for this page load.
        }
    };

    const preferred = () => (
        window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
    );

    const current = () => {
        const theme = root.dataset.theme ?? stored();

        return theme === 'light' || theme === 'dark' ? theme : preferred();
    };

    const apply = (theme) => {
        root.dataset.theme = theme;

        if (toggle !== null) {
            toggle.textContent = theme === 'dark' ? '☀' : '☾';
            toggle.setAttribute(
                'aria-label',
                theme === 'dark' ? 'Activar el tema claro' : 'Activar el tema oscuro',
            );
        }
    };

    const initial = stored();

    if (initial === 'light' || initial === 'dark') {
        apply(initial);
    } else {
        apply(preferred());
    }

    if (toggle === null) {
        return;
    }

    toggle.addEventListener('click', () => {
        const next = current() === 'dark' ? 'light' : 'dark';

        apply(next);
        remember(next);
    });

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (stored() === null) {
            apply(preferred());
        }
    });
})();
