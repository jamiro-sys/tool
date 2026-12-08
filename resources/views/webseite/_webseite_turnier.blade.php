{{-- Formular fuer ein Turnier der Webseite (neu oder bearbeiten), im Gestalter --}}
@php
    $id = $t?->id ?? 'neu';
    $w = fn (string $k) => (string) ($werte[$k] ?? '');
    $datum = fn (string $k) => substr($w($k), 0, 10);
    $sichtbar = array_key_exists('sichtbar', $werte) ? (bool) $werte['sichtbar'] : true;
@endphp
<form method="POST" action="{{ route('admin.webseite.turnier', $t) }}" class="space-y-3" data-turnier-formular="{{ $id }}">@csrf
    <input type="hidden" name="_panel" value="turniere"><input type="hidden" name="_turnier" value="{{ $id }}"><input type="hidden" name="zurueck" value="{{ $hier }}">
    @unless ($t)<input type="hidden" name="ausgabe_id" value="{{ $w('ausgabe_id') }}">@endunless
    <div><label class="feld-label" for="wt_name_{{ $id }}">Name</label><input id="wt_name_{{ $id }}" name="name" class="feld" required maxlength="120" value="{{ $w('name') }}" placeholder="z.B. Raiffeisen-Hallencup Altnau"></div>
    <div class="grid grid-cols-2 gap-3">
        <div><label class="feld-label" for="wt_von_{{ $id }}">Erster Tag</label><input id="wt_von_{{ $id }}" name="datum_von" type="date" class="feld" required value="{{ $datum('datum_von') }}"></div>
        <div><label class="feld-label" for="wt_bis_{{ $id }}">Letzter Tag</label><input id="wt_bis_{{ $id }}" name="datum_bis" type="date" class="feld" value="{{ $datum('datum_bis') }}"></div>
    </div>
    <div><label class="feld-label" for="wt_halle_{{ $id }}">Halle</label><input id="wt_halle_{{ $id }}" name="halle" class="feld" maxlength="120" value="{{ $w('halle') }}" placeholder="z.B. Schwärzi Halle"></div>
    <div><label class="feld-label" for="wt_ort_{{ $id }}">Ort</label><input id="wt_ort_{{ $id }}" name="ort" class="feld" maxlength="120" value="{{ $w('ort') }}" placeholder="z.B. Altnau"></div>
    <div><label class="feld-label" for="wt_adresse_{{ $id }}">Adresse (für die Karte)</label><input id="wt_adresse_{{ $id }}" name="adresse" class="feld" maxlength="300" value="{{ $w('adresse') }}" placeholder="Strasse, PLZ Ort"></div>
    <div><p class="feld-label">Text, z.B. Kategorien und Zeiten</p>
        @include('admin.bausteine._editor', ['id' => 'wt_text_'.$id, 'name' => 'text', 'html' => \App\Support\Textformat::fuerEditor($werte['text'] ?? null), 'hoehe' => 4])</div>
    <div><label class="feld-label" for="wt_link_{{ $id }}">Link zu Spielplan und Resultaten</label><input id="wt_link_{{ $id }}" name="link" class="feld" maxlength="300" value="{{ $w('link') }}" placeholder="https://www.turnieragenda.ch/..."></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="sichtbar" value="1" class="h-5 w-5" @checked($sichtbar)> Auf der Webseite zeigen</label>
    <button class="knopf-rot w-full">{{ $t ? 'Speichern' : 'Turnier hinzufügen' }}</button>
</form>
