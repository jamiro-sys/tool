<x-app titel="Webseite">
    <x-seitenkopf titel="Webseite" ueber="Admin">
        <x-slot:unter>Was auf {{ preg_replace('#^https?://#', '', url('/')) }} öffentlich steht. Alles bleibt leer, bis ihr es hier ausfüllt.</x-slot:unter>
        <x-slot:aktionen>
            <a href="{{ route('webseite.start') }}" target="_blank" rel="noopener" class="knopf-rahmen"><x-icon name="auge" class="h-4 w-4" /> Webseite ansehen</a>
            <a href="{{ route('webseite.start') }}?gestalten=1" class="knopf-rot"><x-icon name="stift" class="h-4 w-4" /> Webseite gestalten</a>
        </x-slot:aktionen>
    </x-seitenkopf>

    <nav class="mb-6 flex flex-wrap gap-2" aria-label="Bereiche">
        @foreach (['seiten' => 'Seiten und Reiter', 'kopf' => 'Kopf- und Fusszeile', 'ankuendigung' => 'Ankündigung', 'turniere' => 'Turniere', 'sponsoren' => 'Sponsoren', 'downloads' => 'Downloads'] as $id => $name)
            <a href="#{{ $id }}" class="knopf-rahmen knopf-klein">{{ $name }}</a>
        @endforeach
    </nav>

    <div class="space-y-6">
        {{-- Seiten: feste Reiter, eigene Seiten, Impressum und Datenschutz --}}
        <section id="seiten" class="karte scroll-mt-28">
            <div class="karte-kopf"><h2 class="titel text-sm">Seiten und Reiter</h2>
                <a href="{{ route('admin.webseite.seite.neu') }}" class="knopf-rot knopf-klein"><x-icon name="plus" class="h-4 w-4" /> Neue Seite</a></div>
            <form method="POST" action="{{ route('admin.webseite.reiter') }}">@csrf
                <p class="px-4 pt-3 text-xs text-beton">Jede Seite besteht aus Bausteinen (Text, Bilder, Galerie, Video, Turniere, ...). «Gestalten» öffnet die Seite so, wie Besucher sie sehen: Bereich anklicken, rechts bearbeiten, mit «Hier einfügen» Neues dazwischen setzen. Reiter erscheinen nach «Position» sortiert, kleine Zahl zuerst.</p>
                <ul class="divide-y divide-nacht/5">
                    @foreach ($festeReiter as $r)
                        <li class="grid grid-cols-[auto_1fr] items-end gap-3 px-4 py-3 sm:grid-cols-[1fr_auto_auto_auto]" data-seite="{{ $r['schluessel'] }}">
                            <div class="col-span-2 sm:col-span-1">
                                <label class="feld-label" for="reiter_{{ $r['schluessel'] }}">Reiter «{{ $r['standard'] }}»</label>
                                <input id="reiter_{{ $r['schluessel'] }}" name="reiter[{{ $r['schluessel'] }}][name]" class="feld" maxlength="30" value="{{ $r['name'] !== $r['standard'] ? $r['name'] : '' }}" placeholder="{{ $r['standard'] }}">
                            </div>
                            <label class="flex min-h-[44px] items-center gap-2 text-sm">
                                @if ($r['schluessel'] === 'start')
                                    <input type="checkbox" checked disabled class="h-5 w-5"> Startseite
                                @else
                                    <input type="checkbox" name="reiter[{{ $r['schluessel'] }}][sichtbar]" value="1" class="h-5 w-5" @checked($r['sichtbar'])> Sichtbar
                                @endif
                            </label>
                            <div class="w-24"><label class="feld-label" for="pos_{{ $r['schluessel'] }}">Position</label><input id="pos_{{ $r['schluessel'] }}" type="number" min="0" max="999" name="reiter[{{ $r['schluessel'] }}][sortierung]" class="feld" value="{{ $r['sortierung'] }}"></div>
                            <a href="{{ route($r['route']) }}?gestalten=1" class="knopf-rot col-span-2 sm:col-span-1" data-gestalten-link><x-icon name="stift" class="h-4 w-4" /> Gestalten</a>
                        </li>
                    @endforeach
                    @foreach ($seiten as $seite)
                        <li class="grid grid-cols-[auto_1fr] items-end gap-3 px-4 py-3 sm:grid-cols-[1fr_auto_auto_auto]" data-eigene-seite>
                            <div class="col-span-2 sm:col-span-1">
                                <span class="label">Eigene Seite</span><span class="block text-sm font-bold">{{ $seite->titel }}</span><span class="text-xs text-beton">/{{ $seite->slug }}</span>
                            </div>
                            <label class="flex min-h-[44px] items-center gap-2 text-sm"><input type="checkbox" name="seiten[{{ $seite->id }}][sichtbar]" value="1" class="h-5 w-5" @checked($seite->sichtbar)> Sichtbar</label>
                            <div class="w-24"><label class="feld-label" for="spos_{{ $seite->id }}">Position</label><input id="spos_{{ $seite->id }}" type="number" min="0" max="999" name="seiten[{{ $seite->id }}][sortierung]" class="feld" value="{{ $seite->sortierung }}"></div>
                            <a href="{{ route('webseite.seite', $seite->slug) }}?gestalten=1" class="knopf-rot col-span-2 sm:col-span-1" data-gestalten-link><x-icon name="stift" class="h-4 w-4" /> Gestalten</a>
                        </li>
                    @endforeach
                    @foreach (\App\Support\Webseite::RECHTLICHES as $k => [$route, $rName])
                        <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3" data-seite="{{ $k }}">
                            <span><span class="label">Fusszeile</span><span class="block text-sm font-bold">{{ $rName }}</span><span class="text-xs text-beton">{{ ($anzahl[$k] ?? 0) ? 'verlinkt in der Fusszeile' : 'leer, erscheint noch nicht' }}</span></span>
                            <a href="{{ route($route) }}?gestalten=1" class="knopf-rot" data-gestalten-link><x-icon name="stift" class="h-4 w-4" /> Gestalten</a>
                        </li>
                    @endforeach
                </ul>
                <div class="border-t border-nacht/10 p-4"><button class="knopf-rot">Reiter speichern</button></div>
            </form>
        </section>

        {{-- Kopf- und Fusszeile --}}
        <section id="kopf" class="karte scroll-mt-28">
            <div class="karte-kopf"><h2 class="titel text-sm">Kopf- und Fusszeile</h2></div>
            <form method="POST" action="{{ route('admin.webseite.kopf') }}" class="grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-3">@csrf
                <fieldset class="sm:col-span-2 lg:col-span-3" data-kopf-stil><legend class="feld-label">Aussehen des Kopfs</legend>
                    <div class="mt-1 grid gap-2 sm:grid-cols-2">
                        @foreach (\App\Support\Webseite::KOPF_STILE as $k => $sName)
                            <label class="flex cursor-pointer items-start gap-3 border border-nacht/15 bg-white p-3 has-[:checked]:border-rot has-[:checked]:bg-rot-hell">
                                <input type="radio" name="stil" value="{{ $k }}" class="mt-1 accent-rot" @checked(old('stil', $kopf['stil']) === $k)>
                                <span class="text-sm">{{ $sName }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
                @foreach (['zeile1' => ['Kopfzeile oben (klein)', 30], 'zeile2' => ['Kopfzeile Titel (gross)', 30], 'zeile3' => ['Kopfzeile unten (nur bei «Anstoss»)', 40]] as $k => [$label, $max])
                    <div><label class="feld-label" for="kopf_{{ $k }}">{{ $label }}</label><input id="kopf_{{ $k }}" name="{{ $k }}" class="feld" maxlength="{{ $max }}" value="{{ old($k, $kopf[$k] !== \App\Support\Webseite::KOPF_STANDARD[$k] ? $kopf[$k] : '') }}" placeholder="{{ \App\Support\Webseite::KOPF_STANDARD[$k] }}">@error($k)<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
                @endforeach
                <div class="sm:col-span-2 lg:col-span-3"><label class="feld-label" for="kopf_fuss">Text in der Fusszeile</label><input id="kopf_fuss" name="fuss" class="feld" maxlength="150" value="{{ old('fuss', $kopf['fuss'] !== \App\Support\Webseite::KOPF_STANDARD['fuss'] ? $kopf['fuss'] : '') }}" placeholder="{{ \App\Support\Webseite::KOPF_STANDARD['fuss'] }}"></div>
                <div class="sm:col-span-2"><label class="feld-label" for="kopf_kontakt">Kontakt in der Fusszeile</label><textarea id="kopf_kontakt" name="kontakt" rows="3" class="feld" maxlength="300" placeholder="z. B. Verein, Postfach, PLZ und Ort">{{ old('kontakt', $kopf['kontakt']) }}</textarea>@error('kontakt')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
                <div><label class="feld-label" for="kopf_email">E-Mail in der Fusszeile</label><input id="kopf_email" name="email" type="email" class="feld" maxlength="150" value="{{ old('email', $kopf['email']) }}">@error('email')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
                <p class="text-xs text-beton sm:col-span-2 lg:col-span-3">Leer = Standard. Kontakt und E-Mail erscheinen nur, wenn du sie einträgst. Das Vereinslogo in der Kopfzeile und das Favicon bleiben immer gleich.</p>
                @foreach (\App\Support\Webseite::SOCIAL as $k => [$sName, $hosts])
                    <div><label class="feld-label" for="social_{{ $k }}">{{ $sName }}</label><input id="social_{{ $k }}" name="social[{{ $k }}]" type="url" class="feld" maxlength="300" value="{{ old('social.'.$k, $social[$k] ?? '') }}" placeholder="https://{{ $hosts[0] ?? 'www.fcmuensterlingen.ch' }}/...">@error('social.'.$k)<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
                @endforeach
                <p class="text-xs text-beton sm:col-span-2 lg:col-span-3">Ausgefüllte Netzwerke erscheinen als Symbol in der Fusszeile. Impressum und Datenschutz bearbeitest du oben unter Seiten.</p>
                <div class="sm:col-span-2 lg:col-span-3"><button class="knopf-rot">Kopf- und Fusszeile speichern</button></div>
            </form>
        </section>

        {{-- Ankuendigung --}}
        <section id="ankuendigung" class="karte scroll-mt-28">
            <div class="karte-kopf"><h2 class="titel text-sm">Ankündigung</h2>@if ($ankuendigung['aktiv'])<span class="marke-erledigt">Sichtbar</span>@else<span class="marke-rahmen">Aus</span>@endif</div>
            <form method="POST" action="{{ route('admin.webseite.ankuendigung') }}" class="grid gap-4 p-4 lg:grid-cols-3">@csrf
                <p class="text-xs text-beton lg:col-span-3">Rosé Band oben auf allen Seiten, z. B. «Anmeldung offen bis 31. Oktober».</p>
                <div class="lg:col-span-3"><label class="feld-label" for="band_text">Text</label><input id="band_text" name="text" class="feld" maxlength="200" value="{{ old('text', $ankuendigung['text']) }}">@error('text')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
                <div class="lg:col-span-2"><label class="feld-label" for="band_link">Link (freiwillig)</label><input id="band_link" name="link" class="feld" data-link maxlength="300" value="{{ old('link', $ankuendigung['link']) }}" placeholder="https:// oder /internes-hallenturnier">@error('link')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
                <div><label class="feld-label" for="band_linktext">Linktext</label><input id="band_linktext" name="linktext" class="feld" maxlength="40" value="{{ old('linktext', $ankuendigung['linktext']) }}" placeholder="Mehr erfahren"></div>
                <label class="flex items-center gap-2 text-sm lg:col-span-3"><input type="hidden" name="aktiv" value="0"><input type="checkbox" name="aktiv" value="1" class="h-5 w-5" @checked(old('aktiv', $ankuendigung['aktiv']))> Band anzeigen</label>
                <div class="lg:col-span-3"><button class="knopf-rot">Ankündigung speichern</button></div>
            </form>
        </section>


        {{-- Turniere --}}
        <section id="turniere" class="karte scroll-mt-28">
            <div class="karte-kopf"><h2 class="titel text-sm">Turniere</h2><span class="text-xs text-beton">Datum und Halle kommen aus dem Turnier</span></div>
            <ul class="divide-y divide-nacht/5">
                @forelse ($turniere as $a)
                    <li class="px-4 py-4" x-data="{ auf: false }">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-bold">{{ $a->titel }}</p>
                                <p class="text-xs text-beton">{{ $a->webseiteDatum() }}@if ($a->halle) | {{ $a->halle->name }}@endif</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($a->auf_webseite)<span class="marke-erledigt">Auf der Webseite</span>@else<span class="marke-rahmen">Versteckt</span>@endif
                                @if (! $a->spielplanLink())<span class="marke-rahmen" title="Unter Turnier > Links einen Link mit Werkzeug turnieragenda.ch hinzufügen">Kein Spielplan-Link</span>@endif
                                <button type="button" class="knopf-leise knopf-klein" x-on:click="auf = !auf"><x-icon name="stift" class="h-4 w-4" /> Bearbeiten</button>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('admin.webseite.turnier', $a) }}" x-show="auf" x-collapse x-cloak class="mt-3 space-y-3">@csrf
                            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="auf_webseite" value="0"><input type="checkbox" name="auf_webseite" value="1" class="h-5 w-5" @checked($a->auf_webseite)> Auf der Webseite zeigen</label>
                            <div><p class="feld-label">Text auf der Webseite</p>
                                @include('admin.bausteine._editor', ['id' => 'wt_'.$a->id, 'name' => 'webseite_text', 'html' => \App\Support\Textformat::fuerEditor($a->webseite_text), 'hoehe' => 5])
                                <p class="mt-1 text-xs text-beton">Text markieren und oben formatieren, z.B. Kategorien, Spielzeiten, Anmeldeschluss. Der Spielplan-Link kommt aus den Links des Turniers (Werkzeug turnieragenda.ch). <a href="{{ route('ausgaben.show', $a) }}" class="underline">Zum Turnier</a></p></div>
                            <button class="knopf-rot">Speichern</button>
                        </form>
                    </li>
                @empty
                    <li class="px-4 py-5 text-sm text-beton">Noch keine Turniere angelegt.</li>
                @endforelse
            </ul>
        </section>

        {{-- Sponsoren --}}
        <section id="sponsoren" class="karte scroll-mt-28">
            <div class="karte-kopf"><h2 class="titel text-sm">Sponsoren</h2><span class="text-xs text-beton">{{ $sponsoren->count() }}</span></div>
            <ul class="divide-y divide-nacht/5">
                @foreach ($sponsoren as $s)
                    <li class="px-4 py-3" x-data="{ auf: {{ (string) old('_sponsor') === (string) $s->id && $errors->any() ? 'true' : 'false' }} }">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                @if ($s->logo_pfad)<img src="{{ route('webseite.logo', $s) }}" alt="" class="h-10 w-16 object-contain">@else<span class="flex h-10 w-16 items-center justify-center bg-kreide text-[10px] text-beton">kein Logo</span>@endif
                                <span><span class="block text-sm font-bold">{{ $s->name }}</span>@if ($s->hauptsponsor)<span class="label text-rot">Hauptsponsor</span>@elseif ($s->gruppe)<span class="label">{{ $s->gruppe }}</span>@endif</span>
                            </div>
                            <button type="button" class="knopf-leise knopf-klein" x-on:click="auf = !auf"><x-icon name="stift" class="h-4 w-4" /> Bearbeiten</button>
                        </div>
                        <div x-show="auf" x-collapse x-cloak class="mt-3">
                            @include('admin._sponsor', ['s' => $s])
                            <form method="POST" action="{{ route('admin.webseite.sponsor.loeschen', $s) }}" class="mt-2" onsubmit="return confirm({{ \Illuminate\Support\Js::from($s->name.' von der Webseite löschen?') }})">@csrf @method('DELETE')
                                <button class="label flex items-center gap-1 text-beton hover:text-rot"><x-icon name="loeschen" class="h-4 w-4" /> Löschen</button>
                            </form>
                        </div>
                    </li>
                @endforeach
                <datalist id="sponsor-gruppen">@foreach ($sponsoren->pluck('gruppe')->filter()->unique() as $g)<option value="{{ $g }}"></option>@endforeach</datalist>
                <li class="px-4 py-3" x-data="{ auf: {{ $sponsoren->isEmpty() || (old('_sponsor') === 'neu' && $errors->any()) ? 'true' : 'false' }} }">
                    <button type="button" class="label flex items-center gap-2 text-rot" x-on:click="auf = !auf"><x-icon name="plus" class="h-4 w-4" /> Neuer Sponsor</button>
                    <div x-show="auf" x-collapse class="mt-3">@include('admin._sponsor', ['s' => null])</div>
                </li>
            </ul>
        </section>

        {{-- Downloads --}}
        <section id="downloads" class="karte scroll-mt-28">
            <div class="karte-kopf"><h2 class="titel text-sm">Downloads</h2><span class="text-xs text-beton">Dateien aus der Dateiablage freigeben</span></div>
            @php $verwendung = \App\Support\Bausteine::downloadVerwendung(); @endphp
            <p class="px-4 pt-3 text-xs text-beton">«Auf die Webseite» zeigt eine Datei in allen Downloads-Bausteinen mit «Alle freigegebenen». Dateien in einer eigenen Auswahl eines Bausteins sind dort ohnehin herunterladbar.</p>
            <ul class="divide-y divide-nacht/5">
                @forelse ($dateien as $d)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <span><span class="block text-sm font-bold">{{ $d->titel }}</span><span class="text-xs text-beton">{{ $d->ressort?->name ?? 'Allgemein' }}@if ($d->ordner) / {{ $d->ordner->name }}@endif | {{ $d->endung() }}</span>
                            @if (! empty($verwendung[$d->id]))<span class="mt-1 block"><span class="marke-rahmen">Im Baustein auf: {{ implode(', ', $verwendung[$d->id]) }}</span></span>@endif</span>
                        <form method="POST" action="{{ route('admin.webseite.download', $d) }}">@csrf
                            <input type="hidden" name="oeffentlich" value="{{ $d->oeffentlich ? 0 : 1 }}">
                            @if ($d->oeffentlich)
                                <button class="knopf-rahmen knopf-klein"><x-icon name="x" class="h-4 w-4" /> Von der Webseite nehmen</button>
                            @else
                                <button class="knopf-leise knopf-klein"><x-icon name="upload" class="h-4 w-4" /> Auf die Webseite</button>
                            @endif
                        </form>
                    </li>
                @empty
                    <li class="px-4 py-5 text-sm text-beton">Noch keine Dateien in der <a href="{{ route('dateien.index') }}" class="underline">Dateiablage</a>. Reglement oder Ausschreibung dort hochladen und hier freigeben.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-app>
