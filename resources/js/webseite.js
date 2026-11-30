/* Oeffentliche Turnierwebseite: nur Alpine fuer das Handy-Menue, kein Service Worker */
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

Alpine.plugin(collapse);
window.Alpine = Alpine;
Alpine.start();
