<x-app :titel="$seite->exists ? $seite->titel : 'Neue Seite'">
    <x-seitenkopf :titel="$seite->exists ? $seite->titel : 'Neue Seite'" ueber="Admin | Webseite" :zurueck="route('admin.webseite').'#reiter'">
        @if ($seite->exists)
            <x-slot:unter>Adresse: {{ preg_replace('#^https?://#', '', route('webseite.seite', $seite->slug)) }} | {{ $seite->sichtbar ? 'sichtbar' : 'versteckt' }}</x-slot:unter>
            <x-slot:aktionen>
                <a href="{{ route('webseite.seite', $seite->slug) }}" target="_blank" rel="noopener" class="knopf-rahmen"><x-icon name="auge" class="h-4 w-4" /> {{ $seite->sichtbar ? 'Ansehen' : 'Vorschau' }}</a>
            </x-slot:aktionen>
        @endif
    </x-seitenkopf>

    @php $gewaehlt = old('dokumente', $seite->exists ? $seite->dokumente->pluck('id')->all() : []); @endphp
    <form method="POST" action="{{ route('admin.webseite.seite.speichern', $seite->exists ? $seite : null) }}" enctype="multipart/form-data" class="grid max-w-5xl gap-6 lg:grid-cols-3">@csrf
        <div class="karte space-y-4 p-4 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="feld-label" for="titel">Titel und Name des Reiters</label><input id="titel" name="titel" class="feld" required maxlength="60" value="{{ old('titel', $seite->titel) }}" placeholder="z.B. Internes Hallenturnier">@error('titel')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
                <div><label class="feld-label" for="slug">Adresse</label>
                    <div class="flex items-center"><span class="shrink-0 pr-1 text-sm text-beton">/</span><input id="slug" name="slug" class="feld" maxlength="60" value="{{ old('slug', $seite->slug) }}" placeholder="wird aus dem Titel gebildet"></div>
                    @error('slug')<p class="mt-1 text-xs text-rot">{{ $message }}</p>@enderror</div>
            </div>
            <div>
                <label class="feld-label" for="seite_inhalt">Inhalt</label>
                <textarea id="seite_inhalt" name="inhalt" rows="14" class="feld font-normal" maxlength="20000" placeholder="## Wann und wo&#10;Samstag, 9. Januar, Turnhalle ...&#10;&#10;- Kategorie 1&#10;- Kategorie 2&#10;&#10;> [Jetzt anmelden](https://...)">{{ old('inhalt', $seite->inhalt) }}</textarea>
                <p class="mt-1 text-xs text-beton">Formatieren: {{ \App\Support\Textformat::HILFE }}</p>
            </div>
        </div>

        <div class="space-y-6">
            <div class="karte space-y-4 p-4">
                <label class="flex items-center gap-2 text-sm font-bold"><input type="checkbox" name="sichtbar" value="1" class="h-5 w-5" @checked(old('sichtbar', $seite->sichtbar))> Auf der Webseite sichtbar</label>
                <div class="w-28"><label class="feld-label" for="sortierung">Position</label><input id="sortierung" type="number" min="0" max="999" name="sortierung" class="feld" value="{{ old('sortierung', $seite->sortierung) }}"></div>
                <p class="text-xs text-beton">Turniere 10, Spielplan 20, Infos 30, Sponsoren 40, Kontakt 50 (änderbar unter Reiter und Seiten).</p>
            </div>
            <div class="karte space-y-3 p-4">
                <p class="feld-label">Bild</p>
                @if ($seite->bild_pfad)
                    <img src="{{ \App\Support\WebseiteBild::url($seite->bild_pfad) }}" alt="" class="w-full object-cover">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="bild_entfernen" value="1" class="h-4 w-4"> Bild entfernen</label>
                @endif
                <input type="file" name="bild" accept="image/jpeg,image/png,image/webp" class="feld" aria-label="Bild hochladen">
                @error('bild')<p class="text-xs text-rot">{{ $message }}</p>@enderror
            </div>
            <div class="karte">
                <div class="karte-kopf"><p class="titel text-sm">Downloads</p></div>
                <ul class="max-h-64 divide-y divide-nacht/5 overflow-y-auto">
                    @forelse ($dateien as $d)
                        <li><label class="flex cursor-pointer items-start gap-3 px-4 py-2.5 text-sm"><input type="checkbox" name="dokumente[]" value="{{ $d->id }}" class="mt-0.5 h-4 w-4" @checked(in_array($d->id, $gewaehlt))>
                            <span><span class="block font-bold">{{ $d->titel }}</span><span class="text-xs text-beton">{{ $d->ressort?->name ?? 'Allgemein' }}@if ($d->ordner) / {{ $d->ordner->name }}@endif</span></span></label></li>
                    @empty
                        <li class="px-4 py-4 text-xs text-beton">Noch keine Dateien in der <a href="{{ route('dateien.index') }}" class="underline">Dateiablage</a>.</li>
                    @endforelse
                </ul>
            </div>
            <button class="knopf-rot w-full">Seite speichern</button>
        </div>
    </form>

    @if ($seite->exists)
        <form method="POST" action="{{ route('admin.webseite.seite.loeschen', $seite) }}" class="mt-8" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Seite «'.$seite->titel.'» löschen? Die Dateien in der Dateiablage bleiben.') }})">@csrf @method('DELETE')
            <button class="label flex items-center gap-1 text-beton hover:text-rot"><x-icon name="loeschen" class="h-4 w-4" /> Seite löschen</button>
        </form>
    @endif
</x-app>
