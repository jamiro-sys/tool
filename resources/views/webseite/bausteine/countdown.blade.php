{{-- Countdown bis zum naechsten Turnier oder einem festen Datum. Ohne Ziel in der Zukunft erscheint nichts. --}}
@php
    $ziel = \App\Support\Bausteine::countdownZiel($b);
    $naechstes = $b->wert('ziel') === 'naechstes' ? \App\Support\Bausteine::kommende()->first() : null;
    $art = $b->wert('unterzeile_art', 'auto') ?: 'auto';
    $unterzeile = match ($art) {
        'eigen' => trim((string) $b->wert('unterzeile')),
        'keine' => '',
        default => $naechstes ? ($naechstes->turnier?->name ?? 'Turnier').': '.$naechstes->webseiteDatum() : '',
    };
    $laeuft = $ziel ? null : \App\Support\Bausteine::laufendesTurnier($b);
    $vorbei = $laeuft ? \App\Support\Bausteine::text($b, 'laeuft') : \App\Support\Bausteine::text($b, 'vorbei');
@endphp
@if ($ziel)
    @php
        $rest = max(0, $ziel->getTimestamp() - now()->getTimestamp());
        $werte = ['tage' => intdiv($rest, 86400), 'stunden' => intdiv($rest % 86400, 3600), 'minuten' => intdiv($rest % 3600, 60), 'sekunden' => $rest % 60];
        $kachel = in_array($b->hintergrund, ['nacht', 'rot'], true) ? 'border border-white/30' : 'bg-nacht text-white';
    @endphp
    <div x-data="countdown({{ \Illuminate\Support\Js::from($ziel->toIso8601String()) }})" data-countdown>
        @if (trim((string) $b->wert('titel')) !== '')<h2 class="titel text-xl sm:text-2xl">{{ $b->wert('titel') }}</h2>@endif
        @if ($unterzeile !== '')<p class="mt-1 text-sm">{{ $unterzeile }}</p>@endif
        <div class="mt-4 grid max-w-xl grid-cols-4 gap-2">
            @foreach (['tage', 'stunden', 'minuten', 'sekunden'] as $k)
                <div class="{{ $kachel }} px-1 py-3 text-center sm:py-4">
                    <span class="zahl block text-3xl sm:text-5xl" x-text="{{ $k }}">{{ $werte[$k] }}</span>
                    <span class="mt-1 block text-[10px] font-bold uppercase tracking-label opacity-75">{{ \App\Support\Bausteine::text($b, $k) }}</span>
                </div>
            @endforeach
        </div>
    </div>
@elseif ($vorbei !== '')
    <div data-countdown-vorbei>
        @if (trim((string) $b->wert('titel')) !== '')<h2 class="titel text-xl sm:text-2xl">{{ $b->wert('titel') }}</h2>@endif
        @if ($laeuft)<p class="mt-1 text-sm">{{ $laeuft->turnier?->name ?? 'Turnier' }}: {{ $laeuft->webseiteDatum() }}</p>@endif
        <p class="mt-3 text-base font-bold">{{ $vorbei }}</p>
    </div>
@endif
