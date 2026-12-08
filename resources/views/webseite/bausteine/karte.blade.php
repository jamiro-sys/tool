{{-- Karte: Hallen der kommenden Turniere oder eine Adresse, mit Karte von OpenStreetMap, wenn Koordinaten da sind --}}
@php
    if ($b->wert('quelle') === 'turniere') {
        $orte = \App\Support\Bausteine::kommende()->filter(fn ($t) => filled($t->halle) || filled($t->adresse))->unique(fn ($t) => mb_strtolower(trim($t->halle.'|'.$t->ort.'|'.$t->adresse)))->map(fn ($t) => ['label' => \App\Support\Bausteine::text($b, 'halle'), 'name' => (string) $t->halle, 'adresse' => trim($t->adresse.(($t->ort && ! str_contains((string) $t->adresse, $t->ort)) ? "\n".$t->ort : '')), 'lat' => null, 'lon' => null])->values();
    } else {
        $orte = collect([['label' => trim((string) $b->wert('titel')) ?: 'Adresse', 'name' => trim((string) $b->wert('name')), 'adresse' => trim((string) $b->wert('adresse')),
            'lat' => is_numeric($b->wert('lat')) ? (float) $b->wert('lat') : null, 'lon' => is_numeric($b->wert('lon')) ? (float) $b->wert('lon') : null]])
            ->filter(fn ($o) => $o['name'] !== '' || $o['adresse'] !== '' || $o['lat'] !== null);
    }
@endphp
@php
    // Ohne Koordinaten den Ort ueber die Adresse suchen, damit auch so eine Karte erscheint
    $orte = $orte->map(function ($o) {
        if ($o['lat'] === null && $o['adresse'] !== '' && ($k = \App\Support\Bausteine::koordinaten($o['adresse'].' '.$o['name']) ?? \App\Support\Bausteine::koordinaten($o['adresse']))) {
            $o['lat'] = $k['lat'];
            $o['lon'] = $k['lon'];
        }

        return $o;
    });
@endphp
@if ($orte->isNotEmpty())
    <div class="space-y-4" data-karte>
        @foreach ($orte as $o)
            <div class="karte-hell border-l-4 border-rot bg-white">
                @if ($o['lat'] !== null && $o['lon'] !== null)
                    @php $bbox = implode(',', [$o['lon'] - 0.006, $o['lat'] - 0.0035, $o['lon'] + 0.006, $o['lat'] + 0.0035]); @endphp
                    <iframe src="https://www.openstreetmap.org/export/embed.html?bbox={{ $bbox }}&amp;layer=mapnik&amp;marker={{ $o['lat'] }},{{ $o['lon'] }}" title="Karte {{ $o['name'] }}" class="h-64 w-full border-0 sm:h-80" loading="lazy" referrerpolicy="no-referrer"></iframe>
                @endif
                <div class="p-5 sm:p-6">
                    <p class="label text-rot">{{ $o['label'] }}</p>
                    @if ($o['name'])<h2 class="titel mt-2 text-2xl">{{ $o['name'] }}</h2>@endif
                    @if ($o['adresse'])<p class="mt-3 whitespace-pre-line text-sm">{{ $o['adresse'] }}</p>@endif
                    @php $karte = $o['lat'] !== null && $o['lon'] !== null
                        ? 'https://www.openstreetmap.org/?mlat='.$o['lat'].'&mlon='.$o['lon'].'#map=17/'.$o['lat'].'/'.$o['lon']
                        : 'https://www.google.com/maps/search/?api=1&query='.urlencode(trim($o['name'].' '.str_replace("\n", ' ', $o['adresse']))); @endphp
                    @if ($o['adresse'] || $o['lat'] !== null)<a href="{{ $karte }}" target="_blank" rel="noopener" class="knopf-rahmen mt-4">{{ \App\Support\Bausteine::text($b, 'knopf') }}</a>@endif
                </div>
            </div>
        @endforeach
    </div>
@endif
