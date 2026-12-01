/*
 * Fotos vor dem Hochladen im Browser verkleinern (Handyfotos haben oft 4 bis 8 MB).
 * Gilt fuer Dateifelder mit data-verkleinern. Lange Seite hoechstens 2000 px, JPEG bzw. WebP (Transparenz bleibt).
 * Danach prueft dateigrenze.js wie gewohnt. Absenden wartet, bis alles verkleinert ist, und prueft die Gesamtgroesse.
 */
const MAX = 2000;
const offen = new WeakMap(); // Formular -> laufende Verkleinerungen

async function verkleinern(datei) {
    if (!/^image\/(jpeg|png|webp)$/.test(datei.type)) return datei;
    let bild;
    try {
        bild = await createImageBitmap(datei, { imageOrientation: 'from-image' });
    } catch (e) {
        return datei;
    }
    const faktor = Math.min(1, MAX / Math.max(bild.width, bild.height));
    if (faktor === 1 && datei.size < 1.5 * 1048576) return datei;
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bild.width * faktor);
    canvas.height = Math.round(bild.height * faktor);
    canvas.getContext('2d').drawImage(bild, 0, 0, canvas.width, canvas.height);
    const typ = datei.type === 'image/jpeg' ? 'image/jpeg' : 'image/webp';
    // Qualitaet schrittweise senken, bis das Foto sicher unter 1,5 MB liegt (normale Fotos schaffen das sofort)
    let blob = null;
    for (const q of [0.85, 0.75, 0.62, 0.5]) {
        blob = await new Promise((ok) => canvas.toBlob(ok, typ, q));
        if (!blob || blob.size < 1.5 * 1048576) break;
    }
    if (!blob || blob.size >= datei.size) return datei;
    const endung = blob.type === 'image/jpeg' ? 'jpg' : blob.type === 'image/webp' ? 'webp' : 'png';
    return new File([blob], datei.name.replace(/\.[^.]+$/, '') + '.' + endung, { type: blob.type, lastModified: Date.now() });
}

document.addEventListener('change', (e) => {
    const feld = e.target;
    if (!(feld instanceof HTMLInputElement) || feld.type !== 'file' || !('verkleinern' in feld.dataset)) return;
    if (feld.dataset.verkleinert === '1') {
        delete feld.dataset.verkleinert;
        return;
    }
    if (!feld.files.length) return;
    // Erst verkleinern, dann das Ereignis neu ausloesen (Vorschau, Groessenpruefung)
    e.stopImmediatePropagation();
    const form = feld.form;
    let hinweis = feld.parentElement.querySelector('[data-verkleinern-hinweis]');
    if (!hinweis) {
        hinweis = document.createElement('p');
        hinweis.dataset.verkleinernHinweis = '';
        hinweis.className = 'mt-1 text-xs text-beton';
        feld.insertAdjacentElement('afterend', hinweis);
    }
    hinweis.textContent = feld.files.length > 1 ? 'Fotos werden verkleinert ...' : 'Foto wird verkleinert ...';
    const arbeit = Promise.all([...feld.files].map(verkleinern)).then((dateien) => {
        const dt = new DataTransfer();
        dateien.forEach((d) => dt.items.add(d));
        feld.files = dt.files;
        hinweis.remove();
        feld.dataset.verkleinert = '1';
        feld.dispatchEvent(new Event('change', { bubbles: true }));
    });
    if (form) {
        const liste = offen.get(form) || new Set();
        liste.add(arbeit);
        offen.set(form, liste);
        arbeit.finally(() => liste.delete(arbeit));
    }
}, true);

document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    const liste = offen.get(form);
    if (liste && liste.size) {
        // Warten, bis alle Fotos verkleinert sind, dann erneut absenden
        e.preventDefault();
        e.stopImmediatePropagation();
        const knopf = e.submitter;
        await Promise.all([...liste]);
        form.requestSubmit(knopf || undefined);
        return;
    }
    const max = Number(form.dataset.maxTotalMb || 0);
    if (!max) return;
    const summe = [...form.querySelectorAll('input[type=file]')].reduce((s, f) => s + [...f.files].reduce((t, d) => t + d.size, 0), 0);
    if (summe > max * 1048576 * 0.95) {
        e.preventDefault();
        e.stopImmediatePropagation();
        alert(`Zusammen sind die gewählten Dateien grösser als ${max} MB. Bitte zuerst einen Teil speichern und den Rest danach hochladen.`);
    }
}, true);
