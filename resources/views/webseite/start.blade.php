<x-webseite>
    @php $naechstes = $kommende->first(); $bild = \App\Support\WebseiteBild::url(\App\Support\Webseite::titelbild()); @endphp
    @if ($bild)
        {{-- Titelbild ueber die ganze Breite, eigenes Foto vom Turnier --}}
        <div class="relative h-56 w-full overflow-hidden bg-nacht sm:h-72 md:h-[26rem]" data-titelbild>
            <img src="{{ $bild }}" alt="" class="h-full w-full object-cover">
        </div>
    @endif
    <section class="mx-auto max-w-6xl px-[6%] pb-8 pt-10 md:px-[4%] md:pt-16">
        <p class="label text-rot">FC Münsterlingen</p>
        <h1 class="titel mt-2 text-5xl sm:text-6xl md:text-7xl">Raiffeisen-<br>Hallencup</h1>
        @if ($begruessung)
            <div class="webtext mt-5 max-w-2xl">{{ \App\Support\Textformat::html($begruessung) }}</div>
        @endif
    </section>

    @if ($naechstes)
        {{-- Tempo-Band mit dem naechsten Turnier --}}
        <div class="overflow-hidden py-2">
            <div class="mx-auto max-w-6xl px-[6%] md:px-[4%]">
                <div class="inline-block -skew-x-12 bg-rot px-6 py-3 text-white">
                    <p class="skew-x-12 text-sm font-extrabold uppercase tracking-tight sm:text-lg">Nächstes Turnier: {{ $naechstes->webseiteDatum() }}</p>
                </div>
            </div>
        </div>
    @endif

    <section class="mx-auto max-w-6xl px-[6%] pt-8 md:px-[4%]">
        <h2 class="titel text-xl">{{ \App\Support\Webseite::name('start') }}</h2>
        @if ($kommende->isEmpty())
            <p class="mt-4 border-l-4 border-gelb bg-white px-5 py-4 text-sm">Die nächsten Turnierdaten folgen. Schau bald wieder vorbei.</p>
        @else
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                @foreach ($kommende as $a)
                    @include('webseite._turnier', ['a' => $a])
                @endforeach
            </div>
        @endif
    </section>
</x-webseite>
