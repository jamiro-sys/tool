<x-webseite :titel="\App\Support\Webseite::name('infos')">
    @include('webseite._kopf', ['ueber' => 'Infos und Downloads', 'titel' => \App\Support\Webseite::name('infos')])
    @php $leer = $hallen->isEmpty() && $texte->filter()->isEmpty() && $downloads->isEmpty(); @endphp
    <section class="mx-auto grid max-w-6xl gap-6 px-[6%] md:grid-cols-2 md:px-[4%]">
        @if ($leer)
            <p class="border-l-4 border-gelb bg-white px-5 py-4 text-sm md:col-span-2">Die Infos zum nächsten Turnier folgen.</p>
        @endif

        @foreach ($hallen as $h)
            <div class="border-l-4 border-rot bg-white p-5 sm:p-6">
                <p class="label text-rot">Halle</p>
                <h2 class="titel mt-2 text-2xl">{{ $h->name }}</h2>
                @if ($h->adresse || $h->ort)
                    <p class="mt-3 whitespace-pre-line text-sm">{{ $h->adresse }}@if ($h->ort && ! str_contains((string) $h->adresse, $h->ort))
{{ $h->ort }}@endif</p>
                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode(trim($h->name.' '.$h->adresse.' '.$h->ort)) }}" target="_blank" rel="noopener" class="knopf-rahmen mt-4">Auf der Karte zeigen</a>
                @endif
            </div>
        @endforeach

        @foreach (['anfahrt' => 'Anfahrt und Parkieren', 'festwirtschaft' => 'Festwirtschaft', 'allgemein' => 'Gut zu wissen'] as $k => $ueberschrift)
            @if ($texte[$k])
                <div class="bg-white p-5 sm:p-6">
                    <h2 class="titel text-xl">{{ $ueberschrift }}</h2>
                    <div class="webtext mt-3">{{ \App\Support\Textformat::html($texte[$k]) }}</div>
                </div>
            @endif
        @endforeach

        @if ($downloads->isNotEmpty())
            <div class="bg-white md:col-span-2">
                <h2 class="titel border-b border-nacht/10 px-5 py-4 text-xl sm:px-6">Downloads</h2>
                <ul class="divide-y divide-nacht/10">
                    @foreach ($downloads as $d)
                        <li><a href="{{ route('webseite.download', $d) }}" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-kreide sm:px-6" data-download>
                            <span class="flex items-center gap-3"><svg class="h-5 w-5 shrink-0 text-rot" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M14 3H6v18h12V7z"/><path d="M14 3v4h4"/></svg>
                                <span class="text-sm font-bold">{{ $d->titel }}</span></span>
                            <span class="label shrink-0">{{ strtoupper(pathinfo($d->pfad, PATHINFO_EXTENSION)) }}</span>
                        </a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
</x-webseite>
