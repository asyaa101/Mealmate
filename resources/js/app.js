import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { createIcons, LayoutDashboard, BookOpen, Search, CalendarDays, ShoppingCart, Wallet, Package, Heart, Activity, User, Shield } from 'lucide';

window.Alpine = Alpine;
Alpine.start();

createIcons({ icons: { LayoutDashboard, BookOpen, Search, CalendarDays, ShoppingCart, Wallet, Package, Heart, Activity, User, Shield } });

// <canvas data-chart='{"type":"bar","data":{...}}'>
document.querySelectorAll('canvas[data-chart]').forEach((el) => new Chart(el, JSON.parse(el.dataset.chart)));

// Konfirmasi sebelum menghapus.
document.addEventListener('submit', (e) => {
    const message = e.target.dataset.confirm;
    if (message && !window.confirm(message)) e.preventDefault();
});
