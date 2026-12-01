{{-- Bildergalerie: Raster, Mosaik oder Karussell. Klick oeffnet die Grossansicht (Pfeile, Wischen, Esc) --}}
@php
    $bilder = collect((array) $b->wert('bilder', []))->filter(fn ($x) => ! empty($x['pfad']))->map(fn ($x) => ['url' => \App\Support\WebseiteBild::url($x['pfad']), 'name' => trim((string) ($x['name'] ?? '')), 'text' => trim((string) ($x['text'] ?? '')), 'pfad' => $x['pfad']])
        ->map(fn ($x) => $x + ['alt' => trim($x['name'].' '.$x['text'])])->values();
    // Beschriftung unter den Bildern (Name fett, Funktion darunter) oder nur in der Grossansicht
    $unter = $b->wert('beschriftung', 'unter') !== 'gross';
    $zeilenAbstand = $unter && $bilder->contains(fn ($x) => $x['alt'] !== '') ? '; row-gap: 1.25rem' : '';
    $anzeige = $b->wert('anzeige', 'raster') ?: 'raster';
    $n = max(2, min(6, (int) $b->wert('spalten', 3)));
    $nh = max(1, min(3, (int) $b->wert('spalten_handy', 2)));
    $ganz = $b->wert('karussell_bild', 'ganz') !== 'fuellen';
    $pfeil = 'flex h-11 w-11 items-center justify-center bg-nacht/70 text-white hover:bg-nacht';
@endphp
@if ($bilder->isNotEmpty())
    <div x-data="galerie({{ \Illuminate\Support\Js::from($bilder->map(fn ($x) => \Illuminate\Support\Arr::only($x, ['url', 'name', 'text']))) }})" x-on:keydown.window="taste($event)" data-galerie="{{ $anzeige }}">
        @if (trim((string) $b->wert('titel')) !== '')<h2 class="titel mb-4 text-xl sm:text-2xl">{{ $b->wert('titel') }}</h2>@endif
        @if ($anzeige === 'karussell')
            <div x-data="karussell({{ $bilder->count() }}, {{ $b->wert('auto') ? 'true' : 'false' }})" class="relative" role="region" aria-roledescription="Karussell" aria-label="{{ $b->wert('titel') ?: 'Bilder' }}"
                 x-on:keydown.arrow-right="!offen && kGehe(pos + 1)" x-on:keydown.arrow-left="!offen && kGehe(pos - 1)" x-on:mouseenter="pause = true" x-on:mouseleave="pause = false" x-on:focusin="pause = true" x-on:focusout="pause = false" data-karussell>
                <div class="relative overflow-hidden bg-nacht" x-on:touchstart.passive="kStart($event)" x-on:touchend.passive="kEnde($event)">
                    <ul class="karussell-spur" :style="'transform: translateX(-' + (pos * 100) + '%)'">
                        @foreach ($bilder as $i => $bild)
                            <li class="relative w-full shrink-0" :aria-hidden="pos !== {{ $i }}">
                                <button type="button" class="block w-full" x-on:click="oeffnen({{ $i }})" :tabindex="pos === {{ $i }} ? 0 : -1" aria-label="Bild {{ $i + 1 }} gross ansehen{{ $bild['alt'] ? ': '.$bild['alt'] : '' }}">
                                    <img src="{{ $bild['url'] }}" alt="{{ $bild['alt'] }}" @if ($i > 1) loading="lazy" @endif class="aspect-[4/3] w-full sm:aspect-[16/9] {{ $ganz ? 'object-contain' : 'object-cover' }}">
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    @if ($bilder->count() > 1)
                        <button type="button" class="{{ $pfeil }} absolute left-2 top-1/2 -translate-y-1/2" x-on:click="kGehe(pos - 1)" aria-label="Vorheriges Bild">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></button>
                        <button type="button" class="{{ $pfeil }} absolute right-2 top-1/2 -translate-y-1/2" x-on:click="kGehe(pos + 1)" aria-label="Nächstes Bild">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg></button>
                        <span class="absolute right-2 top-2 bg-nacht/75 px-2 py-1 text-[11px] font-bold uppercase tracking-label text-white" aria-live="polite"><span x-text="pos + 1">1</span> / {{ $bilder->count() }}</span>
                    @endif
                </div>
                @if ($bilder->contains(fn ($x) => $x['alt'] !== ''))
                    {{-- Beschriftung des aktuellen Bildes unter dem Bild --}}
                    <div class="min-h-[1.5rem]" aria-live="polite">
                        @foreach ($bilder as $i => $bild)
                            <figure x-show="pos === {{ $i }}" @if ($i > 0) x-cloak @endif>@include('webseite.bausteine._beschriftung', ['name' => $bild['name'], 'text' => $bild['text']])</figure>
                        @endforeach
                    </div>
                @endif
                @if ($bilder->count() > 1)
                    {{-- Vorschaubilder zum Springen --}}
                    <div class="karussell-daumen mt-2 flex gap-2 overflow-x-auto pb-1" x-ref="daumen">
                        @foreach ($bilder as $i => $bild)
                            <button type="button" class="shrink-0 bg-nacht" style="width: calc((100% - {{ $n + 1 }} * 0.5rem) / {{ $n + 2 }}); min-width: 4.5rem" x-on:click="kGehe({{ $i }})"
                                    :class="pos === {{ $i }} ? 'outline outline-2 outline-offset-1 outline-rot' : 'opacity-60 hover:opacity-100'" aria-label="Bild {{ $i + 1 }} zeigen">
                                <img src="{{ $bild['url'] }}" alt="" loading="lazy" class="aspect-[4/3] w-full object-cover"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        @elseif ($anzeige === 'mosaik')
            {{-- Zeilenweise wie beim Lesen: jede Reihe fuellt die Breite, Bilder behalten ihr Seitenverhaeltnis --}}
            <ul class="galerie-mosaik" style="--h: {{ [2 => 420, 3 => 300, 4 => 230, 5 => 190, 6 => 160][$n] }}px; --hh: {{ [1 => 300, 2 => 150, 3 => 100][$nh] }}px{{ $zeilenAbstand }}">
                @foreach ($bilder as $i => $bild)
                    @php $r = \App\Support\WebseiteBild::verhaeltnis($bild['pfad']); @endphp
                    <li style="--r: {{ $r }}"><figure><button type="button" class="group block w-full bg-nacht" x-on:click="oeffnen({{ $i }})" aria-label="Bild {{ $i + 1 }} gross ansehen{{ $bild['alt'] ? ': '.$bild['alt'] : '' }}">
                        <img src="{{ $bild['url'] }}" alt="{{ $bild['alt'] }}" loading="lazy" class="block w-full object-cover transition-opacity group-hover:opacity-90" style="aspect-ratio: {{ $r }}">
                    </button>@if ($unter)@include('webseite.bausteine._beschriftung', ['name' => $bild['name'], 'text' => $bild['text']])@endif</figure></li>
                @endforeach
            </ul>
        @else
            <ul class="galerie-raster" style="--n: {{ $n }}; --nh: {{ $nh }}{{ $zeilenAbstand }}">
                @foreach ($bilder as $i => $bild)
                    <li><figure><button type="button" class="group block w-full bg-nacht" x-on:click="oeffnen({{ $i }})" aria-label="Bild {{ $i + 1 }} gross ansehen{{ $bild['alt'] ? ': '.$bild['alt'] : '' }}">
                        <img src="{{ $bild['url'] }}" alt="{{ $bild['alt'] }}" loading="lazy" class="aspect-square w-full object-cover transition-opacity group-hover:opacity-90">
                    </button>@if ($unter)@include('webseite.bausteine._beschriftung', ['name' => $bild['name'], 'text' => $bild['text']])@endif</figure></li>
                @endforeach
            </ul>
        @endif
        <div x-show="offen" x-cloak class="fixed inset-0 z-50 flex flex-col bg-nacht text-white" role="dialog" aria-modal="true" aria-label="Bildergalerie"
             x-on:touchstart.passive="wischStart($event)" x-on:touchend.passive="wischEnde($event)">
            <div class="flex items-center justify-between px-4 py-3">
                <span class="text-xs font-bold uppercase tracking-label text-white/75"><span x-text="index + 1"></span> / {{ $bilder->count() }}</span>
                <button type="button" class="flex h-11 w-11 items-center justify-center hover:bg-white/10" x-on:click="schliessen()" aria-label="Schliessen">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>
            <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 sm:px-16">
                <img :src="aktuell().url" :alt="[aktuell().name, aktuell().text].filter(Boolean).join(' ')" class="max-h-full max-w-full object-contain">
                @if ($bilder->count() > 1)
                    <button type="button" class="absolute left-1 top-1/2 flex h-12 w-12 -translate-y-1/2 items-center justify-center bg-nacht/70 hover:bg-white/10 sm:left-3" x-on:click="zurueck()" aria-label="Vorheriges Bild">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></button>
                    <button type="button" class="absolute right-1 top-1/2 flex h-12 w-12 -translate-y-1/2 items-center justify-center bg-nacht/70 hover:bg-white/10 sm:right-3" x-on:click="weiter()" aria-label="Nächstes Bild">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg></button>
                @endif
            </div>
            <div class="min-h-[3rem] px-4 py-3 text-center">
                <p class="text-sm font-extrabold uppercase text-white" x-show="aktuell().name" x-text="aktuell().name"></p>
                <p class="text-sm text-white/90" x-text="aktuell().text"></p>
            </div>
        </div>
    </div>
@endif
