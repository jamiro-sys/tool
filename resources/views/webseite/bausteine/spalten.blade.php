{{-- Zwei Spalten: Text und Bild nebeneinander, am Handy untereinander (Bild oben) --}}
@php
    $url = \App\Support\WebseiteBild::url($b->wert('bild') ?: null);
    $titel = trim((string) $b->wert('titel')); $text = trim((string) $b->wert('text'));
    $knopf = trim((string) $b->wert('knopf_text')) !== '' && trim((string) $b->wert('knopf_link')) !== '';
@endphp
@if ($url || $titel !== '' || $text !== '')
    <div class="grid items-center gap-6 md:grid-cols-2 md:gap-10" data-spalten>
        @if ($url)
            <figure class="{{ $b->wert('bild_seite') === 'rechts' ? 'md:order-2' : '' }}">
                <img src="{{ $url }}" alt="{{ trim($b->wert('bild_name').' '.$b->wert('bild_text')) ?: $titel }}" loading="lazy" class="w-full object-cover">
                @include('webseite.bausteine._beschriftung', ['name' => $b->wert('bild_name'), 'text' => $b->wert('bild_text')])
            </figure>
        @endif
        <div class="{{ $url ? '' : 'md:col-span-2' }}">
            @if ($titel !== '')<h2 class="titel text-2xl sm:text-3xl">{{ $titel }}</h2>@endif
            @if ($text !== '')<div class="webtext {{ $titel !== '' ? 'mt-4' : '' }}">{{ \App\Support\Textformat::html($text) }}</div>@endif
            @if ($knopf)<a href="{{ $b->wert('knopf_link') }}" class="knopf-rot mt-5" @if (preg_match('#^https?://#i', $b->wert('knopf_link'))) target="_blank" rel="noopener" @endif>{{ $b->wert('knopf_text') }}</a>@endif
        </div>
    </div>
@endif
