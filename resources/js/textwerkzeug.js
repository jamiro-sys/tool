/* Webseiten-Editor: Link, Knopf, Zwischentitel und Aufzaehlung an der Cursorstelle einfuegen (Textformat) */
export const textWerkzeug = (ziel) => ({
    ziel, offen: false, art: 'link', text: '', link: '', fehler: '',
    feld() { return document.getElementById(this.ziel); },
    dialog(art) {
        const f = this.feld();
        this.art = art; this.fehler = ''; this.link = '';
        this.text = f ? f.value.substring(f.selectionStart, f.selectionEnd).trim() : '';
        this.offen = true;
        this.$nextTick(() => (this.text ? this.$el.querySelector('[list]') : this.$refs.text)?.focus());
    },
    setzen(einfuegen, ganzeZeile) {
        const f = this.feld(); if (!f) return;
        let von = f.selectionStart, bis = f.selectionEnd;
        if (ganzeZeile) {
            const vor = f.value.substring(0, von);
            if (vor && !vor.endsWith('\n')) einfuegen = '\n' + einfuegen;
            if (f.value.substring(bis) && !f.value.substring(bis).startsWith('\n')) einfuegen = einfuegen + '\n';
        }
        f.setRangeText(einfuegen, von, bis, 'end');
        f.dispatchEvent(new Event('input', { bubbles: true }));
        f.focus();
    },
    einfuegen() {
        const link = this.link.trim(), text = (this.text.trim() || link).replace(/[\[\]]/g, '');
        if (!/^(https?:\/\/\S+|mailto:\S+@\S+|\/[a-z0-9\/_-]*)$/i.test(link)) {
            this.fehler = 'Die Adresse muss mit https://, mailto: oder / beginnen.'; return;
        }
        const md = '[' + text + '](' + link + ')';
        this.setzen(this.art === 'knopf' ? '> ' + md : md, this.art === 'knopf');
        this.offen = false;
    },
    zeile(zeichen, beispiel) {
        const f = this.feld(); if (!f) return;
        const auswahl = f.value.substring(f.selectionStart, f.selectionEnd);
        const inhalt = auswahl ? auswahl.split('\n').map((z) => zeichen + z.replace(/^(## |- )/, '')).join('\n') : zeichen + beispiel;
        this.setzen(inhalt, true);
    },
});
