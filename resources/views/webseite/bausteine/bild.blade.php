{{-- Einzelbild: ganze Breite (zugeschnitten), breit oder schmal, mit Bildunterschrift --}}
@php $url = \App\Support\WebseiteBild::url($b->wert('bild') ?: null); $text = trim((string) $b->wert('text')); $alt = trim((string) $b->wert('alt')) ?: $text; $link = trim((string) $b->wert('link')); $extern = (bool) preg_match('#^https?://#i', $link); @endphp
@if ($url)
    @if ($b->wert('breite') === 'voll')
        <figure data-bild="voll">
            @if ($link)<a href="{{ $link }}" class="block" @if ($extern) target="_blank" rel="noopener" @endif>@endif<div class="h-56 w-full overflow-hidden bg-nacht sm:h-72 md:h-[26rem]"><img src="{{ $url }}" alt="{{ $alt }}" class="h-full w-full object-cover"></div>@if ($link)</a>@endif
            @if ($text)<figcaption class="mx-auto max-w-6xl px-[6%] pt-2 text-xs text-beton md:px-[4%]">{{ $text }}</figcaption>@endif
        </figure>
    @else
        <figure class="{{ $b->wert('breite') === 'schmal' ? 'mx-auto max-w-2xl' : '' }}" data-bild="{{ $b->wert('breite') }}">
            @if ($link)<a href="{{ $link }}" class="block" @if ($extern) target="_blank" rel="noopener" @endif>@endif<img src="{{ $url }}" alt="{{ $alt }}" loading="lazy" class="w-full {{ $b->wert('breite') === 'breit' ? 'max-h-[28rem] object-cover' : '' }}">@if ($link)</a>@endif
            @if ($text)<figcaption class="pt-2 text-xs text-beton">{{ $text }}</figcaption>@endif
        </figure>
    @endif
@endif
