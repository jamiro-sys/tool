<x-app titel="Webseite">
    <x-seitenkopf titel="Webseite" ueber="Admin">
        <x-slot:unter>Was auf {{ preg_replace('#^https?://#', '', url('/')) }} öffentlich steht. Alles bleibt leer, bis ihr es hier ausfüllt.</x-slot:unter>
        <x-slot:aktionen>
            <a href="{{ route('webseite.start') }}" target="_blank" rel="noopener" class="knopf-rahmen"><x-icon name="auge" class="h-4 w-4" /> Webseite ansehen</a>
        </x-slot:aktionen>
    </x-seitenkopf>

    <nav class="mb-6 flex flex-wrap gap-2" aria-label="Bereiche">
        @foreach (['reiter' => 'Reiter und Seiten', 'ankuendigung' => 'Ankündigung', 'texte' => 'Texte und Titelbild', 'turniere' => 'Turniere', 'sponsoren' => 'Sponsoren', 'downloads' => 'Downloads'] as $id => $name)
            <a href="#{{ $id }}" class="knopf-rahmen knopf-klein">{{ $name }}</a>
        @endforeach
    </nav>

    <div class="space-y-6">
        {{-- Reiter und eigene Seiten --}}
        <section id="reiter" class="karte scroll-mt-28">
            <div class="karte-kopf"><h2 class="titel text-sm">Reiter und Seiten</h2>
                <a href="{{ route('admin.webseite.seite.neu') }}" class="knopf-rot knopf-klein"><x-icon name="plus" class="h-4 w-4" /> Neue Seite</a></div>
            <form method="POST" action="{{ route('admin.webseite.reiter') }}">@csrf
                <p class="px-4 pt-3 text-xs text-beton">Reiter erscheinen nach «Position» sortiert, kleine Zahl zuerst. Feste Reiter lassen sich umbenennen, eigene Seiten bearbeitest du über den Stift.</p>
                <ul class="divide-y divide-nacht/5">
                    @foreach ($festeReiter as $r)
                        <li class="grid items-center gap-3 px-4 py-3 sm:grid-cols-[1fr_auto_auto]">
                            <div>
                                <label class="feld-label" for="reiter_{{ $r['schluessel'] }}">Reiter «{{ $r['standard'] }}»</label>
                                <input id="reiter_{{ $r['schluessel'] }}" name="reiter[{{ $r['schluessel'] }}][name]" class="feld" maxlength="40" value="{{ $r['name'] !== $r['standard'] ? $r['name'] : '' }}" placeholder="{{ $r['standard'] }}">
                            </div>
                            <label class="flex items-center gap-2 text-sm sm:pt-5">
                                @if ($r['schluessel'] === 'start')
                                    <input type="checkbox" checked disabled class="h-5 w-5"> Startseite
                                @else
                                    <input type="checkbox" name="reiter[{{ $r['schluessel'] }}][sichtbar]" value="1" class="h-5 w-5" @checked($r['sichtbar'])> Sichtbar
                                @endif
                            </label>
                            <div class="w-24"><label class="feld-label" for="pos_{{ $r['schluessel'] }}">Position</label><input id="pos_{{ $r['schluessel'] }}" type="number" min="0" max="999" name="reiter[{{ $r['schluessel'] }}][sortierung]" class="feld" value="{{ $r['sortierung'] }}"></div>
                        </li>
                    @endforeach
                    @foreach ($seiten as $seite)
                        <li class="grid items-center gap-3 px-4 py-3 sm:grid-cols-[1fr_auto_auto]" data-eigene-seite>
                            <div class="flex items-center justify-between gap-2">
                                <span><span class="label">Eigene Seite</span><span class="block text-sm font-bold">{{ $seite->titel }}</span><span class="text-xs text-beton">/{{ $seite->slug }}@if ($seite->dokumente_count) | {{ $seite->dokumente_count }} {{ $seite->dokumente_count === 1 ? 'Download' : 'Downloads' }}@endif</span></span>
                                <a href="{{ route('admin.webseite.seite.bearbeiten', $seite) }}" class="knopf-leise knopf-klein"><x-icon name="stift" class="h-4 w-4" /> Bearbeiten</a>
                            </div>
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="seiten[{{ $seite->id }}][sichtbar]" value="1" class="h-5 w-5" @checked($seite->sichtbar)> Sichtbar</label>
                            <div class="w-24"><label class="sr-only" for="spos_{{ $seite->id }}">Position</label><input id="spos_{{ $seite->id }}" type="number" min="0" max="999" name="seiten[{{ $seite->id }}][sortierung]" class="feld" value="{{ $seite->sortierung }}"></div>
                        </li>
                    @endforeach
                </ul>
                <div class="border-t border-nacht/10 p-4"><button class="knopf-rot">Reiter speichern</button></div>
            </form>
        </section>

        {{-- Ankuendigung --}}
        <section id="ankuendigung" class="karte scroll-mt-28">
            <div class="karte-kopf"><h2 class="titel text-sm">Ankündigung</h2>@if ($ankuendigung['aktiv'])<span class="marke-erledigt">Sichtbar</span>@else<span class="marke-rahmen">Aus</span>@endif</div>
            <form method="POST" action="{{ route('admin.webseite.ankuendigung') }}" class="grid gap-4 p-4 lg:grid-cols-3">@csrf
                <p class="text-xs text-beton lg:col-span-3">Gelbes Band oben auf allen Seiten, z. B. «Anmeldung offen bis 31. Oktober».</p>
                <div class="lg:col-span-3"><label class="feld-label" for="band_text">Text</label><input id="band_text" name="text" class="feld" maxlength="200" value="{{ old('text', $ankuendigung['text']) }}">@error('text')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
                <div class="lg:col-span-2"><label class="feld-label" for="band_link">Link (freiwillig)</label><input id="band_link" name="link" class="feld" maxlength="300" value="{{ old('link', $ankuendigung['link']) }}" placeholder="https:// oder /internes-hallenturnier">@error('link')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
                <div><label class="feld-label" for="band_linktext">Linktext</label><input id="band_linktext" name="linktext" class="feld" maxlength="40" value="{{ old('linktext', $ankuendigung['linktext']) }}" placeholder="Mehr erfahren"></div>
                <label class="flex items-center gap-2 text-sm lg:col-span-3"><input type="hidden" name="aktiv" value="0"><input type="checkbox" name="aktiv" value="1" class="h-5 w-5" @checked($ankuendigung['aktiv'])> Band anzeigen</label>
                <div class="lg:col-span-3"><button class="knopf-rot">Ankündigung speichern</button></div>
            </form>
        </section>

        {{-- Texte --}}
        <section id="texte" class="karte scroll-mt-28">
            <div class="karte-kopf"><h2 class="titel text-sm">Texte und Titelbild</h2></div>
            <form method="POST" action="{{ route('admin.webseite.titelbild') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-4 border-b border-nacht/10 p-4">@csrf
                @if ($titelbild)<img src="{{ \App\Support\WebseiteBild::url($titelbild) }}" alt="Titelbild" class="h-20 w-36 object-cover">@endif
                <div class="min-w-[220px] flex-1"><label class="feld-label" for="titelbild">Titelbild der Startseite</label><input id="titelbild" type="file" name="bild" accept="image/jpeg,image/png,image/webp" class="feld">
                    <p class="mt-1 text-xs text-beton">Ein eigenes Foto vom Turnier, quer. Wird verkleinert, Standortdaten werden entfernt.</p>@error('bild')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
                <button class="knopf-rot">Hochladen</button>
                @if ($titelbild)<button name="entfernen" value="1" class="knopf-leise"><x-icon name="loeschen" class="h-4 w-4" /> Entfernen</button>@endif
            </form>
            <p class="px-4 pt-3 text-xs text-beton">Formatieren: {{ \App\Support\Textformat::HILFE }}</p>
            <form method="POST" action="{{ route('admin.webseite.texte') }}" class="grid gap-4 p-4 lg:grid-cols-2">@csrf
                @foreach (\App\Support\Webseite::TEXTE as $k => [$label, $hilfe])
                    <div>
                        <label class="feld-label" for="text_{{ $k }}">{{ $label }}</label>
                        <textarea id="text_{{ $k }}" name="{{ $k }}" rows="4" class="feld" maxlength="5000">{{ old($k, $texte[$k]) }}</textarea>
                        <p class="mt-1 text-xs text-beton">{{ $hilfe }}</p>
                    </div>
                @endforeach
                <div>
                    <label class="feld-label" for="email">E-Mail-Adresse des OK</label>
                    <input id="email" type="email" name="email" class="feld" value="{{ old('email', $email) }}" placeholder="z.B. ok@fcmuensterlingen-hallencup.ch">
                    <p class="mt-1 text-xs text-beton">Unter Kontakt als Knopf. Leer lassen, wenn keine Adresse erscheinen soll.</p>
                    @error('email')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror
                </div>
                <div class="lg:col-span-2"><button class="knopf-rot">Texte speichern</button></div>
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
                            <div><label class="feld-label" for="wt_{{ $a->id }}">Text auf der Webseite</label>
                                <textarea id="wt_{{ $a->id }}" name="webseite_text" rows="3" class="feld" maxlength="3000" placeholder="z.B. Kategorien, Spielzeiten, Anmeldeschluss">{{ $a->webseite_text }}</textarea>
                                <p class="mt-1 text-xs text-beton">Formatieren wie bei den Texten. Der Spielplan-Link kommt aus den Links des Turniers (Werkzeug turnieragenda.ch). <a href="{{ route('ausgaben.show', $a) }}" class="underline">Zum Turnier</a></p></div>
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
                    <li class="px-4 py-3" x-data="{ auf: false }">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                @if ($s->logo_pfad)<img src="{{ route('webseite.logo', $s) }}" alt="" class="h-10 w-16 object-contain">@else<span class="flex h-10 w-16 items-center justify-center bg-kreide text-[10px] text-beton">kein Logo</span>@endif
                                <span><span class="block text-sm font-bold">{{ $s->name }}</span>@if ($s->hauptsponsor)<span class="label text-rot">Hauptsponsor</span>@endif</span>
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
                <li class="px-4 py-3" x-data="{ auf: {{ $sponsoren->isEmpty() || $errors->hasAny(['name', 'logo', 'url']) ? 'true' : 'false' }} }">
                    <button type="button" class="label flex items-center gap-2 text-rot" x-on:click="auf = !auf"><x-icon name="plus" class="h-4 w-4" /> Neuer Sponsor</button>
                    <div x-show="auf" x-collapse class="mt-3">@include('admin._sponsor', ['s' => null])</div>
                </li>
            </ul>
        </section>

        {{-- Downloads --}}
        <section id="downloads" class="karte scroll-mt-28">
            <div class="karte-kopf"><h2 class="titel text-sm">Downloads</h2><span class="text-xs text-beton">Dateien aus der Dateiablage freigeben</span></div>
            <ul class="divide-y divide-nacht/5">
                @forelse ($dateien as $d)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <span><span class="block text-sm font-bold">{{ $d->titel }}</span><span class="text-xs text-beton">{{ $d->ressort?->name ?? 'Allgemein' }}@if ($d->ordner) / {{ $d->ordner->name }}@endif | {{ strtoupper(pathinfo((string) $d->pfad, PATHINFO_EXTENSION)) }}</span></span>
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
