{{-- Team: Personen mit Foto, Funktion, kurzem Text und Kontakt --}}
@php
    $personen = collect((array) $b->wert('personen', []))->filter(fn ($p) => trim((string) ($p['name'] ?? '')) !== '' || ! empty($p['bild']));
    $titel = trim((string) $b->wert('titel'));
    // Anzahl pro Zeile frei: am Handy spalten_handy, am Tablet hoechstens 4, am PC spalten
    $n = max(2, min(8, (int) $b->wert('spalten', 4)));
    $nh = max(1, min(3, (int) $b->wert('spalten_handy', 2)));
    $form = $b->wert('form', 'quadrat');
    $foto = ['quadrat' => 'aspect-square w-full', 'hoch' => 'aspect-[4/5] w-full', 'rund' => 'mx-auto aspect-square w-3/4 rounded-full'][$form] ?? 'aspect-square w-full';
@endphp
@if ($personen->isNotEmpty())
    <div data-team>
        @if ($titel !== '')<h2 class="titel mb-4 text-xl sm:text-2xl">{{ $titel }}</h2>@endif
        {{-- Nach Bereich gruppiert (Reihenfolge der Liste); ohne Bereich keine Zwischentitel --}}
        @php $gruppiert = (bool) $b->wert('gruppieren'); $gruppen = $gruppiert ? $personen->groupBy(fn ($p) => trim((string) ($p['bereich'] ?? ''))) : collect(['' => $personen]); @endphp
        <div class="space-y-8">
        @foreach ($gruppen as $bereich => $mitglieder)
            <section>
                @if ($bereich !== '')<h3 class="titel mb-3 border-b-2 border-rot pb-2 text-base sm:text-lg" data-bereich>{{ $bereich }}</h3>@endif
                <ul class="team-liste flex flex-wrap {{ $n >= 6 ? 'gap-3' : 'gap-4' }}" style="--n: {{ $n }}; --nh: {{ $nh }}">
                @foreach ($mitglieder as $p)
                    @php $url = \App\Support\WebseiteBild::url($p['bild'] ?? null); $email = trim((string) ($p['email'] ?? '')); $tel = trim((string) ($p['telefon'] ?? '')); @endphp
                    <li class="{{ $form === 'rund' ? 'text-center' : '' }}" data-person>
                        <div class="{{ $foto }} overflow-hidden bg-nacht/10">
                            @if ($url)
                                <img src="{{ $url }}" alt="{{ $p['name'] ?? '' }}" loading="lazy" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full w-full items-center justify-center text-3xl font-extrabold uppercase text-nacht/40" aria-hidden="true">{{ collect(preg_split('/\s+/', trim((string) ($p['name'] ?? ''))))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}</div>
                            @endif
                        </div>
                        <div class="pt-3">
                            @php
                                $rolle = trim((string) ($p['rolle'] ?? '')); $bereichP = trim((string) ($p['bereich'] ?? ''));
                                // Ohne Gliederung steht der Bereich bei der Person, ausser er steckt schon in der Funktion
                                $zeigeBereich = ! $gruppiert && $bereichP !== '' && ! str_contains(mb_strtolower($rolle), mb_strtolower($bereichP));
                            @endphp
                            @if ($rolle !== '')<p class="label text-rot [overflow-wrap:anywhere]">{{ $rolle }}</p>@elseif ($zeigeBereich)<p class="label text-rot [overflow-wrap:anywhere]">{{ $bereichP }}</p>@php $zeigeBereich = false; @endphp @endif
                            @if (($p['name'] ?? '') !== '')<h4 class="titel mt-1 [overflow-wrap:anywhere] {{ $n >= 6 ? 'text-sm' : 'text-lg' }}">{{ $p['name'] }}</h4>@endif
                            @if ($zeigeBereich)<p class="mt-0.5 text-xs text-beton [overflow-wrap:anywhere]">{{ $bereichP }}</p>@endif
                            @if (($p['text'] ?? '') !== '')<p class="mt-2 whitespace-pre-line text-sm">{{ $p['text'] }}</p>@endif
                            @if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL))<a href="mailto:{{ $email }}" class="mt-2 block break-all text-sm font-bold underline underline-offset-2">{{ $email }}</a>@endif
                            @if ($tel !== '')<a href="tel:{{ preg_replace('/[^0-9+]/', '', $tel) }}" class="mt-1 block text-sm">{{ $tel }}</a>@endif
                        </div>
                    </li>
                @endforeach
                </ul>
            </section>
        @endforeach
        </div>
    </div>
@endif
