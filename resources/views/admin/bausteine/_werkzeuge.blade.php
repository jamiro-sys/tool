{{-- Werkzeugleiste ueber formatierten Texten: fuegt die Textformat-Zeichen an der Cursorstelle ein --}}
<div class="mb-1 flex flex-wrap items-center gap-1" x-data="textWerkzeug(@js($ziel))" data-werkzeuge>
    <button type="button" class="knopf-rahmen knopf-klein px-2" x-on:click="dialog('link')" title="Link einfügen"><x-icon name="link" class="h-4 w-4" /> Link</button>
    <button type="button" class="knopf-rahmen knopf-klein px-2" x-on:click="dialog('knopf')" title="Knopf einfügen">Knopf</button>
    <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="zeile('## ', 'Zwischentitel')" title="Zwischentitel">Zwischentitel</button>
    <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="zeile('- ', 'Punkt')" title="Aufzählung">Aufzählung</button>
    <div x-show="offen" x-cloak x-collapse class="mt-1 grid w-full gap-2 border border-nacht/15 bg-kreide p-3 sm:grid-cols-[1fr_1.4fr_auto]" x-on:keydown.enter.prevent="einfuegen()" x-on:keydown.escape.stop="offen = false">
        <div><label class="feld-label" :for="ziel + '_wt'">Text</label><input :id="ziel + '_wt'" x-ref="text" x-model="text" class="feld" maxlength="80" :placeholder="art === 'knopf' ? 'z.B. Jetzt anmelden' : 'z.B. Reglement'"></div>
        <div><label class="feld-label" :for="ziel + '_wl'">Adresse</label><input :id="ziel + '_wl'" x-model="link" class="feld" maxlength="300" placeholder="https://, mailto: oder eine Seite wählen" list="webseite-links"></div>
        <div class="flex items-end gap-1">
            <button type="button" class="knopf-rot knopf-klein" x-on:click="einfuegen()" x-text="art === 'knopf' ? 'Knopf einfügen' : 'Link einfügen'"></button>
            <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="offen = false" aria-label="Abbrechen"><x-icon name="x" class="h-4 w-4" /></button>
        </div>
        <p x-show="fehler" x-text="fehler" class="text-xs text-rot sm:col-span-3"></p>
    </div>
</div>
