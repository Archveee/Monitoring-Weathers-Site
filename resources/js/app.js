import './bootstrap';
import Alpine from 'alpinejs';
import 'preline';
import Chart from 'chart.js/auto';
import dchDashboard from './dch-dashboard';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.data('dchDashboard', dchDashboard);

window.applyTheme = function (mode) {
    localStorage.setItem('stamet-theme', mode);
    const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = mode === 'dark' || (mode === 'system' && systemDark);
    document.documentElement.classList.toggle('dark', isDark);
    window.dispatchEvent(new CustomEvent('theme-changed', { detail: { mode, isDark } }));
};

window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    if ((localStorage.getItem('stamet-theme') || 'system') === 'system') {
        window.applyTheme('system');
    }
});

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    if (window.HSStaticMethods) {
        window.HSStaticMethods.autoInit();
    }
});