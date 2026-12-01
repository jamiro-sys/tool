{{-- Editor einer Seite der Webseite: Einstellungen, Suchmaschinen und Bausteine --}}
@php
    $eigene = $seite !== null;
    $neu = $eigene && ! $seite->exists;
    $offen = (int) (old('_block') ?: request('offen'));
@endphp
<x-app :titel="$name">
    <x-seitenkopf :titel="$name" ueber="Admin | Webseite" :zurueck="route('admin.webseite').'#seiten'">
        @if (! $neu)
            <x-slot:unter>Adresse: {{ preg_replace('#^https?://#', '', $vorschau) }}@if ($eigene) | {{ $seite->sichtbar ? 'sichtbar' : 'versteckt' }}@endif | {{ $bloecke->count() }} {{ $bloecke->count() === 1 ? 'Baustein' : 'Bausteine' }}</x-slot:unter>
            <x-slot:aktionen>
                <a href="{{ $vorschau }}" target="_blank" rel="noopener" class="knopf-rahmen" data-vorschau><x-icon name="auge" class="h-4 w-4" /> Vorschau</a>
            </x-slot:aktionen>
        @endif
    </x-seitenkopf>

    <div class="grid max-w-6xl gap-6 lg:grid-cols-[1fr_300px]">
        <div class="order-2 space-y-4 lg:order-1">
            @if ($neu)
                <div class="karte p-4 text-sm text-beton">Zuerst Titel und Adresse speichern, danach fügst du die Bausteine hinzu.</div>
            @else
                {{-- Bausteine --}}
                <section id="bausteine" class="scroll-mt-28" x-data="bausteinListe({{ \Illuminate\Support\Js::from(route('admin.webseite.block.reihenfolge')) }}, {{ \Illuminate\Support\Js::from($schluessel) }})">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h2 class="titel text-sm">Bausteine</h2>
                        <span class="text-xs text-beton" x-text="meldung">Reihenfolge: ziehen am Griff oder mit den Pfeilen</span>
                    </div>
                    @if ($bloecke->isEmpty())
                        <div class="karte px-4 py-6 text-center text-sm text-beton">Diese Seite hat noch keine Bausteine. Auf der Webseite steht «Die Infos folgen.»</div>
                    @endif
                    <ol class="space-y-2" x-ref="liste">
                        @foreach ($bloecke as $b)
                            @php $alt = (int) old('_block') === $b->id; @endphp
                            <li id="block-{{ $b->id }}" data-block-id="{{ $b->id }}" class="karte scroll-mt-28 {{ $b->sichtbar ? '' : 'bg-kreide' }}" x-data="{ auf: {{ $offen === $b->id ? 'true' : 'false' }} }"
                                x-on:dragstart="start($event, $el)" x-on:dragover="ueber($event, $el)" x-on:dragend="ende()" x-on:drop.prevent>
                                <div class="flex flex-wrap items-center gap-2 px-2 py-2 sm:flex-nowrap sm:px-3">
                                    <button type="button" class="hidden h-9 w-6 cursor-grab items-center justify-center text-beton hover:text-nacht sm:flex" title="Ziehen zum Verschieben" aria-label="Ziehen zum Verschieben"
                                            x-on:mousedown="$el.closest('li').draggable = true" x-on:mouseup="$el.closest('li').draggable = false">
                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                                    </button>
                                    <button type="button" class="flex min-w-0 flex-1 items-center gap-3 py-1 text-left" x-on:click="auf = !auf" :aria-expanded="auf">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center {{ $b->sichtbar ? 'bg-nacht text-white' : 'border border-nacht/20 text-beton' }}">@include('admin.bausteine._symbol', ['name' => \App\Support\Bausteine::TYPEN[$b->typ][2] ?? 'text'])</span>
                                        <span class="min-w-0">
                                            <span class="flex flex-wrap items-center gap-2"><span class="text-sm font-bold">{{ \App\Support\Bausteine::name($b->typ) }}</span>
                                                @unless ($b->sichtbar)<span class="marke-rahmen">Versteckt</span>@endunless
                                                @if ($b->hintergrund !== 'kreide')<span class="marke-rahmen">{{ \App\Support\Bausteine::HINTERGRUENDE[$b->hintergrund] ?? '' }}</span>@endif
                                                @if ($b->breite === 'halb')<span class="marke-rahmen">Halbe Zeile</span>@endif</span>
                                            <span class="block truncate text-xs text-beton">{{ \App\Support\Bausteine::zusammenfassung($b) }}</span>
                                        </span>
                                    </button>
                                    <div class="flex w-full items-center justify-end gap-0.5 sm:w-auto">
                                        <form method="POST" action="{{ route('admin.webseite.block.verschieben', $b) }}">@csrf<input type="hidden" name="richtung" value="hoch">
                                            <button class="knopf-leise knopf-klein px-2" @disabled($loop->first) title="Nach oben" aria-label="Nach oben"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m18 15-6-6-6 6"/></svg></button></form>
                                        <form method="POST" action="{{ route('admin.webseite.block.verschieben', $b) }}">@csrf<input type="hidden" name="richtung" value="runter">
                                            <button class="knopf-leise knopf-klein px-2" @disabled($loop->last) title="Nach unten" aria-label="Nach unten"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg></button></form>
                                        <form method="POST" action="{{ route('admin.webseite.block.sichtbar', $b) }}">@csrf
                                            <button class="knopf-leise knopf-klein px-2" title="{{ $b->sichtbar ? 'Verstecken' : 'Zeigen' }}" aria-label="{{ $b->sichtbar ? 'Verstecken' : 'Zeigen' }}">
                                                @if ($b->sichtbar)<x-icon name="auge" class="h-4 w-4" />@else<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><path d="M3 3l18 18"/></svg>@endif
                                            </button></form>
                                        <form method="POST" action="{{ route('admin.webseite.block.duplizieren', $b) }}">@csrf
                                            <button class="knopf-leise knopf-klein px-2" title="Kopieren" aria-label="Kopieren"><x-icon name="vorlagen" class="h-4 w-4" /></button></form>
                                        <button type="button" class="knopf-leise knopf-klein px-2" title="Darunter einfügen" aria-label="Baustein darunter einfügen" x-on:click="waehlen({{ $b->id }})"><x-icon name="plus" class="h-4 w-4" /></button>
                                        <form method="POST" action="{{ route('admin.webseite.block.loeschen', $b) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Baustein «'.\App\Support\Bausteine::name($b->typ).'» löschen? Bilder in diesem Baustein werden mitgelöscht.') }})">@csrf @method('DELETE')
                                            <button class="knopf-leise knopf-klein px-2 hover:text-rot" title="Löschen" aria-label="Löschen"><x-icon name="loeschen" class="h-4 w-4" /></button></form>
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('admin.webseite.block.speichern', $b) }}" enctype="multipart/form-data" x-show="auf" x-collapse x-cloak class="border-t border-nacht/10 p-4" data-baustein-formular="{{ $b->typ }}">@csrf
                                    <input type="hidden" name="_block" value="{{ $b->id }}">
                                    @if ($alt && $errors->any())
                                        <p class="mb-4 border-l-4 border-rot bg-rot-hell px-3 py-2 text-xs">Bitte prüfen: {{ $errors->first() }}</p>
                                    @endif
                                    @include('admin.bausteine._formular', ['b' => $b, 'alt' => $alt, 'dateien' => $dateien])
                                    <div class="mt-4 grid gap-4 border-t border-nacht/10 pt-4 sm:grid-cols-2">
                                        <div><label class="feld-label" for="b{{ $b->id }}_hg">Hintergrund</label>
                                            <select id="b{{ $b->id }}_hg" name="hintergrund" class="feld">@foreach (\App\Support\Bausteine::HINTERGRUENDE as $k => $t)<option value="{{ $k }}" @selected(($alt ? old('hintergrund') : $b->hintergrund) === $k)>{{ $t }}</option>@endforeach</select>
                                            <p class="mt-1 text-xs text-beton">Nur Farben aus dem FCM-Styleguide. Auf Nachtblau und Rot wird die Schrift weiss.</p></div>
                                        @unless (in_array($b->typ, ['hero'], true) || ($b->typ === 'bild' && $b->wert('breite') === 'voll'))
                                            <div><label class="feld-label" for="b{{ $b->id }}_br">Breite</label>
                                                <select id="b{{ $b->id }}_br" name="breite" class="feld">@foreach (\App\Support\Bausteine::BREITEN as $k => $t)<option value="{{ $k }}" @selected(($alt ? old('breite') : $b->breite) === $k)>{{ $t }}</option>@endforeach</select>
                                                <p class="mt-1 text-xs text-beton">Zwei halbe Bausteine nacheinander stehen am PC nebeneinander.</p></div>
                                        @endunless
                                    </div>
                                    <div class="mt-4 flex flex-wrap items-center gap-3">
                                        <button class="knopf-rot">Speichern</button>
                                        <button type="button" class="knopf-leise" x-on:click="auf = false">Schliessen</button>
                                    </div>
                                </form>
                            </li>
                        @endforeach
                    </ol>

                    {{-- Auswahl der Bausteine --}}
                    <div class="mt-4">
                        <button type="button" class="knopf-rot w-full sm:w-auto" x-on:click="waehlen(null)" data-baustein-hinzufuegen><x-icon name="plus" class="h-4 w-4" /> Baustein hinzufügen</button>
                    </div>
                    <div x-show="auswahl" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-nacht/60 sm:items-center sm:p-6" x-on:keydown.escape.window="auswahl = false" x-on:click.self="auswahl = false">
                        <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto bg-white" role="dialog" aria-modal="true" aria-labelledby="auswahl-titel">
                            <div class="karte-kopf sticky top-0 bg-white"><h2 id="auswahl-titel" class="titel text-sm">Baustein hinzufügen</h2>
                                <button type="button" class="knopf-leise knopf-klein" x-on:click="auswahl = false" aria-label="Schliessen"><x-icon name="x" class="h-4 w-4" /></button></div>
                            <form method="POST" action="{{ route('admin.webseite.block.neu') }}" class="grid gap-px bg-nacht/10 sm:grid-cols-2" data-auswahl>@csrf
                                <input type="hidden" name="seite" value="{{ $schluessel }}">
                                <input type="hidden" name="nach" :value="nach ?? ''">
                                @foreach (\App\Support\Bausteine::TYPEN as $typ => [$typName, $beschreibung, $symbol])
                                    <button name="typ" value="{{ $typ }}" class="flex items-start gap-3 bg-white p-4 text-left hover:bg-kreide">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center bg-nacht text-white">@include('admin.bausteine._symbol', ['name' => $symbol])</span>
                                        <span><span class="block text-sm font-bold">{{ $typName }}</span><span class="block text-xs text-beton">{{ $beschreibung }}</span></span>
                                    </button>
                                @endforeach
                                @if (count(\App\Support\Bausteine::TYPEN) % 2)<span class="hidden bg-white sm:block" aria-hidden="true"></span>@endif
                            </form>
                        </div>
                    </div>
                </section>
            @endif
        </div>

        <aside class="order-1 space-y-4 lg:order-2">
            @if ($eigene)
                <form method="POST" action="{{ route('admin.webseite.seite.speichern', $seite->exists ? $seite : null) }}" class="karte space-y-4 p-4">@csrf
                    <p class="titel text-sm">Seite</p>
                    <div><label class="feld-label" for="titel">Titel und Name des Reiters</label><input id="titel" name="titel" class="feld" required maxlength="30" value="{{ old('titel', $seite->titel) }}" placeholder="z.B. Internes Hallenturnier">@error('titel')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
                    <div><label class="feld-label" for="slug">Adresse</label>
                        <div class="flex items-center"><span class="shrink-0 pr-1 text-sm text-beton">/</span><input id="slug" name="slug" class="feld" maxlength="60" value="{{ old('slug', $seite->slug) }}" placeholder="wird aus dem Titel gebildet"></div>
                        @error('slug')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
                    <div class="flex items-end gap-4">
                        <div class="w-24"><label class="feld-label" for="sortierung">Position</label><input id="sortierung" type="number" min="0" max="999" name="sortierung" class="feld" value="{{ old('sortierung', $seite->sortierung) }}"></div>
                        <label class="flex min-h-[44px] items-center gap-2 text-sm font-bold"><input type="checkbox" name="sichtbar" value="1" class="h-5 w-5" @checked(old('sichtbar', $seite->sichtbar))> Sichtbar</label>
                    </div>
                    <p class="text-xs text-beton">Turniere 10, Spielplan 20, Infos 30, Sponsoren 40, Kontakt 50 (änderbar unter Reiter und Seiten).</p>
                    <button class="knopf-rot w-full">Seite speichern</button>
                </form>
            @else
                <div class="karte p-4 text-xs text-beton">
                    @if (isset(\App\Support\Webseite::RECHTLICHES[$schluessel]))
                        Diese Seite ist in der Fusszeile verlinkt, sobald sie einen sichtbaren Baustein hat.
                    @else
                        Fester Reiter. Name, Position und Sichtbarkeit änderst du unter <a href="{{ route('admin.webseite') }}#seiten" class="underline">Reiter und Seiten</a>.
                    @endif
                </div>
            @endif

            @unless ($neu)
                <form method="POST" action="{{ route('admin.webseite.meta', $schluessel) }}" class="karte" x-data="{ auf: {{ $errors->hasAny(['seo_titel', 'seo_beschreibung']) ? 'true' : 'false' }} }">@csrf
                    <button type="button" class="karte-kopf w-full text-left" x-on:click="auf = !auf" :aria-expanded="auf"><span class="titel text-sm">Suchmaschinen</span><x-icon name="pfeil" class="h-4 w-4 transition-transform" ::class="auf && 'rotate-90'" /></button>
                    <div x-show="auf" x-collapse x-cloak class="space-y-3 p-4">
                        <div><label class="feld-label" for="seo_titel">Titel im Browser und bei Google</label><input id="seo_titel" name="seo_titel" class="feld" maxlength="70" value="{{ old('seo_titel', $meta['seo_titel']) }}" placeholder="{{ $name }} | Raiffeisen-Hallencup FC Münsterlingen">@error('seo_titel')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
                        <div><label class="feld-label" for="seo_beschreibung">Beschreibung (bis 160 Zeichen)</label><textarea id="seo_beschreibung" name="seo_beschreibung" rows="3" class="feld font-normal" maxlength="160">{{ old('seo_beschreibung', $meta['seo_beschreibung']) }}</textarea>@error('seo_beschreibung')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
                        <p class="text-xs text-beton">Leer = Standardtitel und -beschreibung der Webseite.</p>
                        <button class="knopf-rot">Speichern</button>
                    </div>
                </form>
            @endunless

            @if ($eigene && $seite->exists)
                <form method="POST" action="{{ route('admin.webseite.seite.loeschen', $seite) }}" class="px-1" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Seite «'.$seite->titel.'» mit allen Bausteinen löschen? Die Dateien in der Dateiablage bleiben.') }})">@csrf @method('DELETE')
                    <button class="label flex items-center gap-1 text-beton hover:text-rot"><x-icon name="loeschen" class="h-4 w-4" /> Seite löschen</button>
                </form>
            @endif
        </aside>
    </div>

    @push('skripte')
        <script>
            // Bausteine ziehen und ablegen, neue Reihenfolge sofort speichern
            document.addEventListener('alpine:init', () => {
                window.Alpine.data('bausteinListe', (url, seite) => ({
                    ziehe: null,
                    meldung: 'Reihenfolge: ziehen am Griff oder mit den Pfeilen',
                    auswahl: false,
                    nach: null,
                    waehlen(nach) { this.nach = nach; this.auswahl = true; },
                    start(e, el) {
                        if (!el.draggable) return;
                        this.ziehe = el;
                        e.dataTransfer.effectAllowed = 'move';
                        e.dataTransfer.setData('text/plain', el.dataset.blockId);
                        el.classList.add('opacity-50');
                    },
                    ueber(e, el) {
                        if (!this.ziehe || el === this.ziehe) return;
                        e.preventDefault();
                        const r = el.getBoundingClientRect();
                        el.parentNode.insertBefore(this.ziehe, e.clientY > r.top + r.height / 2 ? el.nextSibling : el);
                    },
                    async ende() {
                        if (!this.ziehe) return;
                        this.ziehe.classList.remove('opacity-50');
                        this.ziehe.draggable = false;
                        this.ziehe = null;
                        const ids = [...this.$refs.liste.querySelectorAll('[data-block-id]')].map((x) => Number(x.dataset.blockId));
                        try {
                            await window.okPost(url, { seite, ids });
                            this.meldung = 'Reihenfolge gespeichert';
                        } catch (fehler) {
                            this.meldung = fehler.message;
                        }
                    },
                }));
            });
        </script>
    @endpush
    {{-- Vorschlaege fuer Link-Felder: alle Seiten dieser Webseite --}}
    <datalist id="webseite-links">
        @foreach (\App\Support\Bausteine::seitenLinks() as $pfad => $name)
            <option value="{{ $pfad }}">{{ $name }}</option>
        @endforeach
    </datalist>
</x-app>
