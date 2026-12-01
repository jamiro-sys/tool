{{-- Kontaktbox: Text, E-Mail und Telefon --}}
@php $text = trim((string) $b->wert('text')); $email = trim((string) $b->wert('email')); $tel = trim((string) $b->wert('telefon')); $titel = trim((string) $b->wert('titel')); @endphp
@if ($text === '' && $email === '' && $tel === '')
    <p class="karte-hell border-l-4 border-gelb bg-white px-5 py-4 text-sm">{{ \App\Support\Bausteine::text($b, 'leer') }}</p>
@else
    <div class="karte-hell max-w-2xl border-l-4 border-rot bg-white p-5 sm:p-6" data-kontakt>
        @if ($titel !== '')<h2 class="titel mb-3 text-xl">{{ $titel }}</h2>@endif
        @if ($text !== '')<div class="webtext">{{ \App\Support\Textformat::html($text) }}</div>@endif
        <div class="mt-5 flex flex-wrap gap-3">
            @if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL))
                <a href="mailto:{{ $email }}" class="knopf-rot max-w-full">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14"/><path d="M3 7l9 6 9-6"/></svg>
                    <span class="truncate normal-case tracking-normal">{{ $email }}</span></a>
            @endif
            @if ($tel !== '')
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $tel) }}" class="knopf-rahmen">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6A19.8 19.8 0 012.1 4.2 2 2 0 014.1 2h3a2 2 0 012 1.7c.1 1 .4 1.9.7 2.8a2 2 0 01-.5 2.1L8.1 9.9a16 16 0 006 6l1.3-1.3a2 2 0 012.1-.4c.9.3 1.8.6 2.8.7a2 2 0 011.7 2z"/></svg>
                    {{ $tel }}</a>
            @endif
        </div>
    </div>
@endif
