{{-- Dateien aus der Dateiablage: alle freigegebenen oder eine Auswahl --}}
@php $dateien = \App\Support\Bausteine::downloads($b); $namen = (array) $b->wert('namen', []); @endphp
@if ($dateien->isNotEmpty())
    <div class="karte-hell bg-white">
        @if (trim((string) $b->wert('titel')) !== '')<h2 class="titel border-b border-nacht/10 px-5 py-4 text-xl sm:px-6">{{ $b->wert('titel') }}</h2>@endif
        <ul class="divide-y divide-nacht/10">
            @foreach ($dateien as $d)
                @php $anzeige = trim((string) ($namen[(string) $d->id] ?? '')); @endphp
                <li><a href="{{ route('webseite.download', $d).($anzeige !== '' ? '?name='.rawurlencode($anzeige) : '') }}" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-kreide sm:px-6" data-download>
                    <span class="flex min-w-0 items-center gap-3"><svg class="h-5 w-5 shrink-0 text-rot" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M14 3H6v18h12V7z"/><path d="M14 3v4h4"/></svg>
                        <span class="text-sm font-bold [overflow-wrap:anywhere]">{{ trim((string) ($namen[(string) $d->id] ?? '')) ?: $d->titel }}</span></span>
                    <span class="label shrink-0">{{ $d->endung() }}</span>
                </a></li>
            @endforeach
        </ul>
    </div>
@endif
