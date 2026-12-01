/* Tiptap-Editor fuer die Texte der Webseite. Wird erst geladen, wenn ein Editor auf der Seite steht. */
import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Link from '@tiptap/extension-link';
import { TextStyleKit } from '@tiptap/extension-text-style';
import TextAlign from '@tiptap/extension-text-align';
import { TableKit } from '@tiptap/extension-table';

// Gleiche Regel wie App\Support\Textformat::LINK_MUSTER
export const LINK = /^(https?:\/\/[^\s<>"]+|mailto:[^\s<>"@]+@[^\s<>"]+|\/(?!\/)[a-z0-9/_\-.~%?=&#]*)$/i;

/* Link mit Klasse, damit ein Link auch als Knopf erscheinen kann */
const KnopfLink = Link.extend({
    addAttributes() {
        return {
            ...this.parent?.(),
            class: { default: null, parseHTML: (el) => el.getAttribute('class'), renderHTML: (a) => (a.class ? { class: a.class } : {}) },
        };
    },
});

/*
 * Text aus Word: Aufzaehlungen sind dort Absaetze mit einem Zeichen davor (mso-list). Daraus echte Listen machen,
 * Word-Zusatzangaben entfernen. Groessen in pt und Farbnamen nimmt der Server an (Textformat::stil).
 */
function wordAufraeumen(html) {
    if (!/mso-|MsoList|urn:schemas-microsoft-com/i.test(html)) return html;
    const doc = new DOMParser().parseFromString(html, 'text/html');
    doc.querySelectorAll('o\\:p, style, meta, link, xml').forEach((n) => n.remove());
    const istListe = (p) => p && p.tagName === 'P' && (/MsoListParagraph/i.test(p.className) || /mso-list:\s*l\d/i.test(p.getAttribute('style') || ''));
    doc.querySelectorAll('p').forEach((p) => {
        if (!istListe(p) || !p.isConnected) return;
        const ersterText = (p.querySelector('[style*="mso-list:Ignore"], [style*="mso-list: Ignore"]')?.textContent || '').trim();
        const nummeriert = /^[0-9a-zA-Z]{1,3}[.)]$/.test(ersterText);
        const liste = doc.createElement(nummeriert ? 'ol' : 'ul');
        p.before(liste);
        let n = p;
        while (istListe(n)) {
            const weiter = n.nextElementSibling;
            n.querySelectorAll('[style*="mso-list:Ignore"], [style*="mso-list: Ignore"]').forEach((x) => x.remove());
            const li = doc.createElement('li');
            li.innerHTML = n.innerHTML.replace(/^(\s|&nbsp;|\u00a0)+/, '');
            liste.append(li);
            n.remove();
            n = weiter;
        }
    });
    return doc.body.innerHTML;
}

export function neuerEditor(element, inhalt, beiAenderung) {
    return new Editor({
        element,
        content: inhalt || '',
        extensions: [
            StarterKit.configure({ heading: { levels: [2, 3, 4] }, code: false, codeBlock: false, link: false }),
            KnopfLink.configure({ openOnClick: false, autolink: true, linkOnPaste: true, HTMLAttributes: { target: null, rel: null }, isAllowedUri: (url) => LINK.test(url) }),
            TextStyleKit.configure({ fontFamily: false }),
            TextAlign.configure({ types: ['heading', 'paragraph'] }),
            TableKit.configure({ table: { resizable: false } }),
        ],
        editorProps: { attributes: { class: 'webtext texteditor-text', spellcheck: 'true' }, transformPastedHTML: wordAufraeumen },
        onUpdate: () => beiAenderung('inhalt'),
        onSelectionUpdate: () => beiAenderung('auswahl'),
        onTransaction: () => beiAenderung('auswahl'),
    });
}
