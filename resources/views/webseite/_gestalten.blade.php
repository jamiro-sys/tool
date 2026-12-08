{{--
    Gestalten wie bei Wix und Jimdo: die Seite sieht aus wie fuer Besucher. Baustein anklicken oeffnet rechts
    das Bearbeitungsfeld, "Hier einfuegen" setzt einen neuen Baustein darunter, unten eine Leiste mit Seitenwahl,
    Handy-Ansicht und Fertig. Nur fuer Admins (?gestalten=1).
--}}
@php
    $seiten = \App\Support\Webseite::seiten();
    $offen = (int) (request('offen') ?: old('_block'));
    // Offenes Einstellungsfeld (Kopf und Fuss, Turniere, ...), z. B. nach dem Speichern oder bei einem Fehler
    $panel = (string) (old('_panel') ?: request('panel'));
    $panel = in_array($panel, ['menu', 'seite', 'seiten', 'kopf', 'ankuendigung', 'turniere', 'sponsoren'], true) && ! $offen ? $panel : null;
@endphp
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.store('gestalten', {
            offen: @js($offen ?: null), panel: @js($panel), auswahl: false, nach: null, handy: false, ungespeichert: false,
            // Ungespeicherte Aenderungen nie still verwerfen: nachfragen, dann Seite neu laden (setzt das Formular zurueck)
            verwerfen(ziel = null) {
                if (!this.ungespeichert) return true;
                if (!confirm('Deine Änderungen sind noch nicht gespeichert. Verwerfen?')) return false;
                this.ungespeichert = false;
                location.href = location.pathname + '?gestalten=1' + (ziel ? '&offen=' + ziel + '#baustein-' + ziel : '');
                return false;
            },
            oeffnen(id) { if (id !== this.offen && !this.verwerfen(id)) return; this.auswahl = false; this.panel = null; this.offen = id; document.documentElement.classList.add('gestalten-offen'); },
            schliessen() { if (!this.verwerfen()) return; this.offen = null; this.panel = null; this.auswahl = false; document.documentElement.classList.remove('gestalten-offen'); },
            auswaehlen(nach) { if (!this.verwerfen()) return; this.offen = null; this.panel = null; this.nach = nach; this.auswahl = true; document.documentElement.classList.add('gestalten-offen'); },
            init() { if (this.offen || this.panel) document.documentElement.classList.add('gestalten-offen'); },
            // Einstellungen der ganzen Webseite (Menue, Kopf und Fuss, Turniere, Sponsoren, ...)
            zeige(p) { if (!this.verwerfen()) return; this.offen = null; this.auswahl = false; this.panel = p; document.documentElement.classList.add('gestalten-offen'); },
        });
    });
    // Seite verlassen (Seitenwahl, Ansehen, Fertig, Neu laden) mit ungespeicherten Aenderungen: Browser fragt nach
    window.addEventListener('beforeunload', (e) => {
        if (window.Alpine?.store('gestalten').ungespeichert) { e.preventDefault(); e.returnValue = ''; }
    });
    // Klick auf einen Baustein oeffnet ihn zum Bearbeiten, statt Links zu folgen
    document.addEventListener('click', (e) => {
        const block = e.target.closest('[data-gestalten]');
        if (!block || e.target.closest('[data-gestalten-ui]')) return;
        e.preventDefault(); e.stopPropagation();
        window.Alpine?.store('gestalten').oeffnen(Number(block.dataset.gestalten));
    }, true);
</script>

{{-- Ende der Seite: neuen Baustein hinzufuegen --}}
<div class="mx-auto max-w-6xl px-[6%] pb-28 pt-6 md:px-[4%]" x-data data-gestalten-ui>
    <button type="button" class="flex w-full items-center justify-center gap-2 border-2 border-dashed border-rot/50 bg-white px-4 py-6 text-sm font-bold uppercase tracking-label text-rot hover:border-rot hover:bg-rot/5" x-on:click="$store.gestalten.auswaehlen(null)" data-baustein-hinzufuegen>
        <x-icon name="plus" class="h-5 w-5" /> Baustein hinzufügen</button>
    @php $fehlt = array_diff(\App\Support\Bausteine::GRUNDGERUEST, $bloecke->pluck('typ')->all()); @endphp
    @if ($fehlt && ($schluessel === 'start' || $bloecke->isEmpty()))
        {{-- Grundgeruest wie fcmuensterlingen.ch in einem Schritt, auch auf Seiten mit Inhalt (kommt zuoberst) --}}
        <form method="POST" action="{{ route('admin.webseite.block.grundgeruest') }}" class="mt-4 border border-nacht/10 bg-kreide p-5 sm:flex sm:items-center sm:justify-between sm:gap-6" data-grundgeruest>@csrf
            <input type="hidden" name="seite" value="{{ $schluessel }}">
            <div>
                <p class="font-titel text-base font-bold uppercase text-rot">Grundgerüst wie fcmuensterlingen.ch</p>
                <p class="mt-1 text-sm text-schiefer">Setzt ein: {{ collect($fehlt)->map(fn ($t) => \App\Support\Bausteine::name($t))->implode(', ') }}. Alles bleibt leer, bis du es ausfüllst, und lässt sich frei ändern, verschieben oder löschen. @if ($bloecke->isNotEmpty())Banner und Kacheln kommen zuoberst, deine bisherigen Bausteine bleiben.@endif</p>
            </div>
            <button class="knopf-rot mt-4 w-full shrink-0 sm:mt-0 sm:w-auto">Grundgerüst einsetzen</button>
        </form>
    @endif
    @if ($bloecke->isEmpty())
        <p class="mt-3 text-center text-sm text-beton">Oder wähle oben einzelne Bausteine, z. B. einen Seitentitel und einen Text.</p>
    @endif
</div>

{{-- Leiste unten: Seite wechseln, Handy-Ansicht, Einstellungen, Fertig --}}
<div class="fixed inset-x-0 bottom-0 z-40 border-t border-white/10 bg-nacht text-white" x-data data-gestalten-ui data-gestalten-leiste>
    <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-2 px-3 py-2 sm:px-[4%]">
        <span class="hidden items-center gap-2 text-[11px] font-bold uppercase tracking-label text-white/70 md:flex"><x-icon name="stift" class="h-4 w-4" /> Gestalten</span>
        <label class="sr-only" for="gestalten-seite">Seite</label>
        <select id="gestalten-seite" class="min-h-[40px] min-w-0 max-w-[12rem] flex-1 border border-white/30 bg-nacht px-2 text-sm text-white sm:max-w-none" onchange="location.href = this.value">
            @foreach ($seiten as $s)
                <option value="{{ $s['url'] }}?gestalten=1" @selected($s['schluessel'] === $schluessel)>{{ $s['name'] }}{{ $s['sichtbar'] ? '' : ' (versteckt)' }}</option>
            @endforeach
        </select>
        <button type="button" class="hidden min-h-[40px] items-center gap-1 border border-white/30 px-3 sm:flex text-xs font-bold uppercase tracking-label hover:bg-white/10" x-on:click="$store.gestalten.handy = true" data-handy-ansicht>
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="7" y="2" width="10" height="20"/><path d="M11 18h2"/></svg> Handy</button>
        <button type="button" class="flex min-h-[40px] items-center gap-1 border border-white/30 px-3 text-xs font-bold uppercase tracking-label hover:bg-white/10" x-on:click="$store.gestalten.zeige('menu')" data-webseite-einstellungen><x-icon name="einstellungen" class="h-4 w-4" /> <span class="hidden sm:inline">Webseite</span><span class="sr-only sm:hidden">Webseite einstellen</span></button>
        <button type="button" class="hidden min-h-[40px] items-center gap-1 px-3 text-xs font-bold uppercase tracking-label text-white/80 hover:text-white md:flex" x-on:click="$store.gestalten.zeige('seite')" data-diese-seite>Diese Seite</button>
        <a href="{{ route('start') }}" class="hidden min-h-[40px] items-center gap-1 px-3 text-xs font-bold uppercase tracking-label text-white/80 hover:text-white lg:flex" data-ok-tool>OK-Tool</a>
        <a href="{{ url()->current() }}" class="ml-auto flex min-h-[40px] items-center bg-rot px-4 text-xs font-bold uppercase tracking-label hover:bg-rot-dunkel" data-fertig>Fertig</a>
    </div>
</div>

{{-- Meldung nach dem Speichern --}}
@php $warnung = session('warnung') ?: (request()->boolean('zu_gross') ? \App\Support\Bausteine::ZU_GROSS : null); @endphp
@if ($warnung)
    <div class="fixed bottom-28 left-1/2 z-40 w-[calc(100%-2rem)] max-w-md -translate-x-1/2 border-l-4 border-gelb bg-white px-4 py-3 text-sm sm:bottom-20" data-gestalten-ui role="alert">{{ $warnung }}</div>
@endif
@if (session('erfolg'))
    <div class="fixed bottom-28 left-1/2 z-40 sm:bottom-20 w-[calc(100%-2rem)] max-w-md -translate-x-1/2 border-l-4 border-rot bg-white px-4 py-3 text-sm shadow-none" x-data="{ da: true }" x-show="da" x-init="setTimeout(() => da = false, 4000)" data-gestalten-ui role="status">{{ session('erfolg') }}</div>
@endif

{{-- Bearbeitungsfeld rechts, je Baustein --}}
<div x-data data-gestalten-ui>
    <div x-show="$store.gestalten.offen || $store.gestalten.auswahl || $store.gestalten.panel" x-cloak class="fixed inset-0 z-40 bg-nacht/30 lg:hidden" x-on:click="$store.gestalten.schliessen()"></div>
    @foreach ($bloecke as $b)
        @php $alt = (int) old('_block') === $b->id; @endphp
        <aside x-show="$store.gestalten.offen === {{ $b->id }}" x-cloak x-transition.opacity class="gestalten-panel" role="dialog" aria-label="{{ \App\Support\Bausteine::name($b->typ) }} bearbeiten" x-on:keydown.escape.window="$store.gestalten.offen === {{ $b->id }} && $store.gestalten.schliessen()">
            <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-nacht/10 bg-white px-4 py-3">
                <h2 class="titel text-sm">{{ \App\Support\Bausteine::name($b->typ) }}</h2>
                <button type="button" class="knopf-leise knopf-klein" x-on:click="$store.gestalten.schliessen()" aria-label="Schliessen"><x-icon name="x" class="h-4 w-4" /></button>
            </div>
            <form method="POST" action="{{ route('admin.webseite.block.speichern', $b) }}" enctype="multipart/form-data" class="p-4" data-max-total-mb="{{ \App\Support\Bausteine::uploadGrenzen()['total_mb'] }}" data-baustein-formular="{{ $b->typ }}" x-data="{ geaendert: false }" x-on:input="geaendert = true; $store.gestalten.ungespeichert = true" x-on:change="geaendert = true; $store.gestalten.ungespeichert = true" x-on:submit="$store.gestalten.ungespeichert = false">@csrf
                <input type="hidden" name="_block" value="{{ $b->id }}"><input type="hidden" name="gestalten" value="1">
                @if ($alt && $errors->any())
                    <div class="mb-4 border-l-4 border-rot bg-rot-hell px-3 py-2 text-xs" data-fehler><p class="font-bold">Nicht gespeichert, bitte prüfen:</p>
                        <ul class="mt-1 list-disc pl-4">@foreach (collect($errors->all())->unique() as $fehler)<li>{{ $fehler }}</li>@endforeach</ul></div>
                @endif
                <div class="grid gap-4">@include('admin.bausteine._formular', ['b' => $b, 'alt' => $alt])</div>
                <div class="mt-4 border-t border-nacht/10 pt-4">@include('admin.bausteine._gestaltung', ['b' => $b, 'alt' => $alt, 'id' => 'g'.$b->id])</div>
                <div class="sticky bottom-0 -mx-4 mt-4 flex gap-2 border-t border-nacht/10 bg-white px-4 py-3">
                    <button class="knopf-rot flex-1">Speichern</button>
                    {{-- Abbrechen verwirft Aenderungen: bei geaendertem Formular Seite neu laden --}}
                    <button type="button" class="knopf-leise" x-on:click="if (geaendert) { $store.gestalten.ungespeichert = false; location.href = location.pathname + '?gestalten=1&t=' + Date.now() + '#baustein-{{ $b->id }}' } else { $store.gestalten.schliessen() }">Abbrechen</button>
                </div>
            </form>
        </aside>
    @endforeach

    {{-- Auswahl der Bausteine --}}
    <aside x-show="$store.gestalten.auswahl" x-cloak x-transition.opacity class="gestalten-panel" role="dialog" aria-label="Baustein hinzufügen" x-on:keydown.escape.window="$store.gestalten.auswahl && $store.gestalten.schliessen()">
        <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-nacht/10 bg-white px-4 py-3">
            <h2 class="titel text-sm">Baustein hinzufügen</h2>
            <button type="button" class="knopf-leise knopf-klein" x-on:click="$store.gestalten.schliessen()" aria-label="Schliessen"><x-icon name="x" class="h-4 w-4" /></button>
        </div>
        <form method="POST" action="{{ route('admin.webseite.block.neu') }}" class="grid gap-px bg-nacht/10" data-auswahl>@csrf
            <input type="hidden" name="seite" value="{{ $schluessel }}"><input type="hidden" name="gestalten" value="1">
            <input type="hidden" name="nach" :value="$store.gestalten.nach ?? ''">
            @foreach (\App\Support\Bausteine::GRUPPEN as $gruppe => $typen)
                <p class="bg-kreide px-4 pb-1.5 pt-3 font-titel text-[11px] font-bold uppercase tracking-label {{ $loop->first ? 'text-rot' : 'text-schiefer' }}" data-auswahl-gruppe>{{ $gruppe }}</p>
                @foreach ($typen as $typ)
                    @php [$typName, $beschreibung, $symbol] = \App\Support\Bausteine::TYPEN[$typ]; @endphp
                    <button name="typ" value="{{ $typ }}" class="flex items-start gap-3 bg-white px-4 py-3 text-left hover:bg-kreide">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center {{ $loop->parent->first ? 'bg-rot' : 'bg-nacht' }} text-white">@include('admin.bausteine._symbol', ['name' => $symbol])</span>
                        <span><span class="block text-sm font-bold">{{ $typName }}</span><span class="block text-xs text-beton">{{ $beschreibung }}</span></span>
                    </button>
                @endforeach
            @endforeach
        </form>
    </aside>

    @include('webseite._gestalten_einstellungen')

    {{-- Handy-Ansicht: dieselbe Seite in Handybreite --}}
    <div x-show="$store.gestalten.handy" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-nacht/80 p-4" x-on:click.self="$store.gestalten.handy = false" x-on:keydown.escape.window="$store.gestalten.handy = false" role="dialog" aria-label="Handy-Ansicht">
        <div class="flex h-full max-h-[860px] flex-col items-center gap-3">
            <div class="h-full w-[390px] max-w-full overflow-hidden border-[10px] border-nacht bg-white">
                <template x-if="$store.gestalten.handy"><iframe src="{{ url()->current() }}?vorschau=1" title="Handy-Ansicht" class="h-full w-full"></iframe></template>
            </div>
            <button type="button" class="knopf-rot knopf-klein" x-on:click="$store.gestalten.handy = false">Schliessen</button>
        </div>
    </div>
</div>

{{-- Vorschlaege fuer Link-Felder: alle Seiten dieser Webseite --}}
<datalist id="webseite-links">
    @foreach (\App\Support\Bausteine::seitenLinks() as $pfad => $name)
        <option value="{{ $pfad }}">{{ $name }}</option>
    @endforeach
</datalist>
<style>body { padding-bottom: 4rem; }</style>
