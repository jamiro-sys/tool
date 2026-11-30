<x-webseite :titel="\App\Support\Webseite::name('spielplan')">
    @include('webseite._kopf', ['ueber' => 'Spielplan und Resultate', 'titel' => \App\Support\Webseite::name('spielplan'), 'unter' => 'Spielplan, Live-Resultate und Ranglisten findest du für jedes Turnier auf turnieragenda.ch.'])
    <section class="mx-auto max-w-6xl space-y-8 px-[6%] md:px-[4%]">
        @if ($kommende->isEmpty() && $vergangene->isEmpty())
            <p class="border-l-4 border-gelb bg-white px-5 py-4 text-sm">Der Spielplan folgt, sobald die Turniere ausgeschrieben sind.</p>
        @endif
        @if ($kommende->isNotEmpty())
            <div>
                <h2 class="titel text-xl">Kommende Turniere</h2>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    @foreach ($kommende as $a)
                        @include('webseite._turnier', ['a' => $a])
                    @endforeach
                </div>
            </div>
        @endif
        @if ($vergangene->isNotEmpty())
            <div>
                <h2 class="titel text-xl">Resultate früherer Turniere</h2>
                <ul class="mt-4 divide-y divide-nacht/10 border border-nacht/10 bg-white">
                    @foreach ($vergangene as $a)
                        @php $link = $a->spielplanLink(); @endphp
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                            <span><span class="block text-sm font-bold">{{ $a->turnier?->name ?? 'Turnier' }}</span><span class="text-sm text-beton">{{ $a->webseiteDatum() }}</span></span>
                            @if ($link)
                                <a href="{{ $link->url }}" target="_blank" rel="noopener" class="knopf-rahmen">Resultate</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
</x-webseite>
