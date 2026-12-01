{{-- Text mit Textformat (keine eigenen HTML-Tags moeglich) --}}
@php $titel = trim((string) $b->wert('titel')); $text = trim((string) $b->wert('text')); @endphp
@if ($titel !== '' || $text !== '')
    <div class="max-w-3xl">
        @if ($titel !== '')<h2 class="titel text-xl sm:text-2xl">{{ $titel }}</h2>@endif
        @if ($text !== '')<div class="webtext {{ $titel !== '' ? 'mt-3' : '' }}">{{ \App\Support\Textformat::html($text) }}</div>@endif
    </div>
@endif
