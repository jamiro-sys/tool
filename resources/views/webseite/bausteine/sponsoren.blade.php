{{-- Sponsoren: gross (Hauptsponsor plus Raster) oder als Logo-Band --}}
@php $sponsoren = \App\Support\Bausteine::sponsoren(); $titel = trim((string) $b->wert('titel')); @endphp
@if ($b->wert('anzeige') === 'band')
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
