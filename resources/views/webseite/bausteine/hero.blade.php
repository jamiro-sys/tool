{{-- Banner ueber die ganze Breite: Foto mit anthrazitfarbener Abdeckung oder Farbflaeche, Titel und Knopf --}}
@php
    $url = \App\Support\WebseiteBild::url($b->wert('bild') ?: null);
    $titel = trim((string) $b->wert('titel')); $ueber = trim((string) $b->wert('ueber')); $text = trim((string) $b->wert('text'));
    $knopf = trim((string) $b->wert('knopf_text')) !== '' && trim((string) $b->wert('knopf_link')) !== '';
    // Mit Foto immer Anthrazit abgedeckt, sonst die gewaehlte Farbe
    $farbe = $url ? 'nacht' : $b->hintergrund;
    $flaeche = ['nacht' => 'flaeche-nacht bg-nacht text-white', 'rot' => 'flaeche-rot bg-rot text-white', 'weiss' => 'bg-kreide', 'kreide' => 'bg-white border-y border-nacht/10'][$farbe] ?? 'flaeche-nacht bg-nacht text-white';
@endphp
@if ($url || $titel !== '' || $text !== '')
    <section class="relative overflow-hidden {{ $flaeche }}" data-banner>
        @if ($url)
            <img src="{{ $url }}" alt="" class="absolute inset-0 h-full w-full object-cover">
            <div class="absolute inset-0 bg-nacht/60" aria-hidden="true"></div>
        @endif
        <div class="relative mx-auto max-w-6xl px-[6%] md:px-[4%] {{ $b->wert('hoehe') === 'gross' ? 'py-20 md:py-36' : 'py-12 md:py-20' }}">
            @if ($ueber !== '')<p class="label {{ $url ? 'text-white/80' : 'text-rot' }}">{{ $ueber }}</p>@endif
            @if ($titel !== '')<h2 class="titel mt-2 max-w-4xl text-4xl [overflow-wrap:anywhere] sm:text-5xl md:text-6xl {{ $url ? 'text-white' : '' }}">{!! nl2br(e($titel)) !!}</h2>@endif
            @if ($text !== '')<p class="mt-4 max-w-2xl whitespace-pre-line text-base sm:text-lg {{ $url ? 'text-white/90' : '' }}">{{ $text }}</p>@endif
            @if ($knopf)<a href="{{ $b->wert('knopf_link') }}" class="knopf-rot mt-6" @if (preg_match('#^https?://#i', $b->wert('knopf_link'))) target="_blank" rel="noopener" @endif>{{ $b->wert('knopf_text') }}</a>@endif
        </div>
    </section>
@endif
