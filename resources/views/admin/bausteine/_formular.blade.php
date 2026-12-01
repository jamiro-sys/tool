{{-- Felder je Baustein-Typ. $b = Baustein, $alt = dieser Baustein wurde gerade mit Fehlern gesendet --}}
@php $format = 'Formatieren: '.\App\Support\Textformat::HILFE; $p = ['b' => $b, 'alt' => $alt]; @endphp
<div class="grid gap-4 sm:grid-cols-2">
@switch($b->typ)
    @case('titel')
        @include('admin.bausteine._feld', $p + ['k' => 'ueber', 'label' => 'Überzeile (rot)', 'max' => 60, 'platzhalter' => 'z.B. FC Münsterlingen'])
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel', 'art' => 'textarea', 'zeilen' => 2, 'max' => 120, 'hilfe' => 'Leer = Name der Seite. Neue Zeile = Zeilenumbruch.'])
        @include('admin.bausteine._feld', $p + ['k' => 'text', 'label' => 'Einleitung', 'art' => 'textarea', 'zeilen' => 4, 'max' => 3000, 'hilfe' => $format, 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._haken', $p + ['k' => 'gross', 'label' => 'Besonders grosser Titel (Startseite)'])
        @break

    @case('text')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Zwischentitel (freiwillig)', 'max' => 120, 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'text', 'label' => 'Text', 'art' => 'textarea', 'zeilen' => 10, 'max' => 20000, 'hilfe' => $format, 'klasse' => 'sm:col-span-2',
            'platzhalter' => "## Wann und wo\nSamstag, 9. Januar, Turnhalle ...\n\n- Kategorie 1\n- Kategorie 2\n\n> [Jetzt anmelden](https://...)"])
        @include('admin.bausteine._haken', $p + ['k' => 'akzent', 'label' => 'Roter Rand links'])
        @break

    @case('bild')
        @include('admin.bausteine._bild', $p + ['klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'text', 'label' => 'Bildunterschrift', 'max' => 300])
        @include('admin.bausteine._feld', $p + ['k' => 'alt', 'label' => 'Beschreibung für Screenreader', 'max' => 200, 'hilfe' => 'Was ist zu sehen? Leer = Bildunterschrift.'])
        @include('admin.bausteine._wahl', $p + ['k' => 'breite', 'label' => 'Grösse', 'optionen' => ['voll' => 'Ganze Bildschirmbreite (zugeschnitten)', 'breit' => 'Breit', 'schmal' => 'Schmal, ganzes Bild']])
        @include('admin.bausteine._feld', $p + ['k' => 'link', 'label' => 'Link beim Antippen (freiwillig)', 'max' => 300, 'platzhalter' => 'https://, mailto: oder eine Seite wählen', 'liste' => true])
        @break

    @case('galerie')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel (freiwillig)', 'max' => 120])
        @include('admin.bausteine._wahl', $p + ['k' => 'spalten', 'label' => 'Bilder pro Zeile am PC', 'optionen' => [2 => '2', 3 => '3', 4 => '4']])
        <div class="sm:col-span-2" x-data="{ bilder: {{ \Illuminate\Support\Js::from(collect((array) $b->wert('bilder', []))->values()->map(fn ($x, $i) => ['i' => $i, 'url' => \App\Support\WebseiteBild::url($x['pfad'] ?? null), 'text' => $x['text'] ?? '', 'weg' => false])) }},
                hoch(n) { if (n > 0) { const x = this.bilder[n]; this.bilder.splice(n, 1); this.bilder.splice(n - 1, 0, x); } },
                runter(n) { if (n < this.bilder.length - 1) { const x = this.bilder[n]; this.bilder.splice(n, 1); this.bilder.splice(n + 1, 0, x); } } }">
            <p class="feld-label">Bilder (<span x-text="bilder.filter(x => !x.weg).length"></span>)</p>
            <ul class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3" data-galerie-bilder>
                <template x-for="(bild, n) in bilder" :key="bild.i">
                    <li class="flex gap-2 border border-nacht/10 bg-kreide p-2" :class="bild.weg && 'opacity-40'">
                        <img :src="bild.url" alt="" class="h-16 w-16 shrink-0 object-cover">
                        <div class="min-w-0 flex-1 space-y-1">
                            <input type="text" :name="'daten[bilder][' + bild.i + '][text]'" x-model="bild.text" maxlength="300" class="feld min-h-[34px] py-1 text-xs" placeholder="Bildunterschrift" aria-label="Bildunterschrift">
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
                <input id="b{{ $b->id }}_neue" type="file" name="neue_bilder[]" multiple accept="image/jpeg,image/png,image/webp" class="feld">
                <p class="mt-1 text-xs text-beton">Bis 40 Bilder pro Mal, JPG, PNG oder WebP. Reihenfolge mit den Pfeilen, Speichern nicht vergessen.</p>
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
                <div class="mb-3 grid gap-2 border-l-2 border-nacht/10 pl-3 sm:grid-cols-[1fr_1.5fr_auto_auto]">
                    <div><label class="feld-label" :for="'b{{ $b->id }}_kt' + n">Knopftext</label><input :id="'b{{ $b->id }}_kt' + n" type="text" :name="'daten[knoepfe][' + n + '][text]'" x-model="k.text" maxlength="40" class="feld" placeholder="z.B. Jetzt anmelden"></div>
                    <div><label class="feld-label" :for="'b{{ $b->id }}_kl' + n">Link</label><input :id="'b{{ $b->id }}_kl' + n" type="text" :name="'daten[knoepfe][' + n + '][link]'" x-model="k.link" maxlength="300" class="feld" placeholder="https://, mailto: oder /kontakt" list="webseite-links"></div>
                    <div><label class="feld-label" :for="'b{{ $b->id }}_ks' + n">Farbe</label><select :id="'b{{ $b->id }}_ks' + n" :name="'daten[knoepfe][' + n + '][stil]'" x-model="k.stil" class="feld"><option value="rot">Rot</option><option value="nacht">Nachtblau</option><option value="rahmen">Rahmen</option></select></div>
                    <button type="button" class="knopf-leise knopf-klein self-end" x-on:click="knoepfe.splice(n, 1)" aria-label="Knopf entfernen"><x-icon name="x" class="h-4 w-4" /></button>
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
                    <div><label class="feld-label" :for="'b{{ $b->id }}_ll' + n">Link</label><input :id="'b{{ $b->id }}_ll' + n" type="text" :name="'daten[eintraege][' + n + '][link]'" x-model="l.link" maxlength="300" class="feld" placeholder="https://, mailto: oder eine Seite wählen" list="webseite-links"></div>
                    <div class="flex items-end gap-1">
                        <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="n > 0 && links.splice(n - 1, 0, links.splice(n, 1)[0])" :disabled="n === 0" aria-label="Nach oben"><x-icon name="pfeil" class="h-4 w-4 -rotate-90" /></button>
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
        @include('admin.bausteine._wahl', $p + ['k' => 'quelle', 'label' => 'Welche Dateien?', 'optionen' => ['auswahl' => 'Nur die hier angehakten', 'freigegeben' => 'Alle unter Downloads freigegebenen']])
        @php $gewaehlt = array_map('intval', $alt ? (array) old('daten.dokumente', []) : (array) $b->wert('dokumente', [])); @endphp
        <div class="sm:col-span-2">
            <p class="feld-label">Dateien aus der Dateiablage</p>
            <ul class="max-h-64 divide-y divide-nacht/5 overflow-y-auto border border-nacht/10">
                @forelse ($dateien as $d)
                    <li><label class="flex cursor-pointer items-start gap-3 px-3 py-2 text-sm"><input type="checkbox" name="daten[dokumente][]" value="{{ $d->id }}" class="mt-0.5 h-4 w-4" @checked(in_array($d->id, $gewaehlt, true))>
                        <span><span class="block font-bold">{{ $d->titel }}</span><span class="text-xs text-beton">{{ $d->ressort?->name ?? 'Allgemein' }}@if ($d->ordner) / {{ $d->ordner->name }}@endif @if ($d->oeffentlich) | freigegeben @endif</span></span></label></li>
                @empty
                    <li class="px-3 py-3 text-xs text-beton">Noch keine Dateien in der <a href="{{ route('dateien.index') }}" class="underline">Dateiablage</a>.</li>
                @endforelse
            </ul>
            <p class="mt-1 text-xs text-beton">Angehakte Dateien sind über diese Seite herunterladbar, solange Seite und Baustein sichtbar sind.</p>
        </div>
        @break

    @case('tabelle')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel (freiwillig)', 'max' => 120])
        @include('admin.bausteine._haken', $p + ['k' => 'kopfzeile', 'label' => 'Erste Zeile ist die Kopfzeile', 'klasse' => 'sm:pt-6'])
        @include('admin.bausteine._feld', $p + ['k' => 'inhalt', 'label' => 'Inhalt', 'art' => 'textarea', 'zeilen' => 8, 'max' => 10000, 'klasse' => 'sm:col-span-2',
            'platzhalter' => "Zeit | Kategorie | Halle\n09.00 | Junioren F | Halle 1\n10.30 | Junioren E | Halle 2", 'hilfe' => 'Eine Zeile pro Tabellenzeile, Spalten mit | trennen. Höchstens 8 Spalten.'])
        @break

    @case('karte')
        @include('admin.bausteine._wahl', $p + ['k' => 'quelle', 'label' => 'Was zeigen?', 'optionen' => ['turniere' => 'Hallen der kommenden Turniere (automatisch)', 'adresse' => 'Eigene Adresse'], 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Überzeile', 'max' => 120, 'platzhalter' => 'z.B. Parkplatz'])
        @include('admin.bausteine._feld', $p + ['k' => 'name', 'label' => 'Name', 'max' => 120, 'platzhalter' => 'z.B. Turnhalle Altnau'])
        @include('admin.bausteine._feld', $p + ['k' => 'adresse', 'label' => 'Adresse', 'art' => 'textarea', 'zeilen' => 2, 'max' => 300, 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'lat', 'label' => 'Breitengrad (freiwillig)', 'art' => 'number', 'platzhalter' => '47.6253'])
        @include('admin.bausteine._feld', $p + ['k' => 'lon', 'label' => 'Längengrad (freiwillig)', 'art' => 'number', 'platzhalter' => '9.2580'])
        <p class="text-xs text-beton sm:col-span-2">Mit Breiten- und Längengrad erscheint eine Karte von OpenStreetMap. Die Zahlen findest du auf openstreetmap.org: Rechtsklick auf den Ort, «Adresse anzeigen». Gilt nur für «Eigene Adresse».</p>
        @break

    @case('turniere')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel über den Karten', 'max' => 120])
        @include('admin.bausteine._wahl', $p + ['k' => 'anzeige', 'label' => 'Welche Turniere?', 'optionen' => ['kommende' => 'Kommende Turniere', 'beide' => 'Kommende und Resultate früherer', 'resultate' => 'Nur Resultate früherer']])
        @include('admin.bausteine._haken', $p + ['k' => 'band', 'label' => 'Rotes Band «Nächstes Turnier» darüber', 'klasse' => 'sm:col-span-2'])
        <p class="text-xs text-beton sm:col-span-2">Datum, Halle, Text und Spielplan-Link kommen aus den Turnieren, unter Webseite > Turniere.</p>
        @break

    @case('countdown')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel', 'max' => 120])
        @include('admin.bausteine._wahl', $p + ['k' => 'ziel', 'label' => 'Zählt bis', 'optionen' => ['naechstes' => 'Zum nächsten Turnier', 'datum' => 'Zu einem eigenen Datum']])
        @include('admin.bausteine._feld', $p + ['k' => 'datum', 'label' => 'Datum (nur eigenes Datum)', 'art' => 'date'])
        @include('admin.bausteine._feld', $p + ['k' => 'zeit', 'label' => 'Uhrzeit (freiwillig)', 'art' => 'time', 'hilfe' => 'z.B. 09:00 für den Anpfiff.'])
        @break

    @case('sponsoren')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel (freiwillig)', 'max' => 120])
        @include('admin.bausteine._wahl', $p + ['k' => 'anzeige', 'label' => 'Darstellung', 'optionen' => ['band' => 'Logo-Band (alle gleich gross)', 'gross' => 'Hauptsponsor gross, weitere im Raster']])
        <p class="text-xs text-beton sm:col-span-2">Sponsoren und Logos pflegst du unter Webseite > Sponsoren.</p>
        @break

    @case('kontakt')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel (freiwillig)', 'max' => 120, 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'text', 'label' => 'Text', 'art' => 'textarea', 'zeilen' => 5, 'max' => 5000, 'hilfe' => $format, 'klasse' => 'sm:col-span-2', 'platzhalter' => 'z.B. Ansprechpersonen im OK'])
        @include('admin.bausteine._feld', $p + ['k' => 'email', 'label' => 'E-Mail', 'art' => 'email', 'max' => 150, 'platzhalter' => 'ok@...'])
        @include('admin.bausteine._feld', $p + ['k' => 'telefon', 'label' => 'Telefon (freiwillig)', 'max' => 40, 'platzhalter' => '+41 71 ...'])
        @break

    @case('spalten')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel', 'max' => 120])
        @include('admin.bausteine._wahl', $p + ['k' => 'bild_seite', 'label' => 'Bild am PC', 'optionen' => ['rechts' => 'Rechts', 'links' => 'Links']])
        @include('admin.bausteine._feld', $p + ['k' => 'text', 'label' => 'Text', 'art' => 'textarea', 'zeilen' => 6, 'max' => 5000, 'hilfe' => $format, 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._bild', $p + ['klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'knopf_text', 'label' => 'Knopftext (freiwillig)', 'max' => 40])
        @include('admin.bausteine._feld', $p + ['k' => 'knopf_link', 'label' => 'Knopf-Link', 'max' => 300, 'platzhalter' => 'https:// oder /kontakt', 'liste' => true])
        @break

    @case('hero')
        @include('admin.bausteine._bild', $p + ['label' => 'Hintergrundbild (freiwillig)', 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'ueber', 'label' => 'Überzeile', 'max' => 60])
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel', 'art' => 'textarea', 'zeilen' => 2, 'max' => 120])
        @include('admin.bausteine._feld', $p + ['k' => 'text', 'label' => 'Kurzer Text', 'art' => 'textarea', 'zeilen' => 2, 'max' => 500, 'klasse' => 'sm:col-span-2'])
        @include('admin.bausteine._feld', $p + ['k' => 'knopf_text', 'label' => 'Knopftext (freiwillig)', 'max' => 40])
        @include('admin.bausteine._feld', $p + ['k' => 'knopf_link', 'label' => 'Knopf-Link', 'max' => 300, 'platzhalter' => 'https:// oder /spielplan', 'liste' => true])
        @include('admin.bausteine._wahl', $p + ['k' => 'hoehe', 'label' => 'Höhe', 'optionen' => ['normal' => 'Normal', 'gross' => 'Gross']])
        <p class="text-xs text-beton sm:col-span-2 sm:self-end">Mit Bild liegt immer eine nachtblaue Abdeckung darüber, damit die weisse Schrift lesbar bleibt. Ohne Bild gilt die Hintergrundfarbe.</p>
        @break

    @case('faq')
        @include('admin.bausteine._feld', $p + ['k' => 'titel', 'label' => 'Titel (freiwillig)', 'max' => 120, 'klasse' => 'sm:col-span-2', 'platzhalter' => 'z.B. Häufige Fragen'])
        @php $eintraege = $alt ? array_values((array) old('daten.eintraege', [])) : (array) $b->wert('eintraege', []); @endphp
        <div class="sm:col-span-2" x-data="{ eintraege: {{ \Illuminate\Support\Js::from(array_values($eintraege ?: [['frage' => '', 'antwort' => '']])) }} }">
            <template x-for="(e, n) in eintraege" :key="n">
                <div class="mb-3 space-y-2 border-l-2 border-nacht/10 pl-3">
                    <div class="flex items-end gap-2">
                        <div class="flex-1"><label class="feld-label" :for="'b{{ $b->id }}_ff' + n">Frage</label><input :id="'b{{ $b->id }}_ff' + n" type="text" :name="'daten[eintraege][' + n + '][frage]'" x-model="e.frage" maxlength="200" class="feld"></div>
                        <button type="button" class="knopf-leise knopf-klein" x-on:click="eintraege.splice(n, 1)" aria-label="Frage entfernen"><x-icon name="x" class="h-4 w-4" /></button>
                    </div>
                    <div><label class="feld-label" :for="'b{{ $b->id }}_fa' + n">Antwort</label><textarea :id="'b{{ $b->id }}_fa' + n" :name="'daten[eintraege][' + n + '][antwort]'" x-model="e.antwort" rows="3" maxlength="3000" class="feld font-normal"></textarea></div>
                </div>
            </template>
            <button type="button" class="label flex items-center gap-1 text-rot" x-on:click="eintraege.push({ frage: '', antwort: '' })"><x-icon name="plus" class="h-4 w-4" /> Frage hinzufügen</button>
            <p class="mt-1 text-xs text-beton">Antworten: {{ \App\Support\Textformat::HILFE }}</p>
        </div>
        @break

    @case('abstand')
        @include('admin.bausteine._wahl', $p + ['k' => 'groesse', 'label' => 'Grösse', 'optionen' => ['klein' => 'Klein', 'mittel' => 'Mittel', 'gross' => 'Gross']])
        @include('admin.bausteine._haken', $p + ['k' => 'linie', 'label' => 'Mit Trennlinie', 'klasse' => 'sm:pt-6'])
        @break
@endswitch
</div>
