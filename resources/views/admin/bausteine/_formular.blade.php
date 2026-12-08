{{-- Felder je Baustein-Typ. $b = Baustein, $alt = dieser Baustein wurde gerade mit Fehlern gesendet --}}
@php $format = 'Text markieren und oben formatieren: Grösse, Farbe, fett, Ausrichtung, Link oder Knopf.'; $p = ['b' => $b, 'alt' => $alt]; @endphp
<div class="grid gap-4 sm:grid-cols-2">
@switch($b->typ)
    @case('titel')
        @include('admin.bausteine._feld', $p + ['k' => 'ueber', 'label' => 'Überzeile (rot)', 'max' => 60, 'platzhalter' => 'z.B. FC Münsterlingen'])
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel', 'art' => 'textarea', 'zeilen' => 2, 'max' => 120, 'hilfe' => 'Leer = Name der Seite. Neue Zeile = Zeilenumbruch.'])
        @include('admin.bausteine._feld', $p + ['k' => 'text', 'label' => 'Einleitung', 'art' => 'textarea', 'zeilen' => 4, 'max' => 3000, 'hilfe' => $format, 'editor' => true, 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._haken', $p + ['k' => 'gross', 'label' => 'Besonders grosser Titel (Startseite)'])
        @break

    @case('text')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Zwischentitel (freiwillig)', 'max' => 120, 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'text', 'label' => 'Text', 'art' => 'textarea', 'zeilen' => 10, 'max' => 20000, 'hilfe' => $format, 'editor' => true, 'klasse' => 'sm:col-span-2',
            'platzhalter' => "## Wann und wo\nSamstag, 9. Januar, Turnhalle ...\n\n- Kategorie 1\n- Kategorie 2\n\n> [Jetzt anmelden](https://...)"])
        @include('admin.bausteine._haken', $p + ['k' => 'akzent', 'label' => 'Roter Rand links'])
        @break

    @case('bild')
        @include('admin.bausteine._bild', $p + ['klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'name', 'label' => 'Unter dem Bild, fett (freiwillig)', 'max' => 120, 'platzhalter' => 'z.B. Name oder Titel'])
        @include('admin.bausteine._feld', $p + ['k' => 'text', 'label' => 'Unter dem Bild, darunter (freiwillig)', 'max' => 300, 'platzhalter' => 'z.B. Funktion oder Bildunterschrift'])
        @include('admin.bausteine._feld', $p + ['k' => 'alt', 'label' => 'Beschreibung für Screenreader', 'max' => 200, 'hilfe' => 'Was ist zu sehen? Leer = Text unter dem Bild.'])
        @include('admin.bausteine._wahl', $p + ['k' => 'breite', 'label' => 'Grösse', 'optionen' => ['voll' => 'Ganze Bildschirmbreite (zugeschnitten)', 'breit' => 'Breit', 'schmal' => 'Schmal, ganzes Bild']])
        @include('admin.bausteine._feld', $p + ['k' => 'link', 'label' => 'Link beim Antippen (freiwillig)', 'max' => 300, 'platzhalter' => 'z.B. www.verein.ch, E-Mail oder eine Seite wählen', 'liste' => true])
        @break

    @case('galerie')
        <div class="contents" x-data="{ w: {anzeige: @js((string) ($alt ? old('daten.anzeige', $b->wert('anzeige')) : $b->wert('anzeige')))} }" x-on:change="const m = ($event.target.name || '').match(/^daten\[(\w+)\]$/); if (m && m[1] in w) w[m[1]] = $event.target.value">
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel (freiwillig)', 'max' => 120])
        @include('admin.bausteine._wahl', $p + ['k' => 'anzeige', 'label' => 'Darstellung', 'optionen' => ['raster' => 'Raster (gleich grosse Vorschaubilder)', 'mosaik' => 'Mosaik (ganze Bilder, hoch und quer gemischt)', 'karussell' => 'Karussell (ein grosses Bild, wischen)']])
        @include('admin.bausteine._wahl', $p + ['k' => 'spalten', 'label' => 'Bilder pro Zeile am PC', 'optionen' => [2 => '2', 3 => '3', 4 => '4', 5 => '5', 6 => '6'], 'hilfe' => 'Beim Mosaik ungefähr, je nach Hoch- und Querformat. Beim Karussell: Grösse der Vorschaubilder.'])
        <div class="contents" x-show="w.anzeige !== 'karussell'">
        @include('admin.bausteine._wahl', $p + ['k' => 'spalten_handy', 'label' => 'Bilder pro Zeile am Handy', 'optionen' => [1 => '1', 2 => '2', 3 => '3']])
        @include('admin.bausteine._wahl', $p + ['k' => 'beschriftung', 'label' => 'Beschriftung', 'optionen' => ['unter' => 'Unter jedem Bild (z.B. Name und Funktion)', 'gross' => 'Nur in der Grossansicht']])
        </div>
        <div class="contents" x-show="w.anzeige === 'karussell'">
        @include('admin.bausteine._wahl', $p + ['k' => 'karussell_bild', 'label' => 'Bild im Karussell', 'optionen' => ['ganz' => 'Ganzes Bild zeigen (hoch und quer gemischt)', 'fuellen' => 'Fläche füllen (Ränder werden abgeschnitten)']])
        @include('admin.bausteine._haken', $p + ['k' => 'auto', 'label' => 'Karussell wechselt von selbst (alle 5 Sekunden)', 'klasse' => 'sm:col-span-2'])
        </div>
        </div>
        @php
            $altBilder = $alt ? (array) old('daten.bilder', []) : [];
            $galerie = collect((array) $b->wert('bilder', []))->values()->map(fn ($x, $i) => ['i' => $i, 'url' => \App\Support\WebseiteBild::url($x['pfad'] ?? null),
                'name' => array_key_exists($i, $altBilder) ? (string) ($altBilder[$i]['name'] ?? '') : ($x['name'] ?? ''), 'text' => array_key_exists($i, $altBilder) ? (string) ($altBilder[$i]['text'] ?? '') : ($x['text'] ?? ''), 'weg' => (bool) ($altBilder[$i]['entfernen'] ?? false), 'pos' => (int) ($altBilder[$i]['pos'] ?? ($i + 1) * 10)])
                ->sortBy('pos')->values();
            $grenzen = \App\Support\Bausteine::uploadGrenzen();
        @endphp
        <div class="sm:col-span-2" x-data="{ bilder: {{ \Illuminate\Support\Js::from($galerie) }},
                hoch(n) { if (n > 0) { const x = this.bilder[n]; this.bilder.splice(n, 1); this.bilder.splice(n - 1, 0, x); } },
                runter(n) { if (n < this.bilder.length - 1) { const x = this.bilder[n]; this.bilder.splice(n, 1); this.bilder.splice(n + 1, 0, x); } } }">
            <p class="feld-label">Bilder (<span x-text="bilder.filter(x => !x.weg).length"></span>)</p>
            <ul class="grid gap-2" data-galerie-bilder>
                <template x-for="(bild, n) in bilder" :key="bild.i">
                    <li class="flex gap-2 border border-nacht/10 bg-kreide p-2" :class="bild.weg && 'opacity-40'">
                        <img :src="bild.url" alt="" class="h-16 w-16 shrink-0 object-cover">
                        <div class="min-w-0 flex-1 space-y-1">
                            <input type="text" :name="'daten[bilder][' + bild.i + '][name]'" x-model="bild.name" maxlength="120" class="feld min-h-[34px] py-1 text-xs font-bold" placeholder="Fett, z.B. Name" aria-label="Beschriftung fett, z.B. Name">
                            <input type="text" :name="'daten[bilder][' + bild.i + '][text]'" x-model="bild.text" maxlength="300" class="feld min-h-[34px] py-1 text-xs" placeholder="Darunter, z.B. Funktion" aria-label="Beschriftung darunter, z.B. Funktion">
                            <input type="hidden" :name="'daten[bilder][' + bild.i + '][pos]'" :value="(n + 1) * 10">
                            <input type="hidden" :name="'daten[bilder][' + bild.i + '][entfernen]'" :value="bild.weg ? 1 : 0">
                            <div class="flex items-center gap-1">
                                <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="hoch(n)" :disabled="n === 0" aria-label="Nach vorne">&uarr;</button>
                                <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="runter(n)" :disabled="n === bilder.length - 1" aria-label="Nach hinten">&darr;</button>
                                <button type="button" class="knopf-leise knopf-klein ml-auto px-2" x-on:click="bild.weg = !bild.weg" x-text="bild.weg ? 'Behalten' : 'Entfernen'"></button>
                            </div>
                        </div>
                    </li>
                </template>
            </ul>
            <p x-show="bilder.length === 0" class="text-xs text-beton">Noch keine Bilder.</p>
            <div class="mt-3">
                <label class="feld-label" for="b{{ $b->id }}_neue">Bilder hinzufügen (mehrere auf einmal möglich)</label>
                <input id="b{{ $b->id }}_neue" type="file" name="neue_bilder[]" multiple accept="image/jpeg,image/png,image/webp" class="feld" data-verkleinern data-max-anzahl="{{ $grenzen['anzahl'] }}" data-max-mb="{{ $grenzen['mb'] }}" data-max-total-mb="{{ $grenzen['total_mb'] }}">
                <p class="mt-1 text-xs text-beton">Bis {{ $grenzen['anzahl'] }} Bilder pro Mal, JPG, PNG oder WebP. Grosse Handyfotos werden automatisch verkleinert. Mehr Bilder in mehreren Durchgängen. Reihenfolge mit den Pfeilen, Speichern nicht vergessen.</p>
                @if ($alt) @error('neue_bilder')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror @error('neue_bilder.*')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror @endif
            </div>
        </div>
        @break

    @case('video')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel (freiwillig)', 'max' => 120])
        @include('admin.bausteine._feld', $p + ['k' => 'url', 'label' => 'Link zum Video', 'max' => 300, 'platzhalter' => 'https://www.youtube.com/watch?v=...', 'hilfe' => 'Nur YouTube oder Vimeo. Das Video lädt erst, wenn jemand auf Abspielen tippt.'])
        @include('admin.bausteine._feld', $p + ['k' => 'text', 'label' => 'Text unter dem Video', 'max' => 300, 'klasse' => 'sm:col-span-2'])
        @break

    @case('knopf')
        @php $knoepfe = $alt ? array_values((array) old('daten.knoepfe', [])) : (array) $b->wert('knoepfe', []); @endphp
        <div class="sm:col-span-2" x-data="{ knoepfe: {{ \Illuminate\Support\Js::from(array_values($knoepfe ?: [['text' => '', 'link' => '', 'stil' => 'rot']])) }} }">
            <template x-for="(k, n) in knoepfe" :key="n">
                <div class="mb-3 grid gap-2 border-l-2 border-nacht/10 pl-3 sm:grid-cols-[1fr_1.5fr_auto_auto]" data-eintrag>
                    <div><label class="feld-label" :for="'b{{ $b->id }}_kt' + n">Knopftext</label><input :id="'b{{ $b->id }}_kt' + n" type="text" :name="'daten[knoepfe][' + n + '][text]'" x-model="k.text" maxlength="40" class="feld" placeholder="z.B. Jetzt anmelden"></div>
                    <div><label class="feld-label" :for="'b{{ $b->id }}_kl' + n">Link</label><input :id="'b{{ $b->id }}_kl' + n" type="text" :name="'daten[knoepfe][' + n + '][link]'" x-model="k.link" maxlength="300" class="feld" placeholder="https://, mailto: oder /kontakt" list="webseite-links" data-link></div>
                    <div><label class="feld-label" :for="'b{{ $b->id }}_ks' + n">Farbe</label><select :id="'b{{ $b->id }}_ks' + n" :name="'daten[knoepfe][' + n + '][stil]'" x-model="k.stil" class="feld"><option value="rot">Rot</option><option value="nacht">Anthrazit</option><option value="rahmen">Rahmen</option></select></div>
                    <div class="flex items-end gap-1"><button type="button" class="knopf-leise knopf-klein px-2" x-on:click="n > 0 && knoepfe.splice(n - 1, 0, knoepfe.splice(n, 1)[0])" :disabled="n === 0" aria-label="Nach oben"><x-icon name="pfeil" class="h-4 w-4 -rotate-90" /></button><button type="button" class="knopf-leise knopf-klein px-2" x-on:click="n < knoepfe.length - 1 && knoepfe.splice(n + 1, 0, knoepfe.splice(n, 1)[0])" :disabled="n === knoepfe.length - 1" aria-label="Nach unten"><x-icon name="pfeil" class="h-4 w-4 rotate-90" /></button><button type="button" class="knopf-leise knopf-klein px-2" x-on:click="knoepfe.splice(n, 1)" aria-label="Knopf entfernen"><x-icon name="x" class="h-4 w-4" /></button></div>
                </div>
            </template>
            <button type="button" class="label flex items-center gap-1 text-rot" x-show="knoepfe.length < 4" x-on:click="knoepfe.push({ text: '', link: '', stil: 'rot' })"><x-icon name="plus" class="h-4 w-4" /> Knopf hinzufügen</button>
            @if ($alt) @foreach ($errors->get('daten.knoepfe.*') as $fehler)<p class="mt-1 text-xs text-rot">{{ $fehler[0] }}</p>@endforeach @endif
        </div>
        @include('admin.bausteine._wahl', $p + ['k' => 'ausrichtung', 'label' => 'Ausrichtung', 'optionen' => ['links' => 'Links', 'mitte' => 'Mitte']])
        @break

    @case('links')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel (freiwillig)', 'max' => 120, 'platzhalter' => 'z.B. Nützliche Links'])
        @php $eintraege = $alt ? array_values((array) old('daten.eintraege', [])) : (array) $b->wert('eintraege', []); @endphp
        <div class="sm:col-span-2" x-data="{ links: {{ \Illuminate\Support\Js::from(array_values($eintraege ?: [['text' => '', 'link' => '', 'info' => '']])) }} }">
            <template x-for="(l, n) in links" :key="n">
                <div class="mb-3 grid gap-2 border-l-2 border-nacht/10 pl-3 sm:grid-cols-[1fr_1.4fr_auto]">
                    <div><label class="feld-label" :for="'b{{ $b->id }}_lt' + n">Text</label><input :id="'b{{ $b->id }}_lt' + n" type="text" :name="'daten[eintraege][' + n + '][text]'" x-model="l.text" maxlength="80" class="feld" placeholder="z.B. Spielplan auf turnieragenda.ch"></div>
                    <div><label class="feld-label" :for="'b{{ $b->id }}_ll' + n">Link</label><input :id="'b{{ $b->id }}_ll' + n" type="text" :name="'daten[eintraege][' + n + '][link]'" x-model="l.link" maxlength="300" class="feld" placeholder="z.B. www.verein.ch, E-Mail oder eine Seite wählen" list="webseite-links" data-link></div>
                    <div class="flex items-end gap-1">
                        <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="n > 0 && links.splice(n - 1, 0, links.splice(n, 1)[0])" :disabled="n === 0" aria-label="Nach oben"><x-icon name="pfeil" class="h-4 w-4 -rotate-90" /></button><button type="button" class="knopf-leise knopf-klein px-2" x-on:click="n < links.length - 1 && links.splice(n + 1, 0, links.splice(n, 1)[0])" :disabled="n === links.length - 1" aria-label="Nach unten"><x-icon name="pfeil" class="h-4 w-4 rotate-90" /></button>
                        <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="links.splice(n, 1)" aria-label="Link entfernen"><x-icon name="x" class="h-4 w-4" /></button>
                    </div>
                    <div class="sm:col-span-3"><label class="sr-only" :for="'b{{ $b->id }}_li' + n">Beschreibung</label><input :id="'b{{ $b->id }}_li' + n" type="text" :name="'daten[eintraege][' + n + '][info]'" x-model="l.info" maxlength="160" class="feld min-h-[36px] py-1 text-xs" placeholder="Kurze Beschreibung (freiwillig)"></div>
                </div>
            </template>
            <button type="button" class="label flex items-center gap-1 text-rot" x-show="links.length < 30" x-on:click="links.push({ text: '', link: '', info: '' })"><x-icon name="plus" class="h-4 w-4" /> Link hinzufügen</button>
            @if ($alt) @foreach ($errors->get('daten.eintraege.*') as $fehler)<p class="mt-1 text-xs text-rot">{{ $fehler[0] }}</p>@endforeach @endif
        </div>
        @break

    @case('downloads')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel', 'max' => 120])
        @php
            $gewaehlt = array_map('intval', $alt ? (array) old('daten.dokumente', []) : (array) $b->wert('dokumente', []));
            $namen = $alt ? (array) old('daten.namen', []) : (array) $b->wert('namen', []);
            $katalog = $dateien->map(fn ($d) => ['id' => $d->id, 'titel' => $d->titel, 'ort' => ($d->ordner ? $d->ordner->pfad() : ($d->ressort?->name ?? 'Allgemein')), 'endung' => $d->endung(), 'frei' => (bool) $d->oeffentlich])->values();
            $auswahl = collect($gewaehlt)->map(fn ($id) => $katalog->firstWhere('id', $id))->filter()->map(fn ($d) => $d + ['name' => (string) ($namen[(string) $d['id']] ?? $namen[$d['id']] ?? '')])->values();
            $quelle = $alt ? old('daten.quelle', 'auswahl') : $b->wert('quelle', 'auswahl');
        @endphp
        <div class="sm:col-span-2" x-data="{
                quelle: @js($quelle), auswahl: @js($auswahl), katalog: @js($katalog), suche: '', suchen: false,
                get treffer() { const q = this.suche.toLowerCase(); return this.katalog.filter(d => !this.auswahl.some(a => a.id === d.id) && (!q || (d.titel + ' ' + d.ort).toLowerCase().includes(q))); },
                dazu(d) { this.auswahl.push({ ...d, name: '' }); },
                weg(n) { this.auswahl.splice(n, 1); },
                hoch(n) { if (n > 0) this.auswahl.splice(n - 1, 0, this.auswahl.splice(n, 1)[0]); },
                runter(n) { if (n < this.auswahl.length - 1) this.auswahl.splice(n + 1, 0, this.auswahl.splice(n, 1)[0]); },
            }" data-downloads-editor>
            <p class="feld-label">Welche Dateien?</p>
            <div class="mb-3 grid gap-2 sm:grid-cols-2">
                <label class="flex cursor-pointer items-start gap-2 border border-nacht/20 bg-white px-3 py-2 text-sm has-[:checked]:border-rot has-[:checked]:bg-rot/5"><input type="radio" name="daten[quelle]" value="auswahl" x-model="quelle" class="mt-0.5"> <span><b class="block">Eigene Auswahl</b><span class="text-xs text-beton">Dateien hier zusammenstellen</span></span></label>
                <label class="flex cursor-pointer items-start gap-2 border border-nacht/20 bg-white px-3 py-2 text-sm has-[:checked]:border-rot has-[:checked]:bg-rot/5"><input type="radio" name="daten[quelle]" value="freigegeben" x-model="quelle" class="mt-0.5"> <span><b class="block">Alle freigegebenen</b><span class="text-xs text-beton">unter Admin > Webseite > Downloads</span></span></label>
            </div>

            <div x-show="quelle === 'auswahl'">
                <p class="feld-label">In diesem Baustein (<span x-text="auswahl.length"></span>)</p>
                <ol class="divide-y divide-nacht/5 border border-nacht/10 bg-white" data-download-auswahl>
                    <template x-for="(d, n) in auswahl" :key="d.id">
                        <li class="px-3 py-2">
                            <input type="hidden" name="daten[dokumente][]" :value="d.id">
                            <div class="flex items-start gap-2">
                                <span class="mt-0.5 flex h-7 w-10 shrink-0 items-center justify-center bg-nacht text-[9px] font-extrabold uppercase text-white" x-text="d.endung.substring(0, 4)"></span>
                                <span class="min-w-0 flex-1"><span class="block text-sm font-bold [overflow-wrap:anywhere]" x-text="d.titel"></span><span class="block text-xs text-beton" x-text="d.ort"></span></span>
                                <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="hoch(n)" :disabled="n === 0" aria-label="Nach oben"><x-icon name="pfeil" class="h-4 w-4 -rotate-90" /></button>
                                <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="runter(n)" :disabled="n === auswahl.length - 1" aria-label="Nach unten"><x-icon name="pfeil" class="h-4 w-4 rotate-90" /></button>
                                <button type="button" class="knopf-leise knopf-klein px-2 hover:text-rot" x-on:click="weg(n)" aria-label="Aus dem Baustein entfernen" title="Aus dem Baustein entfernen (bleibt in der Dateiablage)"><x-icon name="x" class="h-4 w-4" /></button>
                            </div>
                            <input type="text" :name="'daten[namen][' + d.id + ']'" x-model="d.name" maxlength="200" class="feld mt-1 min-h-[34px] py-1 text-xs" :placeholder="'Name auf der Webseite (leer = ' + d.titel + ')'" aria-label="Name auf der Webseite">
                        </li>
                    </template>
                    <li x-show="auswahl.length === 0" class="px-3 py-3 text-xs text-beton">Noch keine Dateien. Unten aus der Dateiablage hinzufügen oder neu hochladen.</li>
                </ol>

                <div class="mt-3 border border-nacht/10 bg-kreide p-3">
                    <p class="feld-label">Aus der Dateiablage hinzufügen</p>
                    <input type="search" x-model="suche" class="feld min-h-[38px] py-1 text-sm" placeholder="Suchen, z. B. Reglement" aria-label="Dateiablage durchsuchen">
                    <ul class="mt-2 max-h-56 divide-y divide-nacht/5 overflow-y-auto border border-nacht/10 bg-white" data-download-katalog>
                        <template x-for="d in treffer" :key="d.id">
                            <li class="flex items-center gap-2 px-3 py-2">
                                <span class="min-w-0 flex-1"><span class="block text-sm font-bold [overflow-wrap:anywhere]" x-text="d.titel"></span><span class="block text-xs text-beton"><span x-text="d.ort"></span> | <span x-text="d.endung"></span></span></span>
                                <button type="button" class="knopf-rahmen knopf-klein" x-on:click="dazu(d)"><x-icon name="plus" class="h-4 w-4" /> Hinzufügen</button>
                            </li>
                        </template>
                        <li x-show="treffer.length === 0" class="px-3 py-3 text-xs text-beton" x-text="katalog.length === 0 ? 'Die Dateiablage ist noch leer.' : (suche ? 'Keine passende Datei.' : 'Alle Dateien sind schon im Baustein.')"></li>
                    </ul>
                    <label class="feld-label mt-3 block" for="b{{ $b->id }}_neu">Oder neue Dateien hochladen</label>
                    @php $grenzen = \App\Support\Bausteine::uploadGrenzen(); @endphp
                    <input id="b{{ $b->id }}_neu" type="file" name="neue_dateien[]" multiple accept=".{{ implode(',.', \App\Support\Bausteine::DOWNLOAD_ENDUNGEN) }}" class="feld" data-max-anzahl="{{ min(20, $grenzen['anzahl']) }}" data-max-mb="{{ $grenzen['mb'] }}" data-max-total-mb="{{ $grenzen['total_mb'] }}">
                    <p class="mt-1 text-xs text-beton">Kommen beim Speichern ans Ende der Liste und in die Dateiablage unter Allgemein / Webseite. PDF, Bilder, Word, Excel, PowerPoint, Text, ZIP, bis {{ min(20, $grenzen['anzahl']) }} Dateien pro Mal, je höchstens {{ $grenzen['mb'] }} MB.</p>
                    @if ($alt) @error('neue_dateien')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror @foreach ($errors->get('neue_dateien.*') as $fehler)<p class="mt-1 text-xs text-rot">{{ $fehler[0] }}</p>@endforeach @endif
                </div>
                <p class="mt-2 text-xs text-beton">Dateien hier sind auf der Webseite herunterladbar, solange Seite und Baustein sichtbar sind. Entfernen nimmt sie nur aus dem Baustein, in der Dateiablage bleiben sie.</p>
            </div>
        </div>
        @break

    @case('tabelle')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel (freiwillig)', 'max' => 120])
        @include('admin.bausteine._haken', $p + ['k' => 'kopfzeile', 'label' => 'Erste Zeile ist die Kopfzeile', 'klasse' => 'sm:pt-6'])
        @include('admin.bausteine._feld', $p + ['k' => 'inhalt', 'label' => 'Inhalt', 'art' => 'textarea', 'zeilen' => 8, 'max' => 10000, 'klasse' => 'sm:col-span-2',
            'platzhalter' => "Zeit | Kategorie | Halle\n09.00 | Junioren F | Halle 1\n10.30 | Junioren E | Halle 2", 'hilfe' => 'Am einfachsten aus Excel kopieren und hier einfügen. Oder von Hand: eine Zeile pro Tabellenzeile, Spalten mit | trennen. Höchstens 8 Spalten.'])
        @break

    @case('karte')
        <div class="contents" x-data="{ w: {quelle: @js((string) ($alt ? old('daten.quelle', $b->wert('quelle')) : $b->wert('quelle')))} }" x-on:change="const m = ($event.target.name || '').match(/^daten\[(\w+)\]$/); if (m && m[1] in w) w[m[1]] = $event.target.value">
        @include('admin.bausteine._wahl', $p + ['k' => 'quelle', 'label' => 'Was zeigen?', 'optionen' => ['turniere' => 'Hallen der kommenden Turniere (automatisch)', 'adresse' => 'Eigene Adresse'], 'klasse' => 'sm:col-span-2'])
        <div class="contents" x-show="w.quelle === 'adresse'">
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Überzeile', 'max' => 120, 'platzhalter' => 'z.B. Parkplatz'])
        @include('admin.bausteine._feld', $p + ['k' => 'name', 'label' => 'Name', 'max' => 120, 'platzhalter' => 'z.B. Turnhalle Altnau'])
        @include('admin.bausteine._feld', $p + ['k' => 'adresse', 'label' => 'Adresse', 'art' => 'textarea', 'zeilen' => 2, 'max' => 300, 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'lat', 'label' => 'Breitengrad (freiwillig)', 'art' => 'number', 'platzhalter' => '47.6253'])
        @include('admin.bausteine._feld', $p + ['k' => 'lon', 'label' => 'Längengrad (freiwillig)', 'art' => 'number', 'platzhalter' => '9.2580'])
        <p class="text-xs text-beton sm:col-span-2">Die Karte sucht den Ort selbst über die Adresse (OpenStreetMap). Nur falls die Stecknadel falsch sitzt: Breiten- und Längengrad eintragen.</p>
        </div>
        </div>
        @break

    @case('turniere')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel über den Karten', 'max' => 120])
        @include('admin.bausteine._wahl', $p + ['k' => 'anzeige', 'label' => 'Welche Turniere?', 'optionen' => ['kommende' => 'Kommende Turniere', 'beide' => 'Kommende und Resultate früherer', 'resultate' => 'Nur Resultate früherer']])
        @include('admin.bausteine._haken', $p + ['k' => 'band', 'label' => 'Rotes Band «Nächstes Turnier» darüber', 'klasse' => 'sm:col-span-2'])
        <p class="text-xs text-beton sm:col-span-2">Datum, Halle, Text und Spielplan-Link kommen aus den Turnieren, unter Webseite > Turniere.</p>
        @break

    @case('countdown')
        <div class="contents" x-data="{ w: {ziel: @js((string) ($alt ? old('daten.ziel', $b->wert('ziel')) : $b->wert('ziel'))), unterzeile_art: @js((string) ($alt ? old('daten.unterzeile_art', $b->wert('unterzeile_art')) : $b->wert('unterzeile_art')))} }" x-on:change="const m = ($event.target.name || '').match(/^daten\[(\w+)\]$/); if (m && m[1] in w) w[m[1]] = $event.target.value">
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel', 'max' => 120])
        @include('admin.bausteine._wahl', $p + ['k' => 'ziel', 'label' => 'Zählt bis', 'optionen' => ['naechstes' => 'Zum nächsten Turnier', 'datum' => 'Zu einem eigenen Datum']])
        <div class="contents" x-show="w.ziel === 'datum'">
        @include('admin.bausteine._feld', $p + ['k' => 'datum', 'label' => 'Datum', 'art' => 'date'])
        </div>
        @include('admin.bausteine._feld', $p + ['k' => 'zeit', 'label' => 'Uhrzeit (freiwillig)', 'art' => 'time', 'hilfe' => 'z.B. 09:00 für den Anpfiff. Ohne Uhrzeit zählt er bis Mitternacht vor dem ersten Turniertag.'])
        @include('admin.bausteine._wahl', $p + ['k' => 'unterzeile_art', 'label' => 'Zeile unter dem Titel', 'optionen' => ['auto' => 'Turnier und Datum (automatisch)', 'eigen' => 'Eigener Text', 'keine' => 'Keine Zeile']])
        <div class="contents" x-show="w.unterzeile_art === 'eigen'">
        @include('admin.bausteine._feld', $p + ['k' => 'unterzeile', 'label' => 'Eigener Text unter dem Titel', 'max' => 200, 'hilfe' => 'Leer = keine Zeile.'])
        </div>
        </div>
        @break

    @case('sponsoren')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel (freiwillig)', 'max' => 120])
        @include('admin.bausteine._wahl', $p + ['k' => 'anzeige', 'label' => 'Darstellung', 'optionen' => ['band' => 'Logo-Band (alle gleich gross)', 'gross' => 'Hauptsponsor gross, weitere im Raster', 'gruppen' => 'Nach Gruppen wie fcmuensterlingen.ch']])
        <p class="text-xs text-beton sm:col-span-2">Sponsoren, Logos und Gruppen (z. B. Co-Sponsoren, Ausrüster) pflegst du unter Webseite > Sponsoren.</p>
        @break

    @case('kontakt')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel (freiwillig)', 'max' => 120, 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'text', 'label' => 'Text', 'art' => 'textarea', 'zeilen' => 5, 'max' => 5000, 'hilfe' => $format, 'editor' => true, 'klasse' => 'sm:col-span-2', 'platzhalter' => 'z.B. Ansprechpersonen im OK'])
        @include('admin.bausteine._feld', $p + ['k' => 'email', 'label' => 'E-Mail', 'art' => 'email', 'max' => 150, 'platzhalter' => 'ok@...'])
        @include('admin.bausteine._feld', $p + ['k' => 'telefon', 'label' => 'Telefon (freiwillig)', 'max' => 40, 'platzhalter' => '+41 71 ...'])
        @break

    @case('spalten')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel', 'max' => 120])
        @include('admin.bausteine._wahl', $p + ['k' => 'bild_seite', 'label' => 'Bild am PC', 'optionen' => ['rechts' => 'Rechts', 'links' => 'Links']])
        @include('admin.bausteine._feld', $p + ['k' => 'text', 'label' => 'Text', 'art' => 'textarea', 'zeilen' => 6, 'max' => 5000, 'hilfe' => $format, 'editor' => true, 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._bild', $p + ['klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'bild_name', 'label' => 'Unter dem Bild, fett (freiwillig)', 'max' => 120, 'platzhalter' => 'z.B. Name oder Titel'])
        @include('admin.bausteine._feld', $p + ['k' => 'bild_text', 'label' => 'Unter dem Bild, darunter (freiwillig)', 'max' => 300, 'platzhalter' => 'z.B. Funktion oder Bildunterschrift'])
        @include('admin.bausteine._feld', $p + ['k' => 'knopf_text', 'label' => 'Knopftext (freiwillig)', 'max' => 40])
        @include('admin.bausteine._feld', $p + ['k' => 'knopf_link', 'label' => 'Knopf-Link', 'max' => 300, 'platzhalter' => 'z.B. www.verein.ch oder /kontakt', 'liste' => true])
        @break

    @case('kacheln')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel über den Kacheln (freiwillig)', 'max' => 120, 'klasse' => 'sm:col-span-2'])
        @php $kacheln = $alt ? array_values((array) old('daten.kacheln', [])) : (array) $b->wert('kacheln', []); @endphp
        <div class="sm:col-span-2" x-data="{ kacheln: {{ \Illuminate\Support\Js::from(array_values($kacheln ?: [['symbol' => 'team', 'titel' => '', 'link' => '', 'linktext' => '']])) }} }" data-kacheln-formular>
            <template x-for="(k, n) in kacheln" :key="n">
                <div class="mb-3 grid gap-2 border-l-2 border-rot/40 pl-3 sm:grid-cols-2">
                    <div class="flex items-center justify-between sm:col-span-2"><span class="label" x-text="'Kachel ' + (n + 1)"></span>
                        <span class="flex gap-1">
                            <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="n > 0 && kacheln.splice(n - 1, 0, kacheln.splice(n, 1)[0])" :disabled="n === 0" aria-label="Nach vorne"><x-icon name="pfeil" class="h-4 w-4 -rotate-90" /></button><button type="button" class="knopf-leise knopf-klein px-2" x-on:click="n < kacheln.length - 1 && kacheln.splice(n + 1, 0, kacheln.splice(n, 1)[0])" :disabled="n === kacheln.length - 1" aria-label="Nach hinten"><x-icon name="pfeil" class="h-4 w-4 rotate-90" /></button>
                            <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="kacheln.splice(n, 1)" aria-label="Kachel entfernen"><x-icon name="x" class="h-4 w-4" /></button>
                        </span></div>
                    <div class="sm:col-span-2"><span class="feld-label">Symbol</span>
                        <div class="mt-1 flex flex-wrap gap-1">
                            @foreach (\App\Support\Bausteine::KACHEL_SYMBOLE as $sym => $symName)
                                <button type="button" class="flex h-10 w-10 items-center justify-center border" :class="k.symbol === '{{ $sym }}' ? 'border-rot bg-rot text-white' : 'border-nacht/15 bg-white text-rot hover:border-rot'" x-on:click="k.symbol = '{{ $sym }}'" title="{{ $symName }}" aria-label="{{ $symName }}">@include('admin.bausteine._symbol', ['name' => $sym])</button>
                            @endforeach
                        </div>
                        <input type="hidden" :name="'daten[kacheln][' + n + '][symbol]'" :value="k.symbol"></div>
                    <div><label class="feld-label" :for="'b{{ $b->id }}_kt' + n">Titel</label><input :id="'b{{ $b->id }}_kt' + n" type="text" :name="'daten[kacheln][' + n + '][titel]'" x-model="k.titel" maxlength="60" class="feld" placeholder="z.B. Turniere"></div>
                    <div><label class="feld-label" :for="'b{{ $b->id }}_kl' + n">Link</label><input :id="'b{{ $b->id }}_kl' + n" type="text" :name="'daten[kacheln][' + n + '][link]'" x-model="k.link" maxlength="300" class="feld" placeholder="Seite wählen oder www..." list="webseite-links" data-link></div>
                    <div class="sm:col-span-2"><label class="feld-label" :for="'b{{ $b->id }}_kx' + n">Linktext (leer = «Mehr lesen»)</label><input :id="'b{{ $b->id }}_kx' + n" type="text" :name="'daten[kacheln][' + n + '][linktext]'" x-model="k.linktext" maxlength="40" class="feld" placeholder="Mehr lesen"></div>
                </div>
            </template>
            <button type="button" class="label flex items-center gap-1 text-rot" x-show="kacheln.length < 4" x-on:click="kacheln.push({ symbol: 'info', titel: '', link: '', linktext: '' })"><x-icon name="plus" class="h-4 w-4" /> Kachel hinzufügen</button>
            <p class="mt-2 text-xs text-beton">Höchstens vier. Kacheln ohne Titel erscheinen nicht.</p>
            @if ($alt) @foreach ($errors->get('daten.kacheln.*') as $fehler)<p class="mt-1 text-xs text-rot">{{ $fehler[0] }}</p>@endforeach @endif
        </div>
        @break

    @case('hero')
        @include('admin.bausteine._bild', $p + ['label' => 'Hintergrundbild (freiwillig)', 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'ueber', 'label' => 'Überzeile', 'max' => 60])
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel', 'art' => 'textarea', 'zeilen' => 2, 'max' => 120])
        @include('admin.bausteine._feld', $p + ['k' => 'text', 'label' => 'Kurzer Text', 'art' => 'textarea', 'zeilen' => 2, 'max' => 500, 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'knopf_text', 'label' => 'Knopftext (freiwillig)', 'max' => 40])
        @include('admin.bausteine._feld', $p + ['k' => 'knopf_link', 'label' => 'Knopf-Link', 'max' => 300, 'platzhalter' => 'z.B. www.verein.ch oder /spielplan', 'liste' => true])
        @include('admin.bausteine._wahl', $p + ['k' => 'hoehe', 'label' => 'Höhe', 'optionen' => ['normal' => 'Normal', 'gross' => 'Gross']])
        {{-- Aeltere Banner ohne Angabe bleiben dunkel abgedeckt --}}
        @include('admin.bausteine._wahl', $p + ['k' => 'bildstil', 'vorgabe' => 'dunkel', 'label' => 'Bild', 'optionen' => ['rot' => 'Rot getönt (wie fcmuensterlingen.ch)', 'dunkel' => 'Farbig, dunkel abgedeckt']])
        <p class="text-xs text-beton sm:col-span-2">Rot getönt: Das Foto wird rot-weiss wie auf fcmuensterlingen.ch, Titel und Text stehen auf einem roten Feld. Dunkel abgedeckt: Das Foto bleibt farbig, darüber liegt Anthrazit. Ohne Bild gilt die Hintergrundfarbe.</p>
        @break

    @case('team')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel (freiwillig)', 'max' => 120, 'klasse' => 'sm:col-span-2', 'platzhalter' => 'z.B. Unser OK'])
        @include('admin.bausteine._wahl', $p + ['k' => 'spalten', 'label' => 'Personen pro Zeile am PC', 'optionen' => [2 => '2 (gross)', 3 => '3', 4 => '4', 5 => '5', 6 => '6', 7 => '7', 8 => '8 (klein)'], 'hilfe' => 'Je mehr pro Zeile, desto kleiner die Fotos.'])
        @include('admin.bausteine._wahl', $p + ['k' => 'spalten_handy', 'label' => 'Personen pro Zeile am Handy', 'optionen' => [1 => '1', 2 => '2', 3 => '3']])
        @include('admin.bausteine._haken', $p + ['k' => 'gruppieren', 'label' => 'Nach Bereich gegliedert (Zwischentitel je Bereich)', 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._wahl', $p + ['k' => 'form', 'label' => 'Form der Fotos', 'optionen' => ['quadrat' => 'Quadratisch', 'hoch' => 'Hochformat', 'rund' => 'Rund']])
        @php
            $alteBilder = collect((array) $b->wert('personen', []))->pluck('bild')->filter()->all();
            $personen = collect($alt ? array_values((array) old('daten.personen', [])) : (array) $b->wert('personen', []))
                ->map(function ($q, $i) use ($alteBilder) {
                    $bild = in_array($q['bild'] ?? null, $alteBilder, true) ? $q['bild'] : '';
                    return ['k' => 'p'.$i, 'name' => (string) ($q['name'] ?? ''), 'bereich' => (string) ($q['bereich'] ?? ''), 'rolle' => (string) ($q['rolle'] ?? ''), 'text' => (string) ($q['text'] ?? ''),
                        'email' => (string) ($q['email'] ?? ''), 'telefon' => (string) ($q['telefon'] ?? ''), 'bild' => $bild, 'url' => $bild ? \App\Support\WebseiteBild::url($bild) : '', 'weg' => false];
                })->values()->all();
        @endphp
        @php
            // Vorschlaege aus dem OK-Tool: aktive Personen je Ressort, Leitung zuerst. Keine Kontaktdaten (Webseite ist oeffentlich).
            $ausTool = \App\Support\Bausteine::teamAusTool();
            $bereiche = \App\Models\Ressort::orderBy('sortierung')->orderBy('name')->pluck('name')->merge(collect($personen)->pluck('bereich'))->filter()->unique()->values();
        @endphp
        <datalist id="b{{ $b->id }}_bereiche">@foreach ($bereiche as $bereich)<option value="{{ $bereich }}"></option>@endforeach</datalist>
        <div class="sm:col-span-2" data-team-editor x-data="{ personen: {{ \Illuminate\Support\Js::from($personen) }}, z: {{ count($personen) }},
                ausTool: {{ \Illuminate\Support\Js::from($ausTool) }}, meldung: '',
                neu(v = {}) { this.personen.push({ k: 'n' + (this.z++), name: '', bereich: '', rolle: '', text: '', email: '', telefon: '', bild: '', url: '', weg: false, ...v }) },
                uebernehmen() {
                    this.personen = this.personen.filter(q => q.name.trim() || q.rolle.trim() || q.url);
                    const da = new Set(this.personen.map(q => (q.name + '|' + q.bereich).toLowerCase()));
                    let n = 0;
                    this.ausTool.forEach(v => { if (!da.has((v.name + '|' + v.bereich).toLowerCase())) { this.neu(v); n++; } });
                    this.meldung = n ? n + ' Personen übernommen. Bitte Fotos ergänzen und prüfen, ob alle einverstanden sind.' : 'Alle Personen aus dem Tool sind schon in der Liste.';
                },
                schieben(n, d) { const m = n + d; if (m < 0 || m >= this.personen.length) return; this.personen.splice(m, 0, this.personen.splice(n, 1)[0]) } }"
             x-init="personen.length || neu()">
            <template x-for="(q, n) in personen" :key="q.k">
                <div class="mb-3 grid gap-2 border-l-2 border-nacht/10 pl-3 sm:grid-cols-[6rem_1fr]">
                    <div class="flex flex-col items-start gap-1">
                        <div class="flex h-24 w-24 items-center justify-center overflow-hidden bg-kreide text-beton">
                            <img x-show="q.url && !q.weg" :src="q.url" alt="" class="h-full w-full object-cover">
                            <svg x-show="!q.url || q.weg" class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        </div>
                        <label class="cursor-pointer text-xs font-bold text-rot underline">Foto wählen
                            <input type="file" class="sr-only" accept="image/jpeg,image/png,image/webp" data-verkleinern data-max-anzahl="1" data-max-mb="{{ \App\Support\Bausteine::uploadGrenzen()['mb'] }}" :name="'personen_bild[' + n + ']'" x-on:change="const f = $event.target.files[0]; if (f) { q.url = URL.createObjectURL(f); q.weg = false }"></label>
                        <button type="button" class="text-xs underline" x-show="q.url && !q.weg" x-on:click="q.weg = true">Foto entfernen</button>
                        <input type="hidden" :name="'daten[personen][' + n + '][bild]'" :value="q.bild">
                        <input type="hidden" :name="'daten[personen][' + n + '][bild_entfernen]'" :value="q.weg ? 1 : 0">
                    </div>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <div><label class="feld-label" :for="'b{{ $b->id }}_tn' + n">Name</label><input :id="'b{{ $b->id }}_tn' + n" type="text" :name="'daten[personen][' + n + '][name]'" x-model="q.name" maxlength="80" class="feld" placeholder="Vorname Name"></div>
                        <div class="sm:col-span-2"><label class="feld-label" :for="'b{{ $b->id }}_tb' + n">Bereich</label><input :id="'b{{ $b->id }}_tb' + n" type="text" :name="'daten[personen][' + n + '][bereich]'" x-model="q.bereich" maxlength="60" class="feld" list="b{{ $b->id }}_bereiche" placeholder="z.B. Leitung, Festwirtschaft, Spielbetrieb"></div>
                        <div><label class="feld-label" :for="'b{{ $b->id }}_tr' + n">Funktion</label><input :id="'b{{ $b->id }}_tr' + n" type="text" :name="'daten[personen][' + n + '][rolle]'" x-model="q.rolle" maxlength="80" class="feld" placeholder="z.B. OK-Präsident"></div>
                        <div class="sm:col-span-2"><label class="feld-label" :for="'b{{ $b->id }}_tt' + n">Kurzer Text (freiwillig)</label><textarea :id="'b{{ $b->id }}_tt' + n" :name="'daten[personen][' + n + '][text]'" x-model="q.text" maxlength="500" rows="2" class="feld font-normal"></textarea></div>
                        <div><label class="feld-label" :for="'b{{ $b->id }}_te' + n">E-Mail (freiwillig)</label><input :id="'b{{ $b->id }}_te' + n" type="email" :name="'daten[personen][' + n + '][email]'" x-model="q.email" maxlength="150" class="feld"></div>
                        <div><label class="feld-label" :for="'b{{ $b->id }}_tp' + n">Telefon (freiwillig)</label><input :id="'b{{ $b->id }}_tp' + n" type="text" :name="'daten[personen][' + n + '][telefon]'" x-model="q.telefon" maxlength="40" class="feld"></div>
                        <div class="flex gap-1 sm:col-span-2">
                            <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="schieben(n, -1)" :disabled="n === 0" aria-label="Nach vorne"><x-icon name="pfeil" class="h-4 w-4 -rotate-90" /></button>
                            <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="schieben(n, 1)" :disabled="n === personen.length - 1" aria-label="Nach hinten"><x-icon name="pfeil" class="h-4 w-4 rotate-90" /></button>
                            <button type="button" class="knopf-leise knopf-klein px-2 hover:text-rot" x-on:click="personen.splice(n, 1)" aria-label="Person entfernen"><x-icon name="x" class="h-4 w-4" /> Entfernen</button>
                        </div>
                    </div>
                </div>
            </template>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <button type="button" class="label flex items-center gap-1 text-rot" x-show="personen.length < 60" x-on:click="neu()"><x-icon name="plus" class="h-4 w-4" /> Person hinzufügen</button>
                <button type="button" class="label flex items-center gap-1 text-rot" x-show="ausTool.length" x-on:click="uebernehmen()" data-team-aus-tool><x-icon name="ressorts" class="h-4 w-4" /> Aus dem OK-Tool übernehmen</button>
            </div>
            <p x-show="meldung" x-text="meldung" class="mt-2 border-l-4 border-gelb bg-kreide px-3 py-2 text-xs" role="status"></p>
            <p class="mt-2 text-xs text-beton">Der Bereich steht bei jeder Person. Mit «Nach Bereich gegliedert» bekommt jeder Bereich einen Zwischentitel, in der Reihenfolge der Liste. «Aus dem OK-Tool übernehmen» holt jede Person einmal mit ihrem Ressort und ihrer Funktion (z. B. «Leitung Finanzen»), aber keine Kontaktdaten. Nur veröffentlichen, wer einverstanden ist.</p>
            <p class="mt-1 text-xs text-beton">Fotos: JPG, PNG oder WebP. Grosse Handyfotos werden automatisch verkleinert, Standortdaten entfernt.</p>
            @if ($alt) @foreach (collect($errors->get('daten.personen.*'))->merge($errors->get('personen_bild.*')) as $fehler)<p class="mt-1 text-xs text-rot">{{ $fehler[0] }}</p>@endforeach @endif
        </div>
        @break

    @case('faq')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel (freiwillig)', 'max' => 120, 'klasse' => 'sm:col-span-2', 'platzhalter' => 'z.B. Häufige Fragen'])
        @php
            $eintraege = $alt ? array_values((array) old('daten.eintraege', [])) : (array) $b->wert('eintraege', []);
            $eintraege = array_map(fn ($e) => ['frage' => (string) ($e['frage'] ?? ''), 'antwort' => \App\Support\Textformat::fuerEditor($e['antwort'] ?? '')], $eintraege);
        @endphp
        <div class="sm:col-span-2" x-data="{ eintraege: {{ \Illuminate\Support\Js::from(array_values($eintraege ?: [['frage' => '', 'antwort' => '']])) }} }">
            <template x-for="(e, n) in eintraege" :key="n">
                <div class="mb-3 space-y-2 border-l-2 border-nacht/10 pl-3">
                    <div class="flex items-end gap-2">
                        <div class="flex-1"><label class="feld-label" :for="'b{{ $b->id }}_ff' + n">Frage</label><input :id="'b{{ $b->id }}_ff' + n" type="text" :name="'daten[eintraege][' + n + '][frage]'" x-model="e.frage" maxlength="200" class="feld"></div>
                        <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="n > 0 && eintraege.splice(n - 1, 0, eintraege.splice(n, 1)[0])" :disabled="n === 0" aria-label="Nach oben"><x-icon name="pfeil" class="h-4 w-4 -rotate-90" /></button><button type="button" class="knopf-leise knopf-klein px-2" x-on:click="n < eintraege.length - 1 && eintraege.splice(n + 1, 0, eintraege.splice(n, 1)[0])" :disabled="n === eintraege.length - 1" aria-label="Nach unten"><x-icon name="pfeil" class="h-4 w-4 rotate-90" /></button><button type="button" class="knopf-leise knopf-klein px-2" x-on:click="eintraege.splice(n, 1)" aria-label="Frage entfernen"><x-icon name="x" class="h-4 w-4" /></button>
                    </div>
                    <div><p class="feld-label">Antwort</p><input type="hidden" :name="'daten[eintraege][' + n + '][antwort]'" :value="e.antwort">
                        @include('admin.bausteine._editor', ['id' => 'b'.$b->id.'_fa', 'aendern' => ['start' => 'e.antwort', 'rueckruf' => '(h) => e.antwort = h'], 'effekt' => 'e.antwort', 'hoehe' => 4])</div>
                </div>
            </template>
            <button type="button" class="label flex items-center gap-1 text-rot" x-on:click="eintraege.push({ frage: '', antwort: '' })"><x-icon name="plus" class="h-4 w-4" /> Frage hinzufügen</button>
            <p class="mt-1 text-xs text-beton">Antworten: Text markieren und oben formatieren.</p>
            @if ($alt) @foreach ($errors->get('daten.eintraege.*') as $fehler)<p class="mt-1 text-xs text-rot">{{ $fehler[0] }}</p>@endforeach @endif
        </div>
        @break

    @case('abstand')
        @include('admin.bausteine._wahl', $p + ['k' => 'groesse', 'label' => 'Grösse', 'optionen' => ['klein' => 'Klein', 'mittel' => 'Mittel', 'gross' => 'Gross']])
        @include('admin.bausteine._haken', $p + ['k' => 'linie', 'label' => 'Mit Trennlinie', 'klasse' => 'sm:pt-6'])
        @break
@endswitch
@if (isset(\App\Support\Bausteine::TEXTE[$b->typ]))
    @include('admin.bausteine._texte', $p)
@endif
</div>
