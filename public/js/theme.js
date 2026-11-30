/**
 * Theme Management System
 * Handles dark/light mode switching and persistence.
 */
(function () {
    // Migrate to dark theme if first time running updated theme
    if (!localStorage.getItem('crm-theme-version-2')) {
        localStorage.setItem('crm-theme', 'dark');
        localStorage.setItem('crm-theme-version-2', 'true');
    }

    // 1. Initial theme application (defaults to 'dark' for sleek Black & White theme)
    const savedTheme = localStorage.getItem('crm-theme') || 'dark';
    document.documentElement.setAttribute('data-theme', savedTheme);

    // 2. Initialize interactive elements when DOM is ready
    document.addEventListener('DOMContentLoaded', function () {
        const toggleBtn = document.getElementById('darkModeToggle');
        const toggleIcon = document.getElementById('darkModeIcon');

        if (!toggleBtn) return;

        /**
         * Applies the specified theme and updates local storage/UI.
         * @param {string} theme - 'light' or 'dark'
         */
        function applyTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('crm-theme', theme);
            
            if (toggleIcon) {
                toggleIcon.className = theme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
            }
        }

        // Synchronize icon state with current theme
        const currentTheme = localStorage.getItem('crm-theme') || 'dark';
        applyTheme(currentTheme);

        // Toggle event listener
        toggleBtn.addEventListener('click', function () {
            const nextTheme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            applyTheme(nextTheme);
        });
    });
})();
