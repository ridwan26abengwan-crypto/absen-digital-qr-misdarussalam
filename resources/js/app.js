import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { Html5Qrcode } from 'html5-qrcode';
import { createIcons, icons } from 'lucide';
import { initEntranceAnimations } from './motion';

window.Alpine = Alpine;
window.Chart = Chart;
window.Html5Qrcode = Html5Qrcode;
window.lucideRefresh = () => {
    createIcons({ icons });
};

document.addEventListener('DOMContentLoaded', () => {
    window.lucideRefresh();
    initEntranceAnimations();
});

Alpine.start();
