(function () {
    'use strict';

    const THEME_KEY = 'carrental-theme';
    const DARK_CLASS = 'dark-mode';

    // Apply saved theme
    const saved = localStorage.getItem(THEME_KEY) || 'light';
    if (saved === 'dark') {
        document.body.classList.add(DARK_CLASS);
    }

    // Toggle on button click
    const btn = document.getElementById('theme-toggle');
    if (btn) {
        btn.addEventListener('click', function () {
            document.body.classList.toggle(DARK_CLASS);
            const isDark = document.body.classList.contains(DARK_CLASS);
            localStorage.setItem(THEME_KEY, isDark ? 'dark' : 'light');
        });
    }
})();