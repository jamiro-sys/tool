{{--
    Banner ueber die ganze Breite. Mit Foto entweder rot getoent wie auf fcmuensterlingen.ch (Foto rot-weiss,
    Text auf einem roten Feld) oder farbig mit anthrazitfarbener Abdeckung. Ohne Foto eine Farbflaeche.
--}}
@php
    $url = \App\Support\WebseiteBild::url($b->wert('bild') ?: null);
    $titel = trim((string) $b->wert('titel')); $ueber = trim((string) $b->wert('ueber')); $text = trim((string) $b->wert('text'));
    $knopf = trim((string) $b->wert('knopf_text')) !== '' && trim((string) $b->wert('knopf_link')) !== '';
    $extern = (bool) preg_match('#^https?://#i', (string) $b->wert('knopf_link'));
    // Aeltere Banner ohne Angabe bleiben dunkel abgedeckt
    $rot = $url && $b->wert('bildstil', 'dunkel') === 'rot';
    $gross = $b->wert('hoehe') === 'gross';
    $mitText = $ueber !== '' || $titel !== '' || $text !== '' || $knopf;
    $farbe = $url ? 'nacht' : $b->hintergrund;
    $flaeche = ['nacht' => 'flaeche-nacht bg-nacht text-white', 'rot' => 'flaeche-rot bg-rot text-white', 'weiss' => 'bg-kreide', 'kreide' => 'bg-white border-y border-nacht/10'][$farbe] ?? 'flaeche-nacht bg-nacht text-white';
@endphp
@if ($rot)
    <section class="flaeche-rot relative isolate overflow-hidden bg-rot text-white" data-banner data-bildstil="rot">
        {{-- Am Handy steht der Text unter dem Foto, am PC auf einem roten Feld im Foto --}}
        <div class="relative {{ $gross ? 'h-60' : 'h-48' }} sm:absolute sm:inset-0 sm:h-auto">
            <img src="{{ $url }}" alt="" class="absolute inset-0 h-full w-full object-cover grayscale mix-blend-screen">
        </div>
        <div class="relative mx-auto flex max-w-6xl items-end sm:px-[4%] {{ $gross ? 'sm:min-h-[420px] sm:py-10 md:min-h-[560px] md:py-12' : 'sm:min-h-[320px] sm:py-8 md:min-h-[420px] md:py-10' }} {{ $mitText ? '' : 'hidden sm:flex' }}">
            @if ($mitText)
                <div class="w-full bg-rot px-[6%] py-6 sm:w-auto sm:max-w-3xl sm:px-8 sm:py-7">
                    @if ($ueber !== '')<p class="label text-white/80">{{ $ueber }}</p>@endif
                    @if ($titel !== '')<h2 class="titel mt-1 text-3xl text-white [overflow-wrap:anywhere] sm:text-5xl md:text-6xl">{!! nl2br(e($titel)) !!}</h2>@endif
                    @if ($text !== '')<p class="mt-3 whitespace-pre-line text-base text-white sm:text-lg">{{ $text }}</p>@endif
                    @if ($knopf)<a href="{{ $b->wert('knopf_link') }}" class="knopf mt-5 bg-white text-nacht hover:bg-kreide" @if ($extern) target="_blank" rel="noopener" @endif>{{ $b->wert('knopf_text') }}</a>@endif
                </div>
            @endif
        </div>
    </section>
@elseif ($url || $titel !== '' || $text !== '')
    <section class="relative overflow-hidden {{ $flaeche }}" data-banner>
        @if ($url)
            <img src="{{ $url }}" alt="" class="absolute inset-0 h-full w-full object-cover">
            <div class="absolute inset-0 bg-nacht/60" aria-hidden="true"></div>
        @endif
        <div class="relative mx-auto max-w-6xl px-[6%] md:px-[4%] {{ $gross ? 'py-20 md:py-36' : 'py-12 md:py-20' }} {{ $url && ! $mitText ? ($gross ? 'min-h-[300px] md:min-h-[560px]' : 'min-h-[220px] md:min-h-[420px]') : '' }}">
            @if ($ueber !== '')<p class="label {{ $url ? 'text-white/80' : 'text-rot' }}">{{ $ueber }}</p>@endif
            @if ($titel !== '')<h2 class="titel mt-2 max-w-4xl text-4xl [overflow-wrap:anywhere] sm:text-5xl md:text-6xl {{ $url ? 'text-white' : '' }}">{!! nl2br(e($titel)) !!}</h2>@endif
            @if ($text !== '')<p class="mt-4 max-w-2xl whitespace-pre-line text-base sm:text-lg {{ $url ? 'text-white/90' : '' }}">{{ $text }}</p>@endif
            @if ($knopf)<a href="{{ $b->wert('knopf_link') }}" class="knopf-rot mt-6" @if ($extern) target="_blank" rel="noopener" @endif>{{ $b->wert('knopf_text') }}</a>@endif
        </div>
    </section>
@endif
