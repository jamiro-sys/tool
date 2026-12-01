{{--
    Texteditor wie in Word. $id = Feld-ID, $name = Formularname (oder leer, wenn $aendern/$effekt eine Liste fuellen),
    $html = Startinhalt als HTML, $aendern = JS-Rueckruf, $effekt = JS-Ausdruck fuer Inhalt von aussen.
--}}
@php $knopf = 'texteditor-knopf'; @endphp
<div class="texteditor" x-data="texteditor({{ isset($aendern) ? $aendern['start'] : \Illuminate\Support\Js::from($html ?? '') }}{{ isset($aendern) ? ', '.$aendern['rueckruf'] : '' }})" @isset($effekt) x-effect="setze({{ $effekt }})" @endisset data-texteditor>
    @if (! empty($name))<input type="hidden" name="{{ $name }}" x-ref="feld" value="{{ $html ?? '' }}">@endif
    <div class="texteditor-leiste" role="toolbar" aria-label="Text formatieren" x-on:mousedown="$event.target.closest('button') && $event.preventDefault()">
        <select class="texteditor-wahl w-[7.5rem]" x-model="z.block" x-on:change="block($event.target.value)" aria-label="Absatzart" title="Absatzart">
            <option value="p">Text</option><option value="2">Titel gross</option><option value="3">Titel mittel</option><option value="4">Titel klein</option>
        </select>
        <select class="texteditor-wahl w-[5.5rem]" x-model="z.groesse" x-on:change="groesse($event.target.value)" aria-label="Schriftgrösse" title="Schriftgrösse">
            <option value="">Grösse</option>
            @foreach ([12, 14, 16, 18, 20, 24, 28, 32, 40, 48, 64] as $px)<option value="{{ $px }}px">{{ $px }}</option>@endforeach
        </select>
        <span class="texteditor-trenner"></span>
        <button type="button" class="{{ $knopf }} font-extrabold" :class="z.fett && 'aktiv'" x-on:click="umschalten('fett')" title="Fett (Ctrl+B)" aria-label="Fett">B</button>
        <button type="button" class="{{ $knopf }} italic" :class="z.kursiv && 'aktiv'" x-on:click="umschalten('kursiv')" title="Kursiv (Ctrl+I)" aria-label="Kursiv">I</button>
        <button type="button" class="{{ $knopf }} underline" :class="z.unter && 'aktiv'" x-on:click="umschalten('unter')" title="Unterstrichen (Ctrl+U)" aria-label="Unterstrichen">U</button>
        <button type="button" class="{{ $knopf }} line-through" :class="z.durch && 'aktiv'" x-on:click="umschalten('durch')" title="Durchgestrichen" aria-label="Durchgestrichen">S</button>
        <span class="texteditor-trenner"></span>
        {{-- Schriftfarbe und Markierung: FCM-Farben zuerst, dann jede Farbe --}}
        @foreach (['farbe' => ['Schriftfarbe', 'A'], 'hintergrund' => ['Markierung', 'M']] as $art => [$titel, $zeichen])
            <div class="relative" x-data="{ auf: false }" x-on:click.outside="auf = false">
                <button type="button" class="{{ $knopf }} flex-col gap-0" x-on:click="auf = !auf" title="{{ $titel }}" aria-label="{{ $titel }}">
                    <span class="text-xs font-extrabold leading-none">{{ $zeichen }}</span>
                    <span class="mt-0.5 block h-1 w-4 border border-nacht/20" :style="'background:' + ({{ $art === 'farbe' ? 'z.farbe' : 'z.hg' }} || '{{ $art === 'farbe' ? '#14213D' : 'transparent' }}')"></span>
                </button>
                <div x-show="auf" x-cloak class="texteditor-farben">
                    <p class="mb-2 text-[10px] font-bold uppercase tracking-label text-beton">{{ $titel }}</p>
                    <div class="flex flex-wrap gap-1">
                        <template x-for="[f, n] in farben" :key="f">
                            <button type="button" class="h-7 w-7 border border-nacht/20" :style="'background:' + f" :title="n" :aria-label="n" x-on:click="{{ $art }}(f); auf = false"></button>
                        </template>
                    </div>
                    <label class="mt-2 flex items-center gap-2 text-xs">Andere Farbe <input type="color" class="h-7 w-10 cursor-pointer border border-nacht/20 bg-white p-0" x-on:change="{{ $art }}($event.target.value); auf = false"></label>
                    <button type="button" class="mt-2 text-xs underline" x-on:click="{{ $art }}(''); auf = false">{{ $art === 'farbe' ? 'Standardfarbe' : 'Keine Markierung' }}</button>
                </div>
            </div>
        @endforeach
        <span class="texteditor-trenner"></span>
        @foreach (['left' => ['Links', 'M4 6h16M4 12h10M4 18h14'], 'center' => ['Zentriert', 'M4 6h16M7 12h10M5 18h14'], 'right' => ['Rechts', 'M4 6h16M10 12h10M6 18h14'], 'justify' => ['Blocksatz', 'M4 6h16M4 12h16M4 18h16']] as $a => [$titel, $pfad])
            <button type="button" class="{{ $knopf }}" :class="z.ausrichtung === '{{ $a }}' && 'aktiv'" x-on:click="ausrichten('{{ $a }}')" title="{{ $titel }}" aria-label="{{ $titel }}"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="{{ $pfad }}"/></svg></button>
        @endforeach
        <select class="texteditor-wahl w-[5.5rem]" x-model="z.zeile" x-on:change="zeile($event.target.value)" aria-label="Zeilenabstand" title="Zeilenabstand">
            <option value="">Zeilen</option><option value="1">Eng</option><option value="1.3">1,3</option><option value="1.6">1,6</option><option value="2">Weit</option><option value="2.5">Sehr weit</option>
        </select>
        <span class="texteditor-trenner"></span>
        <button type="button" class="{{ $knopf }}" :class="z.liste && 'aktiv'" x-on:click="umschalten('liste')" title="Aufzählung" aria-label="Aufzählung"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1" fill="currentColor"/><circle cx="4.5" cy="12" r="1" fill="currentColor"/><circle cx="4.5" cy="18" r="1" fill="currentColor"/></svg></button>
        <button type="button" class="{{ $knopf }} text-xs font-bold" :class="z.nummern && 'aktiv'" x-on:click="umschalten('nummern')" title="Nummerierte Liste" aria-label="Nummerierte Liste">1.</button>
        <button type="button" class="{{ $knopf }} text-lg font-extrabold" :class="z.zitat && 'aktiv'" x-on:click="umschalten('zitat')" title="Hervorgehobener Abschnitt" aria-label="Hervorgehobener Abschnitt">"</button>
        <button type="button" class="{{ $knopf }}" :class="z.tabelle && 'aktiv'" x-on:click="z.tabelle || umschalten('tabelle')" title="Tabelle einfügen" aria-label="Tabelle einfügen"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16"/><path d="M3 10h18M3 15h18M10 4v16"/></svg></button>
        <button type="button" class="{{ $knopf }}" x-on:click="umschalten('linie')" title="Trennlinie" aria-label="Trennlinie"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M3 12h18"/></svg></button>
        <span class="texteditor-trenner"></span>
        <button type="button" class="{{ $knopf }} gap-1 px-2 text-xs font-bold" :class="z.link && 'aktiv'" x-on:click="linkDialog('link')" title="Link" aria-label="Link"><x-icon name="link" class="h-4 w-4" /> Link</button>
        <button type="button" class="{{ $knopf }} px-2 text-xs font-bold" x-on:click="linkDialog('knopf')" title="Knopf einfügen" aria-label="Knopf einfügen">Knopf</button>
        <span class="texteditor-trenner"></span>
        <button type="button" class="{{ $knopf }} text-xs" x-on:click="umschalten('weg')" title="Formatierung entfernen" aria-label="Formatierung entfernen"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M6 4h12M12 4l-4 16M4 20l16-16"/></svg></button>
        <button type="button" class="{{ $knopf }}" x-on:click="umschalten('zurueck')" title="Rückgängig (Ctrl+Z)" aria-label="Rückgängig"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M9 14L4 9l5-5"/><path d="M4 9h11a5 5 0 010 10h-3"/></svg></button>
        <button type="button" class="{{ $knopf }}" x-on:click="umschalten('vor')" title="Wiederholen" aria-label="Wiederholen"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M15 14l5-5-5-5"/><path d="M20 9H9a5 5 0 000 10h3"/></svg></button>
    </div>
    {{-- Tabelle bearbeiten, solange der Cursor in einer Tabelle steht --}}
    <div x-show="z.tabelle" x-cloak class="flex flex-wrap items-center gap-1 border-b border-nacht/10 bg-white px-2 py-1 text-xs" x-on:mousedown="$event.target.closest('button') && $event.preventDefault()" data-tabelle-leiste>
        <span class="font-bold uppercase tracking-label text-beton">Tabelle</span>
        <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="umschalten('zeilePlus')">+ Zeile</button>
        <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="umschalten('spaltePlus')">+ Spalte</button>
        <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="umschalten('zeileWeg')">Zeile weg</button>
        <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="umschalten('spalteWeg')">Spalte weg</button>
        <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="umschalten('kopfzeile')">Kopfzeile ein/aus</button>
        <button type="button" class="knopf-leise knopf-klein px-2 hover:text-rot" x-on:click="umschalten('tabelleWeg')">Tabelle löschen</button>
    </div>
    {{-- Link oder Knopf --}}
    <div x-show="linkOffen" x-cloak class="grid gap-2 border-x border-nacht/20 bg-kreide p-3" x-on:keydown.enter.prevent="linkEinfuegen()" x-on:keydown.escape.stop="linkOffen = false">
        <div><label class="feld-label" :for="'{{ $id }}_lt'">Text</label><input :id="'{{ $id }}_lt'" x-model="linkText" class="feld" maxlength="120" :placeholder="linkArt === 'knopf' ? 'z.B. Jetzt anmelden' : 'Leer = Adresse'"></div>
        <div><label class="feld-label" :for="'{{ $id }}_lu'">Adresse</label><input :id="'{{ $id }}_lu'" x-ref="linkUrl" x-model="linkUrl" class="feld" maxlength="300" placeholder="z.B. www.verein.ch, E-Mail oder eine Seite wählen" list="webseite-links"></div>
        <div x-show="linkArt === 'knopf'"><label class="feld-label" :for="'{{ $id }}_ks'">Farbe des Knopfs</label>
            <select :id="'{{ $id }}_ks'" x-model="knopfStil" class="feld"><option value="knopf-rot">Rot</option><option value="knopf-nacht">Nachtblau</option><option value="knopf-rahmen">Weiss mit Rahmen</option></select></div>
        <p x-show="fehler" x-text="fehler" class="text-xs text-rot"></p>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="knopf-rot knopf-klein" x-on:click="linkEinfuegen()" x-text="linkArt === 'knopf' ? 'Knopf einfügen' : 'Link setzen'"></button>
            <button type="button" class="knopf-leise knopf-klein" x-show="z.link" x-on:click="linkEntfernen()">Link entfernen</button>
            <button type="button" class="knopf-leise knopf-klein" x-on:click="linkOffen = false">Abbrechen</button>
        </div>
    </div>
    <div id="{{ $id }}" x-ref="flaeche" class="texteditor-flaeche" style="min-height: {{ $hoehe ?? 8 }}rem"></div>
    <p x-show="!bereit" class="px-3 pb-2 text-xs text-beton">Editor lädt ...</p>
</div>
