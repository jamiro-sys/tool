/*
 * Texteditor wie in Word: Text markieren, dann fett, Farbe, Groesse, Ausrichtung, Link usw.
 * Das Ergebnis landet als HTML in einem versteckten Feld; der Server bereinigt es (Textformat::bereinigen).
 * aendern: optionaler Rueckruf (z. B. Antwort in einer Liste).
 */
import { linkNormalisieren } from './linkpruefung';

let kern = null;
const laden = () => (kern ??= import('./editor-kern.js'));

export const FARBEN = [
    ['#B8161C', 'FCM-Rot'], ['#14213D', 'Nachtblau'], ['#F5D000', 'Linien-Gelb'], ['#5B6472', 'Betongrau'], ['#F6F5F0', 'Kreide'], ['#FFFFFF', 'Weiss'],
];

export function texteditor(start = '', aendern = null) {
    let editor = null; // ausserhalb von Alpine halten, sonst stoert der Proxy
    let LINK = null;
    return {
        bereit: false,
        z: { tabelle: false, block: 'p', fett: false, kursiv: false, unter: false, durch: false, liste: false, nummern: false, zitat: false, link: false, farbe: '', hg: '', groesse: '', zeile: '', ausrichtung: 'left' },
        linkOffen: false,
        linkArt: 'link',
        linkText: '',
        linkUrl: '',
        knopfStil: 'knopf-rot',
        fehler: '',
        farben: FARBEN,
        async init() {
            const m = await laden();
            LINK = m.LINK;
            editor = m.neuerEditor(this.$refs.flaeche, start, (art) => (art === 'inhalt' ? this.uebernehmen() : this.lesen()));
            this.bereit = true;
            this.lesen();
        },
        destroy() {
            editor?.destroy();
        },
        html() {
            return !editor || editor.isEmpty ? '' : editor.getHTML();
        },
        uebernehmen() {
            const h = this.html();
            if (this.$refs.feld) {
                this.$refs.feld.value = h;
                this.$refs.feld.dispatchEvent(new Event('input', { bubbles: true }));
            }
            if (aendern) aendern(h);
            this.lesen();
        },
        /* Von aussen gesetzt (z. B. Fragen umsortiert) */
        setze(h) {
            if (editor && (h || '') !== this.html()) editor.commands.setContent(h || '', { emitUpdate: false });
        },
        lesen() {
            if (!editor) return;
            const e = editor;
            const stil = e.getAttributes('textStyle');
            const block = [2, 3, 4].find((l) => e.isActive('heading', { level: l }));
            const ausrichtung = ['center', 'right', 'justify'].find((a) => e.isActive({ textAlign: a })) || 'left';
            this.z = {
                tabelle: e.isActive('table'),
                block: block ? String(block) : 'p', fett: e.isActive('bold'), kursiv: e.isActive('italic'), unter: e.isActive('underline'), durch: e.isActive('strike'),
                liste: e.isActive('bulletList'), nummern: e.isActive('orderedList'), zitat: e.isActive('blockquote'), link: e.isActive('link'),
                farbe: stil.color || '', hg: stil.backgroundColor || '', groesse: stil.fontSize || '', zeile: stil.lineHeight || '', ausrichtung,
            };
        },
        k() {
            return editor.chain().focus();
        },
        block(w) {
            w === 'p' ? this.k().setParagraph().run() : this.k().setHeading({ level: Number(w) }).run();
        },
        umschalten(was) {
            const c = this.k();
            ({ fett: () => c.toggleBold(), kursiv: () => c.toggleItalic(), unter: () => c.toggleUnderline(), durch: () => c.toggleStrike(),
                liste: () => c.toggleBulletList(), nummern: () => c.toggleOrderedList(), zitat: () => c.toggleBlockquote(), linie: () => c.setHorizontalRule(),
                weg: () => c.unsetAllMarks().clearNodes(), zurueck: () => c.undo(), vor: () => c.redo(),
                tabelle: () => c.insertTable({ rows: 3, cols: 3, withHeaderRow: true }), zeilePlus: () => c.addRowAfter(), spaltePlus: () => c.addColumnAfter(),
                zeileWeg: () => c.deleteRow(), spalteWeg: () => c.deleteColumn(), tabelleWeg: () => c.deleteTable(), kopfzeile: () => c.toggleHeaderRow() })[was]().run();
        },
        farbe(f) {
            f ? this.k().setColor(f).run() : this.k().unsetColor().run();
        },
        hintergrund(f) {
            f ? this.k().setBackgroundColor(f).run() : this.k().unsetBackgroundColor().run();
        },
        groesse(g) {
            g ? this.k().setFontSize(g).run() : this.k().unsetFontSize().run();
        },
        zeile(z) {
            z ? this.k().setLineHeight(z).run() : this.k().unsetLineHeight().run();
        },
        ausrichten(a) {
            this.k().setTextAlign(a).run();
        },
        linkDialog(art) {
            const { from, to } = editor.state.selection;
            this.linkArt = art;
            this.linkText = editor.state.doc.textBetween(from, to, ' ');
            const a = editor.getAttributes('link');
            this.linkUrl = a.href || '';
            this.knopfStil = a.class || 'knopf-rot';
            this.fehler = '';
            this.linkOffen = true;
            this.$nextTick(() => this.$refs.linkUrl?.focus());
        },
        linkEinfuegen() {
            const url = linkNormalisieren(this.linkUrl);
            this.linkUrl = url;
            if (!LINK.test(url)) {
                this.fehler = 'Bitte eine Webadresse (z. B. www.verein.ch), eine E-Mail-Adresse oder eine Seite dieser Webseite wie /infos angeben.';
                return;
            }
            const attrs = { href: url, class: this.linkArt === 'knopf' ? this.knopfStil : null };
            const text = this.linkText.trim() || url;
            const leer = editor.state.selection.empty;
            if (this.linkArt === 'knopf') {
                // Knopf steht in einer eigenen Zeile
                if (!leer) this.k().deleteSelection().run();
                this.k().insertContent([{ type: 'paragraph', content: [{ type: 'text', text, marks: [{ type: 'link', attrs }] }] }]).run();
            } else if (leer && !editor.isActive('link')) {
                this.k().insertContent({ type: 'text', text, marks: [{ type: 'link', attrs }] }).run();
            } else {
                this.k().extendMarkRange('link').setLink(attrs).run();
            }
            this.linkOffen = false;
        },
        linkEntfernen() {
            this.k().extendMarkRange('link').unsetLink().run();
            this.linkOffen = false;
        },
    };
}
