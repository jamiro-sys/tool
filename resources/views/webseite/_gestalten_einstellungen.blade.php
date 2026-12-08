{{--
    Einstellungen der ganzen Webseite direkt im Gestalter: Seite, Seiten und Reiter, Kopf und Fuss, Ankuendigung,
    Turniere und Sponsoren. Alles ohne Wechsel ins OK-Tool. Jedes Formular kehrt nach dem Speichern hierher zurueck.
--}}
@php
    $hier = request()->getPathInfo();
    $eigeneSeite = str_starts_with($schluessel, 'seite-') ? \App\Models\WebseiteSeite::find((int) substr($schluessel, 6)) : null;
    $meta = \App\Support\Webseite::meta($schluessel);
    $kopf = \App\Support\Webseite::kopf();
    $social = (array) \App\Models\Einstellung::wertSicher('webseite.social', []);
    $ankuendigung = \App\Support\Webseite::ankuendigung();
    $festeReiter = \App\Support\Webseite::festeReiter()->sortBy('sortierung');
    $eigeneSeiten = \App\Models\WebseiteSeite::orderBy('sortierung')->orderBy('titel')->get();
    $wTurniere = \App\Models\WebseiteTurnier::orderByDesc('datum_von')->get();
    $sponsoren = \App\Models\Sponsor::reihenfolge()->get();
    // Turnier aus dem OK-Tool nur als Vorschlag zum Erfassen, gespeichert wird eine eigene Kopie
    $okTurniere = \App\Models\Ausgabe::with('turnier')->orderByDesc('datum_von')->get();
    $vorschlag = request('von_turnier') ? \App\Models\Ausgabe::find((int) request('von_turnier')) : null;
    $neuWerte = $vorschlag ? \App\Models\WebseiteTurnier::ausAusgabe($vorschlag) : [];
    $menue = [
        'seite' => ['Diese Seite', 'Name, Adresse, sichtbar, Suchmaschinen'],
        'seiten' => ['Seiten und Reiter', 'Reihenfolge, Namen, neue Seite'],
        'kopf' => ['Kopf und Fuss', 'Aussehen, Kontakt, soziale Netzwerke'],
        'ankuendigung' => ['Ankündigung', 'Band oben auf allen Seiten'],
        'turniere' => ['Turniere', $wTurniere->count().' auf der Webseite erfasst'],
        'sponsoren' => ['Sponsoren', $sponsoren->count().' Sponsoren mit Logo'],
    ];
    $panelOffen = fn (string $p) => '$store.gestalten.panel === '.\Illuminate\Support\Js::from($p);
@endphp

@foreach (array_merge(['menu' => ['Webseite', '']], $menue) as $p => [$pTitel])
    <aside x-show="{{ $panelOffen($p) }}" x-cloak x-transition.opacity class="gestalten-panel" role="dialog" aria-label="{{ $pTitel }}" data-panel="{{ $p }}"
           x-on:keydown.escape.window="{{ $panelOffen($p) }} && $store.gestalten.schliessen()">
        <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-nacht/10 bg-white px-4 py-3">
            <div class="flex items-center gap-2">
                @if ($p !== 'menu')
                    <button type="button" class="knopf-leise knopf-klein px-2" x-on:click="$store.gestalten.zeige('menu')" aria-label="Zurück zur Übersicht"><x-icon name="pfeil" class="h-4 w-4 rotate-180" /></button>
                @endif
                <h2 class="titel text-sm">{{ $pTitel }}</h2>
            </div>
            <button type="button" class="knopf-leise knopf-klein" x-on:click="$store.gestalten.schliessen()" aria-label="Schliessen"><x-icon name="x" class="h-4 w-4" /></button>
        </div>

        @if ($errors->any() && old('_panel') === $p)
            <div class="mx-4 mt-4 border-l-4 border-rot bg-rot-hell px-3 py-2 text-xs" data-fehler><p class="font-bold">Nicht gespeichert, bitte prüfen:</p>
                <ul class="mt-1 list-disc pl-4">@foreach (collect($errors->all())->unique() as $fehler)<li>{{ $fehler }}</li>@endforeach</ul></div>
        @endif

        @switch($p)
            @case('menu')
                <p class="px-4 pt-4 text-xs text-beton">Alles für die Webseite stellst du hier ein. Bausteine bearbeitest du direkt auf der Seite: anklicken, rechts ändern, speichern.</p>
                <ul class="mt-3 divide-y divide-nacht/10 border-y border-nacht/10" data-webseite-menue>
                    @foreach ($menue as $mp => [$mTitel, $mText])
                        <li><button type="button" class="flex w-full items-center justify-between gap-3 px-4 py-3.5 text-left hover:bg-kreide" x-on:click="$store.gestalten.zeige('{{ $mp }}')" data-menue="{{ $mp }}">
                            <span><span class="block text-sm font-bold">{{ $mTitel }}</span><span class="block text-xs text-beton">{{ $mText }}</span></span>
                            <x-icon name="pfeil" class="h-4 w-4 text-rot" /></button></li>
                    @endforeach
                </ul>
                <div class="p-4"><a href="{{ route('start') }}" class="knopf-rahmen w-full justify-center">Zum OK-Tool</a></div>
                @break

            @case('seite')
                <div class="space-y-6 p-4">
                    @if ($eigeneSeite)
                        <form method="POST" action="{{ route('admin.webseite.seite.speichern', $eigeneSeite) }}" class="space-y-4" data-seite-formular>@csrf
                            <input type="hidden" name="_panel" value="seite"><input type="hidden" name="zurueck" value="{{ $hier }}">
                            <div><label class="feld-label" for="ps_titel">Titel und Name des Reiters</label><input id="ps_titel" name="titel" class="feld" required maxlength="30" value="{{ old('titel', $eigeneSeite->titel) }}"></div>
                            <div><label class="feld-label" for="ps_slug">Adresse</label>
                                <div class="flex items-center"><span class="shrink-0 pr-1 text-sm text-beton">/</span><input id="ps_slug" name="slug" class="feld" maxlength="60" value="{{ old('slug', $eigeneSeite->slug) }}"></div>
                                <p class="mt-1 text-xs text-beton">Alte Links auf die bisherige Adresse funktionieren weiter.</p></div>
                            <div class="flex items-end gap-4">
                                <div class="w-24"><label class="feld-label" for="ps_pos">Position</label><input id="ps_pos" type="number" min="0" max="999" name="sortierung" class="feld" value="{{ old('sortierung', $eigeneSeite->sortierung) }}"></div>
                                <label class="flex min-h-[44px] items-center gap-2 text-sm font-bold"><input type="checkbox" name="sichtbar" value="1" class="h-5 w-5" @checked(old('sichtbar', $eigeneSeite->sichtbar))> Sichtbar</label>
                            </div>
                            <button class="knopf-rot w-full">Seite speichern</button>
                        </form>
                    @elseif (isset(\App\Support\Webseite::RECHTLICHES[$schluessel]))
                        <p class="text-xs text-beton">Diese Seite ist in der Fusszeile verlinkt, sobald sie einen sichtbaren Baustein hat.</p>
                    @else
                        <p class="text-xs text-beton">Fester Reiter. Name, Position und Sichtbarkeit änderst du unter <button type="button" class="underline" x-on:click="$store.gestalten.zeige('seiten')">Seiten und Reiter</button>.</p>
                    @endif

                    <form method="POST" action="{{ route('admin.webseite.meta', $schluessel) }}" class="space-y-3 border-t border-nacht/10 pt-4">@csrf
                        <input type="hidden" name="_panel" value="seite"><input type="hidden" name="zurueck" value="{{ $hier }}">
                        <p class="titel text-sm">Suchmaschinen</p>
                        <div><label class="feld-label" for="ps_seo_titel">Titel im Browser und bei Google</label><input id="ps_seo_titel" name="seo_titel" class="feld" maxlength="70" value="{{ old('seo_titel', $meta['seo_titel']) }}" placeholder="{{ $name }} | Raiffeisen-Hallencup FC Münsterlingen"></div>
                        <div><label class="feld-label" for="ps_seo_text">Beschreibung (bis 160 Zeichen)</label><textarea id="ps_seo_text" name="seo_beschreibung" rows="3" class="feld font-normal" maxlength="160">{{ old('seo_beschreibung', $meta['seo_beschreibung']) }}</textarea></div>
                        <p class="text-xs text-beton">Leer = Standardtitel und -beschreibung der Webseite.</p>
                        <button class="knopf-rot">Speichern</button>
                    </form>

                    @if ($eigeneSeite)
                        <form method="POST" action="{{ route('admin.webseite.seite.loeschen', $eigeneSeite) }}" class="border-t border-nacht/10 pt-4" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Seite «'.$eigeneSeite->titel.'» mit allen Bausteinen löschen?') }})">@csrf @method('DELETE')
                            <button class="label flex items-center gap-1 text-beton hover:text-rot"><x-icon name="loeschen" class="h-4 w-4" /> Seite löschen</button>
                        </form>
                    @endif
                </div>
                @break

            @case('seiten')
                <form method="POST" action="{{ route('admin.webseite.reiter') }}">@csrf
                    <input type="hidden" name="_panel" value="seiten"><input type="hidden" name="zurueck" value="{{ $hier }}">
                    <p class="px-4 pt-4 text-xs text-beton">Reiter erscheinen nach Position sortiert, kleine Zahl zuerst. Leerer Name = Standardname.</p>
                    <ul class="mt-2 divide-y divide-nacht/5" data-reiter-liste>
                        @foreach ($festeReiter as $r)
                            <li class="space-y-2 px-4 py-3" data-seite="{{ $r['schluessel'] }}">
                                <div class="flex items-end gap-2">
                                    <div class="min-w-0 flex-1"><label class="feld-label" for="pr_{{ $r['schluessel'] }}">Reiter «{{ $r['standard'] }}»</label>
                                        <input id="pr_{{ $r['schluessel'] }}" name="reiter[{{ $r['schluessel'] }}][name]" class="feld" maxlength="30" value="{{ $r['name'] !== $r['standard'] ? $r['name'] : '' }}" placeholder="{{ $r['standard'] }}"></div>
                                    <div class="w-20"><label class="feld-label" for="pp_{{ $r['schluessel'] }}">Position</label><input id="pp_{{ $r['schluessel'] }}" type="number" min="0" max="999" name="reiter[{{ $r['schluessel'] }}][sortierung]" class="feld" value="{{ $r['sortierung'] }}"></div>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <label class="flex items-center gap-2 text-sm">
                                        @if ($r['schluessel'] === 'start')<input type="checkbox" checked disabled class="h-5 w-5"> Startseite
                                        @else<input type="checkbox" name="reiter[{{ $r['schluessel'] }}][sichtbar]" value="1" class="h-5 w-5" @checked($r['sichtbar'])> Sichtbar @endif
                                    </label>
                                    <a href="{{ route($r['route']) }}?gestalten=1" class="label text-rot hover:underline" data-gestalten-link>Gestalten</a>
                                </div>
                            </li>
                        @endforeach
                        @foreach ($eigeneSeiten as $s)
                            <li class="space-y-2 px-4 py-3" data-eigene-seite>
                                <div class="flex items-end gap-2">
                                    <div class="min-w-0 flex-1"><span class="feld-label">Eigene Seite</span><span class="block truncate text-sm font-bold">{{ $s->titel }}</span><span class="text-xs text-beton">/{{ $s->slug }}</span></div>
                                    <div class="w-20"><label class="feld-label" for="psp_{{ $s->id }}">Position</label><input id="psp_{{ $s->id }}" type="number" min="0" max="999" name="seiten[{{ $s->id }}][sortierung]" class="feld" value="{{ $s->sortierung }}"></div>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="seiten[{{ $s->id }}][sichtbar]" value="1" class="h-5 w-5" @checked($s->sichtbar)> Sichtbar</label>
                                    <a href="{{ route('webseite.seite', $s->slug) }}?gestalten=1" class="label text-rot hover:underline" data-gestalten-link>Gestalten</a>
                                </div>
                            </li>
                        @endforeach
                        @foreach (\App\Support\Webseite::RECHTLICHES as $k => [$route, $rName])
                            <li class="flex items-center justify-between gap-2 px-4 py-3" data-seite="{{ $k }}">
                                <span><span class="feld-label">Fusszeile</span><span class="block text-sm font-bold">{{ $rName }}</span></span>
                                <a href="{{ route($route) }}?gestalten=1" class="label text-rot hover:underline" data-gestalten-link>Gestalten</a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="border-t border-nacht/10 p-4"><button class="knopf-rot w-full">Reiter speichern</button></div>
                </form>
                <form method="POST" action="{{ route('admin.webseite.seite.speichern') }}" class="space-y-3 border-t-4 border-kreide p-4" data-neue-seite>@csrf
                    <input type="hidden" name="_panel" value="seiten"><input type="hidden" name="zurueck" value="{{ $hier }}">
                    <p class="titel text-sm">Neue Seite</p>
                    <div><label class="feld-label" for="pn_titel">Titel und Name des Reiters</label><input id="pn_titel" name="titel" class="feld" required maxlength="30" value="{{ old('_panel') === 'seiten' ? old('titel') : '' }}" placeholder="z.B. Internes Hallenturnier"></div>
                    <input type="hidden" name="sortierung" value="60">
                    <p class="text-xs text-beton">Die Seite ist zuerst versteckt. Du gestaltest sie direkt danach und schaltest sie unter «Diese Seite» sichtbar.</p>
                    <button class="knopf-rot w-full"><x-icon name="plus" class="h-4 w-4" /> Seite anlegen</button>
                </form>
                @break

            @case('kopf')
                <form method="POST" action="{{ route('admin.webseite.kopf') }}" class="space-y-4 p-4" data-kopf-formular>@csrf
                    <input type="hidden" name="_panel" value="kopf"><input type="hidden" name="zurueck" value="{{ $hier }}">
                    <fieldset data-kopf-stil><legend class="feld-label">Aussehen des Kopfs</legend>
                        <div class="mt-1 grid gap-2">
                            @foreach (\App\Support\Webseite::KOPF_STILE as $k => $sName)
                                <label class="flex cursor-pointer items-start gap-3 border border-nacht/15 bg-white p-3 has-[:checked]:border-rot has-[:checked]:bg-rot-hell">
                                    <input type="radio" name="stil" value="{{ $k }}" class="mt-1 accent-rot" @checked(old('stil', $kopf['stil']) === $k)><span class="text-sm">{{ $sName }}</span></label>
                            @endforeach
                        </div>
                    </fieldset>
                    @foreach (['zeile1' => ['Kopfzeile oben (klein)', 30], 'zeile2' => ['Kopfzeile Titel (gross)', 30], 'zeile3' => ['Kopfzeile unten (nur bei «Anstoss»)', 40]] as $k => [$label, $max])
                        <div><label class="feld-label" for="pk_{{ $k }}">{{ $label }}</label><input id="pk_{{ $k }}" name="{{ $k }}" class="feld" maxlength="{{ $max }}" value="{{ old($k, $kopf[$k] !== \App\Support\Webseite::KOPF_STANDARD[$k] ? $kopf[$k] : '') }}" placeholder="{{ \App\Support\Webseite::KOPF_STANDARD[$k] }}"></div>
                    @endforeach
                    <div><label class="feld-label" for="pk_fuss">Text in der Fusszeile</label><input id="pk_fuss" name="fuss" class="feld" maxlength="150" value="{{ old('fuss', $kopf['fuss'] !== \App\Support\Webseite::KOPF_STANDARD['fuss'] ? $kopf['fuss'] : '') }}" placeholder="{{ \App\Support\Webseite::KOPF_STANDARD['fuss'] }}"></div>
                    <div><label class="feld-label" for="pk_kontakt">Kontakt in der Fusszeile</label><textarea id="pk_kontakt" name="kontakt" rows="3" class="feld" maxlength="300" placeholder="z. B. Verein, Postfach, PLZ und Ort">{{ old('kontakt', $kopf['kontakt']) }}</textarea></div>
                    <div><label class="feld-label" for="pk_email">E-Mail in der Fusszeile</label><input id="pk_email" name="email" type="email" class="feld" maxlength="150" value="{{ old('email', $kopf['email']) }}"></div>
                    <p class="text-xs text-beton">Leer = Standard. Kontakt und E-Mail erscheinen nur, wenn du sie einträgst. Das Vereinslogo bleibt immer gleich.</p>
                    <p class="titel border-t border-nacht/10 pt-4 text-sm">Soziale Netzwerke</p>
                    @foreach (\App\Support\Webseite::SOCIAL as $k => [$sName, $hosts])
                        <div><label class="feld-label" for="pk_social_{{ $k }}">{{ $sName }}</label><input id="pk_social_{{ $k }}" name="social[{{ $k }}]" type="url" class="feld" maxlength="300" value="{{ old('social.'.$k, $social[$k] ?? '') }}" placeholder="https://{{ $hosts[0] ?? 'www.fcmuensterlingen.ch' }}/..."></div>
                    @endforeach
                    <div class="sticky bottom-0 -mx-4 border-t border-nacht/10 bg-white px-4 py-3"><button class="knopf-rot w-full">Kopf und Fuss speichern</button></div>
                </form>
                @break

            @case('ankuendigung')
                <form method="POST" action="{{ route('admin.webseite.ankuendigung') }}" class="space-y-4 p-4" data-ankuendigung-formular>@csrf
                    <input type="hidden" name="_panel" value="ankuendigung"><input type="hidden" name="zurueck" value="{{ $hier }}">
                    <p class="text-xs text-beton">Rosé Band oben auf allen Seiten, z. B. «Anmeldung offen bis 31. Oktober».</p>
                    <label class="flex items-center gap-2 text-sm font-bold"><input type="hidden" name="aktiv" value="0"><input type="checkbox" name="aktiv" value="1" class="h-5 w-5" @checked(old('aktiv', $ankuendigung['aktiv']))> Band anzeigen</label>
                    <div><label class="feld-label" for="pa_text">Text</label><input id="pa_text" name="text" class="feld" maxlength="200" value="{{ old('text', $ankuendigung['text']) }}"></div>
                    <div><label class="feld-label" for="pa_link">Link (freiwillig)</label><input id="pa_link" name="link" class="feld" data-link list="webseite-links" maxlength="300" value="{{ old('link', $ankuendigung['link']) }}" placeholder="https:// oder /internes-hallenturnier"></div>
                    <div><label class="feld-label" for="pa_linktext">Linktext</label><input id="pa_linktext" name="linktext" class="feld" maxlength="40" value="{{ old('linktext', $ankuendigung['linktext']) }}" placeholder="Mehr erfahren"></div>
                    <button class="knopf-rot w-full">Ankündigung speichern</button>
                </form>
                @break

            @case('turniere')
                <p class="px-4 pt-4 text-xs text-beton">Diese Turniere zeigen die Bausteine «Turnierliste», «Countdown» und «Karte». Sie gehören nur der Webseite: Änderungen im OK-Tool ändern hier nichts.</p>
                <ul class="mt-3 divide-y divide-nacht/10 border-y border-nacht/10" data-webseite-turniere>
                    @foreach ($wTurniere as $t)
                        @php $altHier = old('_turnier') === (string) $t->id; @endphp
                        <li x-data="{ auf: {{ $altHier ? 'true' : 'false' }} }" data-webseite-turnier>
                            <button type="button" class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left hover:bg-kreide" x-on:click="auf = !auf" :aria-expanded="auf">
                                <span class="min-w-0"><span class="block truncate text-sm font-bold">{{ $t->name }}</span>
                                    <span class="block text-xs text-beton">{{ $t->webseiteDatum() }}@if ($t->halleText() !== '') | {{ $t->halleText() }}@endif</span>
                                    <span class="mt-1 flex flex-wrap gap-1">@unless ($t->sichtbar)<span class="marke-rahmen">Versteckt</span>@endunless @if ($t->istVorbei())<span class="marke-rahmen">Vorbei</span>@endif @unless ($t->link)<span class="marke-rahmen">Kein Spielplan-Link</span>@endunless</span></span>
                                <x-icon name="stift" class="h-4 w-4 shrink-0 text-rot" /></button>
                            <div x-show="auf" x-collapse x-cloak class="border-t border-nacht/10 bg-kreide/50 p-4">
                                @include('webseite._webseite_turnier', ['t' => $t, 'werte' => $altHier ? old() : $t->toArray(), 'hier' => $hier])
                                <form method="POST" action="{{ route('admin.webseite.turnier.loeschen', $t) }}" class="mt-3" onsubmit="return confirm({{ \Illuminate\Support\Js::from($t->name.' von der Webseite löschen? Im OK-Tool bleibt alles.') }})">@csrf @method('DELETE')
                                    <input type="hidden" name="zurueck" value="{{ $hier }}">
                                    <button class="label flex items-center gap-1 text-beton hover:text-rot"><x-icon name="loeschen" class="h-4 w-4" /> Löschen</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                    @if ($wTurniere->isEmpty())<li class="px-4 py-4 text-sm text-beton">Noch keine Turniere auf der Webseite.</li>@endif
                </ul>
                @php $neuOffen = $vorschlag || old('_turnier') === 'neu' || $wTurniere->isEmpty(); @endphp
                <div class="p-4" x-data="{ auf: {{ $neuOffen ? 'true' : 'false' }} }" data-neues-turnier>
                    <button type="button" class="label flex items-center gap-2 text-rot" x-on:click="auf = !auf"><x-icon name="plus" class="h-4 w-4" /> Neues Turnier</button>
                    <div x-show="auf" x-collapse class="mt-3 space-y-4">
                        @if ($okTurniere->isNotEmpty())
                            <div class="border border-nacht/10 bg-kreide p-3">
                                <label class="feld-label" for="pt_von">Angaben aus dem OK-Tool übernehmen (freiwillig)</label>
                                <select id="pt_von" class="feld" onchange="if (this.value) location.href = {{ \Illuminate\Support\Js::from($hier.'?gestalten=1&panel=turniere&von_turnier=') }} + this.value" data-von-turnier>
                                    <option value="">Turnier wählen ...</option>
                                    @foreach ($okTurniere as $a)<option value="{{ $a->id }}" @selected($vorschlag?->id === $a->id)>{{ $a->titel }} ({{ $a->datumText() }})</option>@endforeach
                                </select>
                                <p class="mt-1 text-xs text-beton">Füllt das Formular einmal aus. Danach ist es eine eigene Kopie, die du frei änderst.</p>
                            </div>
                        @endif
                        @include('webseite._webseite_turnier', ['t' => null, 'werte' => old('_turnier') === 'neu' ? old() : $neuWerte, 'hier' => $hier])
                    </div>
                </div>
                @break

            @case('sponsoren')
                <p class="px-4 pt-4 text-xs text-beton">Sponsoren erscheinen im Baustein «Sponsoren» und der Hauptsponsor in der Fusszeile.</p>
                <ul class="mt-3 divide-y divide-nacht/10 border-y border-nacht/10" data-webseite-sponsoren>
                    @foreach ($sponsoren as $s)
                        <li x-data="{ auf: {{ (string) old('_sponsor') === (string) $s->id && $errors->any() ? 'true' : 'false' }} }">
                            <button type="button" class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left hover:bg-kreide" x-on:click="auf = !auf" :aria-expanded="auf">
                                <span class="flex min-w-0 items-center gap-3">
                                    @if ($s->logo_pfad)<img src="{{ route('webseite.logo', $s) }}" alt="" class="h-10 w-16 shrink-0 object-contain">@else<span class="flex h-10 w-16 shrink-0 items-center justify-center bg-kreide text-[10px] text-beton">kein Logo</span>@endif
                                    <span class="min-w-0"><span class="block truncate text-sm font-bold">{{ $s->name }}</span>@if ($s->hauptsponsor)<span class="label text-rot">Hauptsponsor</span>@elseif ($s->gruppe)<span class="label">{{ $s->gruppe }}</span>@endif</span>
                                </span>
                                <x-icon name="stift" class="h-4 w-4 shrink-0 text-rot" /></button>
                            <div x-show="auf" x-collapse x-cloak class="border-t border-nacht/10 bg-kreide/50 p-4">
                                @include('admin._sponsor', ['s' => $s, 'hier' => $hier])
                                <form method="POST" action="{{ route('admin.webseite.sponsor.loeschen', $s) }}" class="mt-3" onsubmit="return confirm({{ \Illuminate\Support\Js::from($s->name.' von der Webseite löschen?') }})">@csrf @method('DELETE')
                                    <input type="hidden" name="zurueck" value="{{ $hier }}">
                                    <button class="label flex items-center gap-1 text-beton hover:text-rot"><x-icon name="loeschen" class="h-4 w-4" /> Löschen</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <datalist id="sponsor-gruppen">@foreach ($sponsoren->pluck('gruppe')->filter()->unique() as $g)<option value="{{ $g }}"></option>@endforeach</datalist>
                <div class="p-4" x-data="{ auf: {{ $sponsoren->isEmpty() || (old('_sponsor') === 'neu' && $errors->any()) ? 'true' : 'false' }} }" data-neuer-sponsor>
                    <button type="button" class="label flex items-center gap-2 text-rot" x-on:click="auf = !auf"><x-icon name="plus" class="h-4 w-4" /> Neuer Sponsor</button>
                    <div x-show="auf" x-collapse class="mt-3">@include('admin._sponsor', ['s' => null, 'hier' => $hier])</div>
                </div>
                @break
        @endswitch
    </aside>
@endforeach
