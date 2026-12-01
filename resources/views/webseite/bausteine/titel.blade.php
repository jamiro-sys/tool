{{-- Seitentitel: Ueberzeile in Rot, grosser Titel, kurzer Einleitungstext. Leerer Titel = Name der Seite. --}}
@php $t = trim((string) $b->wert('titel')) ?: ($b->seite === 'start' ? 'Raiffeisen-Hallencup' : $name); $tag = $erster ? 'h1' : 'h2'; @endphp
<div class="{{ $b->wert('gross') ? 'pt-2 md:pt-8' : 'pt-2 md:pt-6' }}">
    @if (trim((string) $b->wert('ueber')) !== '')<p class="label text-rot">{{ $b->wert('ueber') }}</p>@endif
    <{{ $tag }} class="titel mt-2 [overflow-wrap:anywhere] {{ $b->wert('gross') ? 'text-5xl sm:text-6xl md:text-7xl' : 'text-4xl sm:text-5xl md:text-6xl' }}">{!! nl2br(e($t)) !!}</{{ $tag }}>
    @if (trim((string) $b->wert('text')) !== '')<div class="webtext mt-5 max-w-2xl">{{ \App\Support\Textformat::html($b->wert('text')) }}</div>@endif
</div>
