{{-- Turnierkarte auf der Webseite: nur freigegebene, oeffentliche Angaben --}}
@php $link = $a->spielplanLink(); @endphp
<article class="karte-hell flex flex-col border-l-4 border-rot bg-white" data-turnier>
    <div class="flex-1 p-5 sm:p-6">
        <p class="label text-rot">{{ $a->turnier?->name ?? 'Turnier' }}</p>
        <h3 class="titel mt-2 text-2xl sm:text-3xl">{{ $a->webseiteDatum() }}</h3>
        @if ($a->halle)
            <p class="mt-3 flex items-start gap-2 text-sm"><svg class="mt-0.5 h-4 w-4 shrink-0 text-rot" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11a7 7 0 0114 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                <span>{{ $a->halle->name }}@if ($a->halle->ort), {{ $a->halle->ort }}@endif</span></p>
        @endif
        @if ($a->webseite_text)
            <div class="webtext mt-4">{{ \App\Support\Textformat::html($a->webseite_text) }}</div>
        @endif
    </div>
    @if ($link)
        <a href="{{ $link->url }}" target="_blank" rel="noopener" class="flex items-center justify-between gap-3 bg-nacht px-5 py-3.5 text-xs font-bold uppercase tracking-label text-white hover:bg-nacht-hell sm:px-6">
            {{ $knopf ?? 'Spielplan und Resultate' }} <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M7 17L17 7M9 7h8v8"/></svg>
        </a>
    @endif
</article>
