/* Vor dem Hochladen pruefen, was der Server annimmt (Anzahl, Groesse je Datei, Gesamtgroesse).
   Sonst verwirft PHP ueberzaehlige Dateien still oder das ganze Formular geht verloren. */
document.addEventListener('change', (e) => {
    const feld = e.target;
    if (!(feld instanceof HTMLInputElement) || feld.type !== 'file' || !feld.dataset.maxAnzahl) return;
    const max = Number(feld.dataset.maxAnzahl), mb = Number(feld.dataset.maxMb), total = Number(feld.dataset.maxTotalMb);
    const dateien = [...feld.files];
    let fehler = '';
    if (dateien.length > max) {
        fehler = `Bitte höchstens ${max} Dateien auf einmal wählen (gewählt: ${dateien.length}). Den Rest in einem zweiten Durchgang hochladen.`;
    } else if (dateien.some((d) => d.size > mb * 1048576)) {
        fehler = `${dateien.filter((d) => d.size > mb * 1048576).map((d) => d.name).join(', ')}: grösser als ${mb} MB. Bitte verkleinern.`;
    } else if (total && dateien.reduce((s, d) => s + d.size, 0) > total * 1048576 * 0.95) {
        fehler = `Zusammen grösser als ${total} MB. Bitte weniger Dateien auf einmal hochladen.`;
    }
    let hinweis = feld.parentElement.querySelector('[data-grenze-fehler]');
    if (fehler) {
        feld.value = '';
        if (!hinweis) {
            hinweis = document.createElement('p');
            hinweis.dataset.grenzeFehler = '';
            hinweis.className = 'mt-1 text-xs font-bold text-rot';
            feld.insertAdjacentElement('afterend', hinweis);
        }
        hinweis.textContent = fehler;
    } else if (hinweis) {
        hinweis.remove();
    }
});
