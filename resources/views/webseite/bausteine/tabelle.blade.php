{{-- Einfache Tabelle, Zeilen und Spalten aus Text mit | --}}
@php $zeilen = \App\Support\Bausteine::tabelle((string) $b->wert('inhalt')); $kopf = $b->wert('kopfzeile') && count($zeilen) > 1; @endphp
@if ($zeilen)
    <div>
        @if (trim((string) $b->wert('titel')) !== '')<h2 class="titel mb-4 text-xl sm:text-2xl">{{ $b->wert('titel') }}</h2>@endif
        {{-- Breite Tabellen scrollen am Handy in sich, die Seite bleibt gerade --}}
        <div class="karte-hell overflow-x-auto bg-white">
            <table class="w-full text-sm" data-tabelle>
                @if ($kopf)
                    <thead><tr>@foreach ($zeilen[0] as $zelle)<th class="whitespace-nowrap border-b-2 border-rot px-4 py-3 text-left text-[11px] font-bold uppercase tracking-label">{{ $zelle }}</th>@endforeach</tr></thead>
                @endif
                <tbody>
                    @foreach (array_slice($zeilen, $kopf ? 1 : 0) as $zeile)
                        <tr class="border-b border-nacht/10 last:border-0">@foreach ($zeile as $zelle)<td class="px-4 py-3 align-top">{{ $zelle }}</td>@endforeach</tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
