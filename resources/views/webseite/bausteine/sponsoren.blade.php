{{-- Sponsoren: gross (Hauptsponsor plus Raster) oder als Logo-Band --}}
@php $sponsoren = \App\Support\Bausteine::sponsoren(); $titel = trim((string) $b->wert('titel')); @endphp
@if ($b->wert('anzeige') === 'gruppen')
    {{-- Nach Gruppen wie auf fcmuensterlingen.ch: Hauptsponsor zuerst, dann die Gruppen in der Reihenfolge ihrer Sponsoren, ohne Gruppe am Schluss --}}
    @php
        $gruppen = $sponsoren->groupBy(fn ($s) => $s->hauptsponsor ? "\0haupt" : (trim((string) $s->gruppe) ?: "\0weitere"))
            ->sortBy(fn ($g, $k) => $k === "\0haupt" ? -1 : ($k === "\0weitere" ? PHP_INT_MAX : $g->min('sortierung')));
        $gruppenName = fn ($k) => match ($k) { "\0haupt" => \App\Support\Bausteine::text($b, 'haupt'), "\0weitere" => \App\Support\Bausteine::text($b, 'weitere'), default => $k };
    @endphp
    <div data-sponsorengruppen>
        @if ($titel !== '')<h2 class="titel mb-6 text-2xl sm:text-3xl">{{ $titel }}</h2>@endif
        @if ($sponsoren->isEmpty())
            <p class="karte-hell border-l-4 border-gelb bg-white px-5 py-4 text-sm">{{ \App\Support\Bausteine::text($b, 'leer') }}</p>
        @else
            <div class="grid gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($gruppen as $k => $liste)
                    <section data-sponsorgruppe>
                        <h3 class="font-titel text-xl font-bold uppercase text-rot [overflow-wrap:anywhere] sm:text-2xl">{{ $gruppenName($k) }}</h3>
                        <ul class="mt-4 flex flex-wrap items-center gap-x-6 gap-y-4">
                            @foreach ($liste as $s)
                                <li data-sponsor>
                                    <a @if ($s->url) href="{{ $s->url }}" target="_blank" rel="noopener" @endif class="flex min-h-[56px] items-center">
                                        @if ($s->logo_pfad)<img src="{{ route('webseite.logo', $s) }}" alt="{{ $s->name }}" loading="lazy" class="{{ $s->hauptsponsor ? 'max-h-20' : 'max-h-14' }} w-auto max-w-[220px] object-contain">@else<span class="text-base font-bold">{{ $s->name }}</span>@endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
@elseif ($b->wert('anzeige') === 'band')
    @if ($sponsoren->isNotEmpty())
        <div data-sponsorenband>
            @if ($titel !== '')<h2 class="titel mb-4 text-xl">{{ $titel }}</h2>@endif
            <ul class="karte-hell grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($sponsoren as $s)
                    <li class="bg-white" data-sponsor>
                        <a @if ($s->url) href="{{ $s->url }}" target="_blank" rel="noopener" @endif class="flex h-24 items-center justify-center p-4 text-center">
                            @if ($s->logo_pfad)<img src="{{ route('webseite.logo', $s) }}" alt="{{ $s->name }}" loading="lazy" class="max-h-12 w-auto max-w-full object-contain">@else<span class="text-xs font-bold">{{ $s->name }}</span>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <p class="karte-hell border-l-4 border-gelb bg-white px-5 py-4 text-sm">{{ \App\Support\Bausteine::text($b, 'leer') }}</p>
    @endif
@else
    @php $haupt = $sponsoren->where('hauptsponsor', true); $weitere = $sponsoren->where('hauptsponsor', false); @endphp
    <div class="space-y-8">
        @if ($titel !== '')<h2 class="titel text-xl">{{ $titel }}</h2>@endif
        @if ($sponsoren->isEmpty())
            <p class="karte-hell border-l-4 border-gelb bg-white px-5 py-4 text-sm">{{ \App\Support\Bausteine::text($b, 'leer') }}</p>
        @endif
        @foreach ($haupt as $s)
            <div class="karte-hell border-l-4 border-rot bg-white p-6 sm:p-8" data-sponsor>
                <p class="label text-rot">{{ \App\Support\Bausteine::text($b, 'haupt') }}</p>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-6">
                    <h2 class="titel text-2xl sm:text-3xl">{{ $s->name }}</h2>
                    @if ($s->logo_pfad)<img src="{{ route('webseite.logo', $s) }}" alt="{{ $s->name }}" class="h-16 w-auto max-w-[260px] object-contain sm:h-20">@endif
                </div>
                @if ($s->url)<a href="{{ $s->url }}" target="_blank" rel="noopener" class="knopf-rahmen mt-5">{{ \App\Support\Bausteine::text($b, 'besuchen') }}</a>@endif
            </div>
        @endforeach
        @if ($weitere->isNotEmpty())
            <div>
                @if ($haupt->isNotEmpty())<h2 class="titel text-xl">{{ \App\Support\Bausteine::text($b, 'weitere') }}</h2>@endif
                <ul class="karte-hell mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($weitere as $s)
                        <li data-sponsor>
                            <a @if ($s->url) href="{{ $s->url }}" target="_blank" rel="noopener" @endif class="flex h-32 flex-col items-center justify-center gap-2 bg-white p-4 text-center {{ $s->url ? 'hover:outline hover:outline-1 hover:outline-nacht/20' : '' }}">
                                @if ($s->logo_pfad)
                                    <img src="{{ route('webseite.logo', $s) }}" alt="{{ $s->name }}" class="max-h-16 w-auto max-w-full object-contain">
                                @else
                                    <span class="text-sm font-bold">{{ $s->name }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endif
