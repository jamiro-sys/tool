<x-webseite>
    @php $naechstes = $kommende->first(); @endphp
    <section class="mx-auto max-w-6xl px-[6%] pb-8 pt-10 md:px-[4%] md:pt-16">
        <p class="label text-rot">FC Münsterlingen</p>
        <h1 class="titel mt-2 text-5xl sm:text-6xl md:text-7xl">Raiffeisen-<br>Hallencup</h1>
        @if ($begruessung)
            <p class="mt-5 max-w-2xl whitespace-pre-line text-base leading-relaxed">{{ $begruessung }}</p>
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
        <h2 class="titel text-xl">Turniere</h2>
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
