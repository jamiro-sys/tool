<x-app :titel="$saison ? 'Übernahme Saison '.$saison : 'Neue Saison'">
    <x-seitenkopf :titel="$saison ? 'Saison '.$saison : 'Neue Saison'" ueber="Übernahme aus der letzten Saison" :zurueck="route('ausgaben.index')">
        <x-slot:unter>
            @if ($saison && $vorher)
                Jedes Ressort wählt, welche Aufgaben aus der Saison {{ $vorher }} wieder kommen. Die Ressortleitung öffnet dafür die Liste ihres Ressorts.
            @elseif ($saison)
                Für die Saison {{ $saison }} gibt es keine frühere Saison im Tool. Erfasse die Aufgaben direkt beim Turnier.
            @else
                Wenn eine neue Saison eröffnet ist, wählt hier jedes Ressort, welche Aufgaben aus der letzten Saison wieder kommen.
            @endif
        </x-slot:unter>
        @can('ausgaben-verwalten')
            <x-slot:aktionen>
                <a href="{{ route('saison.create') }}" class="knopf-rahmen"><x-icon name="kalender" class="h-4 w-4" /> Neue Saison planen</a>
            </x-slot:aktionen>
        @endcan
    </x-seitenkopf>

    @if (! $saison)
        <section class="karte">
            <x-leer icon="kalender" titel="Noch keine Saison" text="Zuerst unter Turniere eine Saison planen. Danach erscheint hier die Übernahme." />
        </section>
    @else
        @if ($turniere->isNotEmpty())
            <div class="mb-6 flex flex-wrap gap-2" data-turniere>
                @foreach ($turniere as $t)
                    <a href="{{ route('ausgaben.show', $t) }}" class="karte flex items-center gap-3 px-3 py-2 hover:border-nacht">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center bg-nacht text-[10px] font-extrabold text-white">{{ $t->turnier?->kurz }}</span>
                        <span><span class="block text-sm font-bold">{{ $t->titel }}</span><span class="block text-xs text-beton">{{ $t->datumText() }}</span></span>
                    </a>
                @endforeach
            </div>
        @endif

        @if (! $vorher)
            <section class="karte">
                <x-leer icon="aufgaben" titel="Nichts zu übernehmen" text="Es gibt im Tool keine frühere Saison. Die Aufgaben dieser Saison erfasst ihr direkt beim Turnier." />
            </section>
        @else
            @php
                $fertig = $zeilen->filter(fn ($z) => $z['abschluss'] || $z['vorher'] === 0)->count();
            @endphp
            <section class="karte">
                <div class="karte-kopf"><h2 class="titel text-sm">Ressorts</h2><span class="label">{{ $fertig }} von {{ $zeilen->count() }} abgeschlossen</span></div>
                <div class="px-4 pt-3"><x-fortschritt :prozent="$zeilen->count() ? round($fertig / $zeilen->count() * 100) : 0" /></div>
                <ul class="divide-y divide-nacht/5 p-2">
                    @forelse ($zeilen as $z)
                        @php $r = $z['ressort']; $darf = auth()->user()->can('ressort-verwalten', $r); @endphp
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-2 py-3" data-ressort="{{ $r->kuerzel }}">
                            <div class="min-w-[200px] flex-1">
                                <p class="text-sm font-bold">{{ $r->name }}</p>
                                <p class="text-xs text-beton">Leitung: {{ $z['leitung']->pluck('name')->implode(', ') ?: 'keine' }} | {{ $z['vorher'] }} {{ $z['vorher'] === 1 ? 'Aufgabe' : 'Aufgaben' }} in {{ $vorher }}</p>
                            </div>
                            <div class="text-xs">
                                @if ($z['abschluss'])
                                    <span class="marke-erledigt"><x-icon name="check" class="h-3 w-3" /> Abgeschlossen</span>
                                    <span class="mt-1 block text-beton">am {{ $z['abschluss']->abgeschlossen_am->format('d.m.Y') }}{{ $z['abschluss']->user ? ' von '.$z['abschluss']->user->name : '' }}</span>
                                @elseif ($z['vorher'] === 0)
                                    <span class="marke-rahmen">Nichts zu übernehmen</span>
                                @else
                                    <span class="marke-gelb">Noch offen</span>
                                @endif
                            </div>
                            <div class="w-24 text-right"><span class="zahl text-xl">{{ $z['uebernommen'] }}</span><span class="block text-[10px] font-bold uppercase tracking-label text-beton">übernommen</span></div>
                            <div class="w-full sm:w-auto">
                                @if ($darf && $z['vorher'] > 0)
                                    <a href="{{ route('uebernahme.ressort', [\App\Support\Saison::slug($saison), $r]) }}" class="{{ $z['abschluss'] ? 'knopf-rahmen' : 'knopf-rot' }} w-full sm:w-auto">{{ $z['abschluss'] ? 'Ergänzen' : 'Aufgaben wählen' }} <x-icon name="pfeil" class="h-4 w-4" /></a>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li><x-leer icon="ressorts" titel="Noch keine Ressorts" /></li>
                    @endforelse
                </ul>
            </section>
            <p class="mt-4 text-xs text-beton">Ressortleitungen wählen für ihr Ressort, Admins für alle. Abgeschlossene Listen lassen sich später ergänzen, schon übernommene Aufgaben kommen nicht doppelt.</p>
        @endif
    @endif
</x-app>
