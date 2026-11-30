<x-webseite :titel="$seite->titel">
    @if (! $seite->sichtbar)
        <div class="border-b-2 border-gelb bg-white px-[6%] py-2 text-center text-xs font-bold uppercase tracking-label">Vorschau: Diese Seite ist versteckt und nur für Admins sichtbar.</div>
    @endif
    @include('webseite._kopf', ['ueber' => 'FC Münsterlingen', 'titel' => $seite->titel])
    <section class="mx-auto max-w-6xl space-y-6 px-[6%] md:px-[4%]">
        @if ($seite->bild_pfad)
            <img src="{{ \App\Support\WebseiteBild::url($seite->bild_pfad) }}" alt="" class="max-h-[28rem] w-full object-cover" data-seitenbild>
        @endif
        @if (trim((string) $seite->inhalt) === '' && $seite->dokumente->isEmpty())
            <p class="border-l-4 border-gelb bg-white px-5 py-4 text-sm">Die Infos folgen.</p>
        @endif
        @if (trim((string) $seite->inhalt) !== '')
            <div class="max-w-3xl border-l-4 border-rot bg-white p-5 sm:p-8"><div class="webtext">{{ \App\Support\Textformat::html($seite->inhalt) }}</div></div>
        @endif
        @if ($seite->dokumente->isNotEmpty())
            <div class="max-w-3xl bg-white">
                <h2 class="titel border-b border-nacht/10 px-5 py-4 text-xl sm:px-6">Downloads</h2>
                <ul class="divide-y divide-nacht/10">
                    @foreach ($seite->dokumente as $d)
                        <li><a href="{{ route('webseite.download', $d) }}" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-kreide sm:px-6" data-download>
                            <span class="flex items-center gap-3"><svg class="h-5 w-5 shrink-0 text-rot" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M14 3H6v18h12V7z"/><path d="M14 3v4h4"/></svg>
                                <span class="text-sm font-bold">{{ $d->titel }}</span></span>
                            <span class="label shrink-0">{{ strtoupper(pathinfo((string) $d->pfad, PATHINFO_EXTENSION)) }}</span>
                        </a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
</x-webseite>
