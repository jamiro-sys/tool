{{-- Einzelbild hochladen oder entfernen (Bild, Zwei Spalten, Banner) --}}
<div class="space-y-2 {{ $klasse ?? '' }}">
    <label class="feld-label" for="b{{ $b->id }}_bild">{{ $label ?? 'Bild' }}</label>
    @if ($b->wert('bild'))
        <div class="flex flex-wrap items-center gap-3">
            <img src="{{ \App\Support\WebseiteBild::url($b->wert('bild')) }}" alt="" class="h-20 w-32 object-cover">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="bild_entfernen" value="1" class="h-4 w-4"> Bild entfernen</label>
        </div>
    @endif
    <input id="b{{ $b->id }}_bild" type="file" name="bild" accept="image/jpeg,image/png,image/webp" class="feld" data-verkleinern data-max-anzahl="1" data-max-mb="{{ \App\Support\Bausteine::uploadGrenzen()['mb'] }}">
    <p class="text-xs text-beton">JPG, PNG oder WebP. Eigene Fotos, keine Stockbilder. Grosse Handyfotos werden automatisch verkleinert, Standortdaten entfernt.</p>
    @if ($alt) @error('bild')<p class="text-xs text-rot">{{ $message }}</p>@enderror @endif
</div>
