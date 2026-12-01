{{-- Turnierliste: kommende Turniere als Karten, auf Wunsch mit Band "Naechstes Turnier" und Resultaten frueherer Turniere --}}
@php
    $anzeige = $b->wert('anzeige', 'kommende');
    $kommende = $anzeige === 'resultate' ? collect() : \App\Support\Bausteine::kommende();
    $vergangene = $anzeige === 'kommende' ? collect() : \App\Support\Bausteine::vergangene();
    $titel = trim((string) $b->wert('titel'));
@endphp
@if ($anzeige !== 'resultate' || $vergangene->isNotEmpty())
    <div class="space-y-8" data-turnierliste>
        @if ($b->wert('band') && $kommende->first())
            {{-- Tempo-Band mit dem naechsten Turnier --}}
            <div class="overflow-hidden py-1">
                <div class="inline-block -skew-x-12 bg-rot px-6 py-3 text-white {{ $b->hintergrund === 'rot' ? 'outline outline-2 outline-white' : '' }}">
                    <p class="skew-x-12 text-sm font-extrabold uppercase tracking-tight sm:text-lg">{{ \App\Support\Bausteine::text($b, 'band') }} {{ $kommende->first()->webseiteDatum() }}</p>
                </div>
            </div>
        @endif

        @if ($anzeige === 'kommende')
            <div>
                @if ($titel !== '')<h2 class="titel text-xl">{{ $titel }}</h2>@endif
                @if ($kommende->isEmpty())
                    <p class="karte-hell mt-4 border-l-4 border-gelb bg-white px-5 py-4 text-sm">{{ \App\Support\Bausteine::text($b, 'leer') }}</p>
                @else
                    <div class="mt-4 grid gap-4 md:grid-cols-2">
                        @foreach ($kommende as $a)
                            @include('webseite._turnier', ['a' => $a, 'knopf' => \App\Support\Bausteine::text($b, 'spielplan')])
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            @if ($anzeige === 'beide' && $kommende->isEmpty() && $vergangene->isEmpty())
                <p class="karte-hell border-l-4 border-gelb bg-white px-5 py-4 text-sm">{{ \App\Support\Bausteine::text($b, 'leer_alle') }}</p>
            @endif
            @if ($kommende->isNotEmpty())
                <div>
                    @if ($titel !== '')<h2 class="titel text-xl">{{ $titel }}</h2>@endif
                    <div class="mt-4 grid gap-4 md:grid-cols-2">
                        @foreach ($kommende as $a)
                            @include('webseite._turnier', ['a' => $a, 'knopf' => \App\Support\Bausteine::text($b, 'spielplan')])
                        @endforeach
                    </div>
                </div>
            @endif
            @if ($vergangene->isNotEmpty())
                <div>
                    <h2 class="titel text-xl">{{ $anzeige === 'resultate' && $titel !== '' ? $titel : \App\Support\Bausteine::text($b, 'resultate_titel') }}</h2>
                    <ul class="karte-hell mt-4 divide-y divide-nacht/10 border border-nacht/10 bg-white">
                        @foreach ($vergangene as $a)
                            @php $link = $a->spielplanLink(); @endphp
                            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                                <span><span class="block text-sm font-bold">{{ $a->turnier?->name ?? 'Turnier' }}</span><span class="text-sm text-beton">{{ $a->webseiteDatum() }}</span></span>
                                @if ($link)
                                    <a href="{{ $link->url }}" target="_blank" rel="noopener" class="knopf-rahmen">{{ \App\Support\Bausteine::text($b, 'resultate_knopf') }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endif
    </div>
@endif
