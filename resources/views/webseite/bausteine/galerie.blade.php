{{-- Bildergalerie: Raster, Klick oeffnet die Grossansicht (Pfeile, Wischen, Esc) --}}
@php
    $bilder = collect((array) $b->wert('bilder', []))->filter(fn ($x) => ! empty($x['pfad']))->map(fn ($x) => ['url' => \App\Support\WebseiteBild::url($x['pfad']), 'text' => (string) ($x['text'] ?? '')])->values();
    $raster = ['2' => 'sm:grid-cols-2', '3' => 'sm:grid-cols-3', '4' => 'sm:grid-cols-3 lg:grid-cols-4'][(string) $b->wert('spalten', 3)] ?? 'sm:grid-cols-3';
@endphp
@if ($bilder->isNotEmpty())
    <div x-data="galerie({{ \Illuminate\Support\Js::from($bilder) }})" x-on:keydown.window="taste($event)" data-galerie>
        @if (trim((string) $b->wert('titel')) !== '')<h2 class="titel mb-4 text-xl sm:text-2xl">{{ $b->wert('titel') }}</h2>@endif
        <ul class="grid grid-cols-2 gap-2 {{ $raster }}">
            @foreach ($bilder as $i => $bild)
                <li><button type="button" class="group block w-full bg-nacht" x-on:click="oeffnen({{ $i }})" aria-label="Bild {{ $i + 1 }} gross ansehen{{ $bild['text'] ? ': '.$bild['text'] : '' }}">
                    <img src="{{ $bild['url'] }}" alt="{{ $bild['text'] }}" loading="lazy" class="aspect-square w-full object-cover transition-opacity group-hover:opacity-90">
                </button></li>
            @endforeach
        </ul>
        <div x-show="offen" x-cloak class="fixed inset-0 z-50 flex flex-col bg-nacht text-white" role="dialog" aria-modal="true" aria-label="Bildergalerie"
             x-on:touchstart.passive="wischStart($event)" x-on:touchend.passive="wischEnde($event)">
            <div class="flex items-center justify-between px-4 py-3">
                <span class="text-xs font-bold uppercase tracking-label text-white/75"><span x-text="index + 1"></span> / {{ $bilder->count() }}</span>
                <button type="button" class="flex h-11 w-11 items-center justify-center hover:bg-white/10" x-on:click="schliessen()" aria-label="Schliessen">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>
            <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 sm:px-16">
                <img :src="aktuell().url" :alt="aktuell().text" class="max-h-full max-w-full object-contain">
                @if ($bilder->count() > 1)
                    <button type="button" class="absolute left-1 top-1/2 flex h-12 w-12 -translate-y-1/2 items-center justify-center bg-nacht/70 hover:bg-white/10 sm:left-3" x-on:click="zurueck()" aria-label="Vorheriges Bild">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></button>
                    <button type="button" class="absolute right-1 top-1/2 flex h-12 w-12 -translate-y-1/2 items-center justify-center bg-nacht/70 hover:bg-white/10 sm:right-3" x-on:click="weiter()" aria-label="Nächstes Bild">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg></button>
                @endif
            </div>
            <p class="min-h-[3rem] px-4 py-3 text-center text-sm text-white/90" x-text="aktuell().text"></p>
        </div>
    </div>
@endif
