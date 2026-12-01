<x-app titel="Neues Turnier">
    <x-seitenkopf titel="Einzelnes Turnier anlegen" ueber="Turniere" :zurueck="route('ausgaben.index')">
        <x-slot:unter>Turnierart und Datum wählen. Die Aufgaben übernimmt danach jedes Ressort aus der letzten Saison. Für eine ganze Saison besser «Neue Saison planen».</x-slot:unter>
    </x-seitenkopf>

    @if ($turniere->isEmpty())
        <section class="karte">
            <x-leer icon="pokal" titel="Zuerst eine Turnierart anlegen" text="Ein Turnier gehört immer zu einer Turnierart, z. B. Hallencup Dezember. Lege Turnierarten und Hallen unter Admin > Einstellungen an.">
                @can('admin')<a href="{{ route('admin.einstellungen') }}" class="knopf-rot mt-4"><x-icon name="einstellungen" class="h-4 w-4" /> Zu den Einstellungen</a>@endcan
            </x-leer>
        </section>
    @else
        <form method="POST" action="{{ route('ausgaben.store') }}" class="karte max-w-3xl space-y-5 p-4">
            @csrf
            <div>
                <span class="feld-label">Turnierart</span>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($turniere as $t)
                        <label class="flex cursor-pointer items-center gap-3 border border-nacht/20 p-3 has-[:checked]:border-rot has-[:checked]:bg-rot/5">
                            <input type="radio" name="turnier_id" value="{{ $t->id }}" required @checked(old('turnier_id', $eingabe['turnier_id'] ?? null) == $t->id)>
                            <span><span class="block text-sm font-bold">{{ $t->name }}</span><span class="text-xs text-beton">{{ $t->halle?->name ?? 'Halle offen' }} @if ($t->ausgaben->first()) | zuletzt {{ $t->ausgaben->first()->datum_von->format('d.m.Y') }} @endif</span></span>
                        </label>
                    @endforeach
                </div>
                @error('turnier_id')<p class="mt-1 text-xs font-bold text-rot">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="feld-label" for="datum_von">Erster Turniertag</label>
                    <input type="date" id="datum_von" name="datum_von" required class="feld" value="{{ old('datum_von', $eingabe['datum_von'] ?? '') }}">
                    @error('datum_von')<p class="mt-1 text-xs font-bold text-rot">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="feld-label" for="datum_bis">Letzter Turniertag</label>
                    <input type="date" id="datum_bis" name="datum_bis" class="feld" value="{{ old('datum_bis', $eingabe['datum_bis'] ?? '') }}">
                    @error('datum_bis')<p class="mt-1 text-xs font-bold text-rot">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="feld-label" for="saison">Saison</label>
                    <input id="saison" name="saison" class="feld" value="{{ old('saison', $eingabe['saison'] ?? '') }}" placeholder="aus dem Datum, z. B. 2027/28">
                </div>
                <div>
                    <label class="feld-label" for="halle_id">Halle</label>
                    <select id="halle_id" name="halle_id" class="feld">
                        <option value="">Halle der Turnierart</option>
                        @foreach ($hallen as $h)<option value="{{ $h->id }}" @selected(old('halle_id', $eingabe['halle_id'] ?? null) == $h->id)>{{ $h->name }}</option>@endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="feld-label" for="titel">Titel</label>
                    <input id="titel" name="titel" class="feld" maxlength="200" value="{{ old('titel', $eingabe['titel'] ?? '') }}" placeholder="leer lassen für «Turnierart Saison», z. B. Hallencup Dezember 2027/28">
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <a href="{{ route('ausgaben.index') }}" class="knopf-leise">Abbrechen</a>
                <button class="knopf-rot"><x-icon name="check" class="h-4 w-4" /> Turnier erstellen</button>
            </div>
        </form>
    @endif
</x-app>
