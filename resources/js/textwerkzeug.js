/* Webseiten-Editor: Link, Knopf, Zwischentitel und Aufzaehlung an der Cursorstelle einfuegen (Textformat) */

// Gleiche Regel wie App\Support\Textformat::LINK_MUSTER: https/http, mailto oder eine Seite dieser Webseite (auch #Anker, ?Parameter)
const LINK = /^(https?:\/\/[^\s<>"]+|mailto:[^\s<>"@]+@[^\s<>"]+|\/(?!\/)[a-z0-9/_\-.~%?=&#]*)$/i;

export const textWerkzeug = (ziel) => ({
    ziel, offen: false, art: 'link', text: '', link: '', fehler: '', benutzt: false, vorne: '', hinten: '',
    init() {
        // Erst wenn jemand ins Textfeld geklickt oder getippt hat, gilt die Cursorstelle; sonst wird hinten angehaengt
        const f = this.feld();
        if (f) ['focus', 'click', 'keyup', 'select'].forEach((e) => f.addEventListener(e, () => { this.benutzt = true; }));
    },
    feld() { return document.getElementById(this.ziel); },
    stelle() {
        const f = this.feld();
        if (!f) return [0, 0];
        return this.benutzt ? [f.selectionStart, f.selectionEnd] : [f.value.length, f.value.length];
    },
    dialog(art) {
        const f = this.feld();
        const [von, bis] = this.stelle();
        const auswahl = f ? f.value.substring(von, bis) : '';
        // Leerzeichen rund um die Markierung bleiben erhalten
        this.vorne = auswahl.match(/^\s*/)[0]; this.hinten = auswahl.match(/\s*$/)[0];
        this.art = art; this.fehler = ''; this.link = '';
        this.text = auswahl.trim();
        this.offen = true;
        this.$nextTick(() => (this.text ? this.$el.querySelector('[list]') : this.$refs.text)?.focus());
    },
    setzen(einfuegen, ganzeZeile) {
        const f = this.feld(); if (!f) return;
        const [von, bis] = this.stelle();
        if (ganzeZeile) {
            const vor = f.value.substring(0, von);
            if (vor && !vor.endsWith('\n')) einfuegen = '\n' + einfuegen;
            if (f.value.substring(bis) && !f.value.substring(bis).startsWith('\n')) einfuegen = einfuegen + '\n';
        } else {
            // Angehaengt ans Ende: mit Leerzeichen vom vorherigen Wort trennen
            if (!this.vorne && von > 0 && !/\s$/.test(f.value.substring(0, von))) einfuegen = ' ' + einfuegen;
        }
        f.setRangeText(einfuegen, von, bis, 'end');
        this.benutzt = true;
        f.dispatchEvent(new Event('input', { bubbles: true }));
        f.focus();
    },
    einfuegen() {
        const link = this.link.trim(), text = (this.text.trim() || link).replace(/[[\]]/g, '');
        if (!LINK.test(link)) {
            this.fehler = 'Die Adresse muss mit https:// oder http:// beginnen, mit mailto: oder mit einer Seite dieser Webseite wie /infos.'; return;
        }
        const md = '[' + text + '](' + link + ')';
        this.setzen(this.art === 'knopf' ? '> ' + md : this.vorne + md + this.hinten, this.art === 'knopf');
        this.offen = false;
    },
    zeile(zeichen, beispiel) {
        const f = this.feld(); if (!f) return;
        const [von, bis] = this.stelle();
        const auswahl = f.value.substring(von, bis);
        const inhalt = auswahl ? auswahl.split('\n').map((z) => zeichen + z.replace(/^(## |- )/, '')).join('\n') : zeichen + beispiel;
        this.setzen(inhalt, true);
    },
});
