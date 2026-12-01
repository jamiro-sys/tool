{{-- Text mit Textformat (keine eigenen HTML-Tags moeglich) --}}
@php $titel = trim((string) $b->wert('titel')); $text = trim((string) $b->wert('text')); @endphp
@if ($titel !== '' || $text !== '')
    {{-- Im Editor zentrierter Text: Textspalte ebenfalls mittig, sonst wirkt "zentriert" schief --}}
    <div class="max-w-3xl {{ preg_match('/text-align: (center|right)/', $text) ? 'mx-auto' : '' }}">
        @if ($titel !== '')<h2 class="titel text-xl sm:text-2xl">{{ $titel }}</h2>@endif
        @if ($text !== '')<div class="webtext {{ $titel !== '' ? 'mt-3' : '' }}">{{ \App\Support\Textformat::html($text) }}</div>@endif
    </div>
@endif
