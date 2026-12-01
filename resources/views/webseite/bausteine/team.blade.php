{{-- Team: Personen mit Foto, Funktion, kurzem Text und Kontakt --}}
@php
    $personen = collect((array) $b->wert('personen', []))->filter(fn ($p) => trim((string) ($p['name'] ?? '')) !== '' || ! empty($p['bild']));
    $titel = trim((string) $b->wert('titel'));
    // Breite je Person: umbrechende Reihe, damit «Zentriert» auch die letzte Reihe mittig setzt
    $spalten = ['2' => 'sm:w-[calc(50%-0.5rem)]', '3' => 'sm:w-[calc(50%-0.5rem)] lg:w-[calc(33.333%-0.667rem)]', '4' => 'sm:w-[calc(33.333%-0.667rem)] lg:w-[calc(25%-0.75rem)]'][(string) $b->wert('spalten', 4)] ?? 'sm:w-[calc(33.333%-0.667rem)] lg:w-[calc(25%-0.75rem)]';
    $form = $b->wert('form', 'quadrat');
    $foto = ['quadrat' => 'aspect-square w-full', 'hoch' => 'aspect-[4/5] w-full', 'rund' => 'mx-auto aspect-square w-3/4 rounded-full'][$form] ?? 'aspect-square w-full';
@endphp
@if ($personen->isNotEmpty())
    <div data-team>
        @if ($titel !== '')<h2 class="titel mb-4 text-xl sm:text-2xl">{{ $titel }}</h2>@endif
        <ul class="flex flex-wrap gap-4">
            @foreach ($personen as $p)
                @php $url = \App\Support\WebseiteBild::url($p['bild'] ?? null); $email = trim((string) ($p['email'] ?? '')); $tel = trim((string) ($p['telefon'] ?? '')); @endphp
                <li class="w-[calc(50%-0.5rem)] {{ $spalten }} {{ $form === 'rund' ? 'text-center' : '' }}" data-person>
                    <div class="{{ $foto }} overflow-hidden bg-nacht/10">
                        @if ($url)
                            <img src="{{ $url }}" alt="{{ $p['name'] ?? '' }}" loading="lazy" class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full w-full items-center justify-center text-3xl font-extrabold uppercase text-nacht/40" aria-hidden="true">{{ collect(preg_split('/\s+/', trim((string) ($p['name'] ?? ''))))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}</div>
                        @endif
                    </div>
                    <div class="pt-3">
                        @if (($p['rolle'] ?? '') !== '')<p class="label text-rot">{{ $p['rolle'] }}</p>@endif
                        @if (($p['name'] ?? '') !== '')<h3 class="titel mt-1 text-lg">{{ $p['name'] }}</h3>@endif
                        @if (($p['text'] ?? '') !== '')<p class="mt-2 whitespace-pre-line text-sm">{{ $p['text'] }}</p>@endif
                        @if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL))<a href="mailto:{{ $email }}" class="mt-2 block break-all text-sm font-bold underline underline-offset-2">{{ $email }}</a>@endif
                        @if ($tel !== '')<a href="tel:{{ preg_replace('/[^0-9+]/', '', $tel) }}" class="mt-1 block text-sm">{{ $tel }}</a>@endif
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
@endif
