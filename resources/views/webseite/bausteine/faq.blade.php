{{-- Fragen und Antworten als Aufklapper (funktioniert auch ohne JavaScript) --}}
@php $eintraege = collect((array) $b->wert('eintraege', []))->filter(fn ($e) => trim((string) ($e['frage'] ?? '')) !== ''); @endphp
@if ($eintraege->isNotEmpty())
    <div class="max-w-3xl" data-faq>
        @if (trim((string) $b->wert('titel')) !== '')<h2 class="titel mb-4 text-xl sm:text-2xl">{{ $b->wert('titel') }}</h2>@endif
        <div class="karte-hell divide-y divide-nacht/10 border-l-4 border-rot bg-white">
            @foreach ($eintraege as $e)
                <details class="group">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-sm font-bold hover:bg-kreide sm:text-base [&::-webkit-details-marker]:hidden">
                        <span>{{ $e['frage'] }}</span>
                        <svg class="h-5 w-5 shrink-0 text-rot transition-transform group-open:rotate-45" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    </summary>
                    @if (trim((string) ($e['antwort'] ?? '')) !== '')<div class="webtext px-5 pb-5">{{ \App\Support\Textformat::html($e['antwort']) }}</div>@endif
                </details>
            @endforeach
        </div>
    </div>
@endif
