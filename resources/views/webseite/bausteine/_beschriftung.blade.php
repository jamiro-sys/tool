{{-- Bildbeschriftung unter einem Bild: Zeile 1 fett (Name oder Titel), Zeile 2 Funktion oder Beschreibung --}}
@php $bName = trim((string) ($name ?? '')); $bText = trim((string) ($text ?? '')); @endphp
@if ($bName !== '' || $bText !== '')
    <figcaption class="{{ $klasse ?? 'pt-2' }}" data-beschriftung>
        @if ($bName !== '')<span class="titel block text-sm leading-tight [overflow-wrap:anywhere] sm:text-base" data-bild-name>{{ $bName }}</span>@endif
        @if ($bText !== '')<span class="mt-0.5 block text-xs text-beton [overflow-wrap:anywhere] sm:text-sm" data-bild-text>{{ $bText }}</span>@endif
    </figcaption>
@endif
