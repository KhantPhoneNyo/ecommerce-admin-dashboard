// js/theme.js

document.addEventListener('DOMContentLoaded', () => {
    // Get the checkbox element for the theme toggle
    const themeCheckbox = document.getElementById('checkbox');
    // Get the body element, where the 'dark-mode' class will be applied
    const body = document.body;

    // Function to set the theme based on the boolean 'isDarkMode'
    const setTheme = (isDarkMode) => {
        if (isDarkMode) {
            body.classList.add('dark-mode'); // Add dark-mode class to body
            themeCheckbox.checked = true;    // Ensure the checkbox is checked
        } else {
            body.classList.remove('dark-mode'); // Remove dark-mode class from body
            themeCheckbox.checked = false;   // Ensure the checkbox is unchecked
        }
        // Save the user's preference in localStorage
        localStorage.setItem('theme', isDarkMode ? 'dark' : 'light');
    };

    // 1. Check for a saved theme preference on page load
    const savedTheme = localStorage.getItem('theme');

    if (savedTheme === 'dark') {
        // If 'dark' was saved, apply dark mode
        setTheme(true);
    } else if (savedTheme === 'light') {
        // If 'light' was saved, apply light mode
        setTheme(false);
    } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        // 2. If no saved theme, check the user's system preference (e.g., OS dark mode setting)
        setTheme(true); // System prefers dark, so enable dark mode
    } else {
        // 3. If no saved theme and no system preference, default to light mode
        setTheme(false);
    }

    // Event Listener: Toggle theme when the checkbox state changes
    themeCheckbox.addEventListener('change', () => {
        // Call setTheme with the current checked state of the checkbox
        setTheme(themeCheckbox.checked);
    });
});