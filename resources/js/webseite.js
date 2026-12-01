/* Oeffentliche Turnierwebseite: Alpine fuer Handy-Menue, Bildergalerie und Countdown, kein Service Worker */
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import { texteditor } from './texteditor';
import './linkpruefung';
import './bildverkleinern';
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

/* Karussell in der Galerie: Pfeile, Vorschaubilder, Wischen, auf Wunsch automatisch (pausiert bei Maus, Fokus und Grossansicht) */
Alpine.data('karussell', (anzahl, auto) => ({
    pos: 0,
    anzahl,
    pause: false,
    x: null,
    init() {
        const ruhig = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (auto && anzahl > 1 && !ruhig) {
            this.uhr = setInterval(() => {
                if (!this.pause && !this.offen && !document.hidden) this.kGehe(this.pos + 1);
            }, 5000);
        }
    },
    destroy() {
        clearInterval(this.uhr);
    },
    kGehe(i) {
        this.pos = (i + this.anzahl) % this.anzahl;
        const leiste = this.$refs.daumen;
        const d = leiste?.children[this.pos];
        if (leiste && d) leiste.scrollTo({ left: d.offsetLeft - leiste.offsetLeft - (leiste.clientWidth - d.clientWidth) / 2, behavior: 'smooth' });
    },
    kStart(e) {
        this.x = e.changedTouches[0].clientX;
    },
    kEnde(e) {
        if (this.x === null) return;
        const dx = e.changedTouches[0].clientX - this.x;
        this.x = null;
        if (Math.abs(dx) > 40) this.kGehe(this.pos + (dx < 0 ? 1 : -1));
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
Alpine.data('texteditor', texteditor);
window.Alpine = Alpine;
Alpine.start();
