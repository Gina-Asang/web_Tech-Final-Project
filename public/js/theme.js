// Apply a saved theme before styles render, then keep every toggle in sync.
(function () {
    const storageKey = 'skillconnect-theme';
    const root = document.documentElement;
    let activeTheme = 'light';

    try {
        activeTheme = localStorage.getItem(storageKey) === 'dark' ? 'dark' : 'light';
    } catch (error) {
        // Storage can be disabled by browser privacy settings; light mode remains usable.
        activeTheme = 'light';
    }

    function applyTheme(theme, savePreference) {
        activeTheme = theme === 'dark' ? 'dark' : 'light';
        root.dataset.theme = activeTheme;
        root.dataset.bsTheme = activeTheme;
        root.style.colorScheme = activeTheme;

        document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
            const nextTheme = activeTheme === 'light' ? 'dark' : 'light';
            const accessibleLabel = 'Switch to ' + nextTheme + ' mode';
            const icon = button.querySelector('[data-theme-icon]');
            const label = button.querySelector('[data-theme-label]');

            button.setAttribute('aria-label', accessibleLabel);
            button.setAttribute('title', accessibleLabel);

            if (icon) {
                icon.className = activeTheme === 'light'
                    ? 'bi bi-sun-fill'
                    : 'bi bi-moon-stars-fill';
            }

            if (label) {
                label.textContent = accessibleLabel;
            }
        });

        if (savePreference) {
            try {
                localStorage.setItem(storageKey, activeTheme);
            } catch (error) {
                // The selected theme still applies for this page even if saving is blocked.
            }
        }
    }

    // This script is loaded in the document head, so saved theme styling starts
    // before page content becomes visible and avoids a light-to-dark flash.
    applyTheme(activeTheme, false);

    document.addEventListener('DOMContentLoaded', function () {
        applyTheme(activeTheme, false);

        document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                applyTheme(activeTheme === 'light' ? 'dark' : 'light', true);
            });
        });
    });
})();
