/* Tiptap-Editor fuer die Texte der Webseite. Wird erst geladen, wenn ein Editor auf der Seite steht. */
import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Link from '@tiptap/extension-link';
import { TextStyleKit } from '@tiptap/extension-text-style';
import TextAlign from '@tiptap/extension-text-align';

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

export function neuerEditor(element, inhalt, beiAenderung) {
    return new Editor({
        element,
        content: inhalt || '',
        extensions: [
            StarterKit.configure({ heading: { levels: [2, 3, 4] }, code: false, codeBlock: false, link: false }),
            KnopfLink.configure({ openOnClick: false, autolink: true, linkOnPaste: true, HTMLAttributes: { target: null, rel: null }, isAllowedUri: (url) => LINK.test(url) }),
            TextStyleKit.configure({ fontFamily: false }),
            TextAlign.configure({ types: ['heading', 'paragraph'] }),
        ],
        editorProps: { attributes: { class: 'webtext texteditor-text', spellcheck: 'true' } },
        onUpdate: () => beiAenderung('inhalt'),
        onSelectionUpdate: () => beiAenderung('auswahl'),
        onTransaction: () => beiAenderung('auswahl'),
    });
}
