<x-app :titel="'Übernahme '.$ressort->name">
    @php
        $alle = $gruppen->flatMap(fn ($g) => $g['zeilen']);
        $waehlbar = $alle->filter(fn ($z) => $z['ziel'] && ! $z['schon']);
        $vorgewaehlt = $waehlbar->where('vorgewaehlt', true)->count();
        $slug = \App\Support\Saison::slug($saison);
    @endphp
    <x-seitenkopf :titel="$ressort->name" :ueber="'Übernahme in die Saison '.$saison" :zurueck="route('uebernahme.index', $slug)">
        <x-slot:unter>Welche Aufgaben aus der Saison {{ $vorher ?? 'davor' }} kommen wieder? Angehakt heisst: wird in der Saison {{ $saison }} neu erstellt, mit neuem Datum und leerer Checkliste. Hinweise vom letzten Mal stehen direkt bei der Aufgabe.</x-slot:unter>
    </x-seitenkopf>

    @if ($abschluss)
        <p class="mb-5 border-l-4 border-rot bg-white px-4 py-2.5 text-sm">Abgeschlossen am {{ $abschluss->abgeschlossen_am->format('d.m.Y') }}{{ $abschluss->user ? ' von '.$abschluss->user->name : '' }}. Du kannst weitere Aufgaben übernehmen, schon übernommene kommen nicht doppelt.</p>
    @endif

    @if ($hinweise->isNotEmpty())
        <section class="karte mb-5 border-l-4 border-l-gelb">
            <div class="karte-kopf"><h2 class="titel flex items-center gap-2 text-sm"><x-icon name="idee" class="h-4 w-4 text-rot" /> Hinweise fürs Ressort</h2></div>
            <ul class="divide-y divide-nacht/5">
                @foreach ($hinweise as $e)
                    <li class="px-4 py-2.5 text-sm"><span class="marke-rahmen">{{ \App\Models\Erkenntnis::VORSCHLAEGE[$e->vorschlag] }}</span> {{ $e->text }} <span class="text-xs text-beton">({{ $e->user?->name }}, {{ $e->ausgabe?->titel }})</span></li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($alle->isEmpty())
        <section class="karte">
            <x-leer icon="aufgaben" titel="Nichts zu übernehmen" :text="'Das Ressort hatte in der Saison '.($vorher ?? 'davor').' keine Aufgaben.'" />
        </section>
    @endif

    <form method="POST" action="{{ route('uebernahme.ressort', [$slug, $ressort]) }}" x-data="{ anzahl: {{ $vorgewaehlt }} }">
        @csrf
        <div class="space-y-5">
            @foreach ($gruppen as $g)
                <section class="karte" data-gruppe="{{ $g['schluessel'] }}">
                    <div class="karte-kopf">
                        <div><h2 class="titel text-sm">{{ $g['titel'] }}</h2><p class="text-xs text-beton">{{ $g['unter'] }}</p></div>
                        @if ($g['ziel'])
                            <span class="label text-right">kommt ins Turnier<br><span class="text-nacht">{{ $g['ziel']->titel }}</span></span>
                        @endif
                    </div>
                    @if (! $g['ziel'])
                        <p class="border-b border-nacht/10 bg-kreide/60 px-4 py-2.5 text-xs">
                            In der Saison {{ $saison }} gibt es dieses Turnier noch nicht. Die Aufgaben lassen sich übernehmen, sobald es angelegt ist.
                            @can('ausgaben-verwalten')<a href="{{ route('ausgaben.create', ['turnier_id' => $g['zeilen']->first()['aufgabe']->ausgabe->turnier_id, 'saison' => $saison]) }}" class="label ml-1 text-rot">Turnier anlegen</a>@endcan
                        </p>
                    @endif
                    <ul class="divide-y divide-nacht/5">
                        @foreach ($g['zeilen'] as $z)
                            @php $a = $z['aufgabe']; $p = 'wahl['.$a->id.']'; $frei = $z['ziel'] && ! $z['schon']; @endphp
                            <li class="px-4 py-3 {{ $frei ? '' : 'bg-kreide/40' }}" data-aufgabe="{{ $a->id }}" @if ($frei) x-data="{ an: {{ $z['vorgewaehlt'] ? 'true' : 'false' }} }" :class="an ? '' : 'opacity-60'" @endif>
                                <div class="flex flex-wrap items-start gap-3 sm:flex-nowrap">
                                    @if ($frei)
                                        <input type="hidden" name="{{ $p }}[nehmen]" value="0">
                                        <input type="checkbox" name="{{ $p }}[nehmen]" value="1" class="mt-1 h-5 w-5 shrink-0" x-model="an" x-on:change="anzahl += an ? 1 : -1" @checked($z['vorgewaehlt']) aria-label="Übernehmen: {{ $a->titel }}">
                                    @else
                                        <span class="mt-1 flex h-5 w-5 shrink-0 items-center justify-center {{ $z['schon'] ? 'bg-rot text-white' : 'border border-nacht/20' }}">@if ($z['schon'])<x-icon name="check" class="h-3.5 w-3.5" />@endif</span>
                                    @endif
                                    <div class="min-w-0 flex-1 basis-[calc(100%-2rem)] sm:basis-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('aufgaben.show', $a) }}" class="text-sm font-bold hover:text-rot" target="_blank">{{ $a->titel }}</a>
                                            @if ($a->prioritaet === 'hoch')<span class="marke-rahmen border-rot text-rot">Wichtig</span>@endif
                                            @if ($z['schon'])<a href="{{ route('aufgaben.show', $z['schon']) }}" class="marke-erledigt">übernommen</a>@endif
                                        </div>
                                        <p class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-beton">
                                            <span><span class="font-bold text-nacht">Wann:</span> {{ $z['tage'] !== null ? \App\Support\Wann::text($z['tage'], $z['bezug']) : 'ohne Termin' }}@if ($z['datum']), neu am {{ $z['datum']->format('d.m.Y') }}@endif</span>
                                            <span><span class="font-bold text-nacht">Letztes Mal:</span> {{ $a->verantwortlich?->name ?? 'niemand' }}</span>
                                            <x-status :status="$a->status" />
                                            @if ($a->aufwand_effektiv || $a->aufwand_geplant)<span>{{ \App\Support\Aufwand::text($a->aufwand_effektiv ?: $a->aufwand_geplant) }}</span>@endif
                                        </p>
                                        @foreach ($z['erkenntnisse'] as $e)
                                            <p class="mt-2 border-l-4 {{ $e->vorschlag === 'streichen' ? 'border-gelb' : 'border-rot' }} bg-kreide/60 px-3 py-1.5 text-xs" data-hinweis>
                                                <span class="font-bold">Fürs nächste Mal, {{ \App\Models\Erkenntnis::VORSCHLAEGE[$e->vorschlag] }}:</span> {{ $e->text }} <span class="text-beton">({{ $e->user?->name }})</span>
                                            </p>
                                        @endforeach
                                    </div>
                                    @if ($frei)
                                        <div class="w-full shrink-0 pl-8 sm:w-52 sm:pl-0" x-show="an">
                                            <label class="feld-label" for="wer-{{ $a->id }}">Wer macht es?</label>
                                            <select id="wer-{{ $a->id }}" name="{{ $p }}[verantwortlich_id]" class="feld min-h-[38px] py-1 text-sm">
                                                <option value="">Noch offen</option>
                                                @foreach ($personen as $person)<option value="{{ $person->id }}" @selected($z['person'] === $person->id)>{{ $person->name }}</option>@endforeach
                                            </select>
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        <div class="sticky bottom-20 z-20 mt-6 flex flex-wrap items-center justify-end gap-2 lg:bottom-4">
            <a href="{{ route('uebernahme.index', $slug) }}" class="knopf-rahmen bg-white">Abbrechen</a>
            <button class="knopf-rot" data-uebernehmen><x-icon name="check" class="h-4 w-4" /> <span x-text="anzahl === 0 ? 'Nichts übernehmen, abschliessen' : (anzahl === 1 ? '1 Aufgabe übernehmen' : anzahl + ' Aufgaben übernehmen')">{{ $vorgewaehlt === 1 ? '1 Aufgabe übernehmen' : $vorgewaehlt.' Aufgaben übernehmen' }}</span></button>
        </div>
    </form>
</x-app>
