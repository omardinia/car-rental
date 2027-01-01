/**
 * Theme Switcher – Light / Dark Mode
 * Toggles the 'dark-mode' class on <body> and saves preference to localStorage.
 */
(function () {
    'use strict';

    const THEME_KEY = 'car-rental-theme';
    const DARK_CLASS = 'dark-mode';

    /**
     * Apply the given theme by adding/removing the class on <body>.
     * @param {string} theme - 'dark' or 'light'
     */
    function applyTheme(theme) {
        if (theme === 'dark') {
            document.body.classList.add(DARK_CLASS);
        } else {
            document.body.classList.remove(DARK_CLASS);
        }
    }

    /**
     * Read the saved preference, apply it, and attach click handler to the toggle button.
     */
    function init() {
        // 1. Apply saved or default theme
        const saved = localStorage.getItem(THEME_KEY) || 'light';
        applyTheme(saved);

        // 2. Get the toggle button
        const btn = document.getElementById('theme-toggle');
        if (!btn) return;

        // 3. Handle clicks
        btn.addEventListener('click', function () {
            const isDark = document.body.classList.contains(DARK_CLASS);
            const next = isDark ? 'light' : 'dark';
            applyTheme(next);
            localStorage.setItem(THEME_KEY, next);
        });
    }

    // Run on load
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();