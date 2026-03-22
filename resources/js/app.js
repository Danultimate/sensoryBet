import './bootstrap';

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

// Simple theme helper
const applyTheme = (theme) => {
    const value = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.dataset.theme = value;

    if (window.Chart) {
        const isDark = value === 'dark';
        Chart.defaults.color = isDark ? '#e5e7eb' : '#0f172a';
        Chart.defaults.borderColor = isDark ? 'rgba(226, 232, 240, 0.2)' : 'rgba(15, 23, 42, 0.15)';
        Chart.defaults.backgroundColor = isDark ? 'rgba(255, 255, 255, 0.06)' : 'rgba(15, 23, 42, 0.06)';
        Chart.defaults.plugins.legend.labels.color = isDark ? '#e5e7eb' : '#0f172a';
    }
};

window.__theme = {
    get() {
        return localStorage.getItem('theme') ?? 'dark';
    },
    set(theme) {
        const value = theme === 'dark' ? 'dark' : 'light';
        localStorage.setItem('theme', value);
        applyTheme(value);
    },
};

applyTheme(window.__theme.get());

Alpine.start();
