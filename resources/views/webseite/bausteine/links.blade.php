{{-- Linkliste: Text, kurze Beschreibung, Pfeil; externe Links in neuem Fenster --}}
@php $links = collect((array) $b->wert('eintraege', []))->filter(fn ($l) => ($l['link'] ?? '') !== ''); $titel = trim((string) $b->wert('titel')); @endphp
@if ($links->isNotEmpty())
    <div data-links>
        @if ($titel)<h2 class="titel mb-4 text-xl">{{ $titel }}</h2>@endif
        <ul class="karte-hell divide-y divide-nacht/10 border border-nacht/10 bg-white text-nacht">
            @foreach ($links as $l)
                @php $extern = (bool) preg_match('#^https?://#i', $l['link']); @endphp
                <li><a href="{{ $l['link'] }}" class="flex items-center justify-between gap-4 px-5 py-4 hover:bg-kreide sm:px-6" @if ($extern) target="_blank" rel="noopener" @endif>
                    <span class="min-w-0"><span class="block text-sm font-bold">{{ $l['text'] ?: $l['link'] }}</span>
                        @if (! empty($l['info']))<span class="block text-sm text-beton">{{ $l['info'] }}</span>@endif</span>
                    <svg class="h-4 w-4 shrink-0 text-rot" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">@if ($extern)<path d="M7 17L17 7M9 7h8v8"/>@else<path d="M5 12h14M13 6l6 6-6 6"/>@endif</svg>
                </a></li>
            @endforeach
        </ul>
    </div>
@endif
