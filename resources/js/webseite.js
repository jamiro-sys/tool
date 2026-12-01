/* Oeffentliche Turnierwebseite: Alpine fuer Handy-Menue, Bildergalerie und Countdown, kein Service Worker */
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import { textWerkzeug } from './textwerkzeug';
import './dateigrenze';

/* Grossansicht der Galerie: Pfeiltasten, Esc, Wischen */
Alpine.data('galerie', (bilder) => ({
    bilder,
    offen: false,
    index: 0,
    startX: null,
    aktuell() {
        return this.bilder[this.index] || { url: '', text: '' };
    },
    oeffnen(i) {
        this.index = i;
        this.offen = true;
        document.documentElement.style.overflow = 'hidden';
    },
    schliessen() {
        this.offen = false;
        document.documentElement.style.overflow = '';
    },
    weiter() {
        this.index = (this.index + 1) % this.bilder.length;
    },
    zurueck() {
        this.index = (this.index - 1 + this.bilder.length) % this.bilder.length;
    },
    taste(e) {
        if (!this.offen) return;
        if (e.key === 'ArrowRight') this.weiter();
        else if (e.key === 'ArrowLeft') this.zurueck();
        else if (e.key === 'Escape') this.schliessen();
    },
    wischStart(e) {
        this.startX = e.changedTouches[0].clientX;
    },
    wischEnde(e) {
        if (this.startX === null) return;
        const dx = e.changedTouches[0].clientX - this.startX;
        this.startX = null;
        if (Math.abs(dx) > 40) (dx < 0 ? this.weiter() : this.zurueck());
    },
}));

/* Countdown bis zu einer Zeit (ISO) */
Alpine.data('countdown', (ziel) => ({
    ende: new Date(ziel).getTime(),
    tage: 0,
    stunden: 0,
    minuten: 0,
    sekunden: 0,
    init() {
        this.rechnen();
        this.uhr = setInterval(() => this.rechnen(), 1000);
    },
    destroy() {
        clearInterval(this.uhr);
    },
    rechnen() {
        const rest = Math.max(0, Math.floor((this.ende - Date.now()) / 1000));
        this.tage = Math.floor(rest / 86400);
        this.stunden = Math.floor((rest % 86400) / 3600);
        this.minuten = Math.floor((rest % 3600) / 60);
        this.sekunden = rest % 60;
    },
}));

Alpine.plugin(collapse);
// Nur im Gestalten-Modus fuer Admins gebraucht
Alpine.data('textWerkzeug', textWerkzeug);
window.Alpine = Alpine;
Alpine.start();
