/*
 * Linkfelder (data-link): beim Verlassen wie auf dem Server ergaenzen (www.verein.ch -> https://www.verein.ch,
 * name@verein.ch -> mailto:...) und vor dem Absenden pruefen. So geht bei einem Tippfehler nichts verloren
 * (gewaehlte Fotos bleiben im Formular).
 */
export const LINK = /^(https?:\/\/[^\s<>"]+|mailto:[^\s<>"@]+@[^\s<>"]+|\/(?!\/)[a-z0-9/_\-.~%?=&#]*)$/i;
export const LINK_FEHLER = 'Bitte eine Webadresse (z. B. www.verein.ch), eine E-Mail-Adresse oder eine Seite dieser Webseite wie /infos angeben.';

export function linkNormalisieren(link) {
    link = (link || '').trim();
    if (!link || /^(https?:\/\/|mailto:|\/)/i.test(link)) return link;
    if (/^[^\s@/]+@[^\s@/]+\.[a-z]{2,}$/i.test(link)) return 'mailto:' + link;
    if (/^(www\.)?[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}(:\d+)?([/?#]\S*)?$/i.test(link)) return 'https://' + link;
    return link;
}

function melden(feld, text) {
    let p = feld.parentElement.querySelector('[data-link-fehler]');
    if (!text) { p?.remove(); return; }
    if (!p) {
        p = document.createElement('p');
        p.dataset.linkFehler = '';
        p.className = 'mt-1 text-xs font-bold text-rot';
        feld.insertAdjacentElement('afterend', p);
    }
    p.textContent = text;
}

document.addEventListener('focusout', (e) => {
    const feld = e.target;
    if (!(feld instanceof HTMLInputElement) || !('link' in feld.dataset)) return;
    const neu = linkNormalisieren(feld.value);
    if (neu !== feld.value) {
        feld.value = neu;
        feld.dispatchEvent(new Event('input', { bubbles: true }));
    }
    melden(feld, neu && !LINK.test(neu) ? LINK_FEHLER : '');
});

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    const falsch = [...form.querySelectorAll('input[data-link]')].filter((f) => {
        f.value = linkNormalisieren(f.value);
        const schlecht = f.value !== '' && !LINK.test(f.value);
        melden(f, schlecht ? LINK_FEHLER : '');
        return schlecht;
    });
    if (falsch.length) {
        e.preventDefault();
        e.stopImmediatePropagation();
        falsch[0].focus();
    }
}, true);
