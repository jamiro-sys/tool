{{-- Eingabefeld eines Bausteins: name daten[k], Wert aus old() oder dem Baustein --}}
@php
    $id = 'b'.$b->id.'_'.str_replace(['.', '[', ']'], '_', $k);
    $wert = $alt ? old('daten.'.$k) : $b->wert($k);
    $art = $art ?? 'text';
    // Texte mit Formatierung bekommen eine kleine Werkzeugleiste (Link, Knopf, Zwischentitel, Aufzaehlung)
    $mitFormat = $art === 'textarea' && isset($hilfe) && str_contains($hilfe, \App\Support\Textformat::HILFE);
@endphp
<div class="{{ $klasse ?? '' }}">
    <label class="feld-label" for="{{ $id }}">{{ $label }}</label>
    @if ($mitFormat)
        @include('admin.bausteine._werkzeuge', ['ziel' => $id])
    @endif
    @if ($art === 'textarea')
        <textarea id="{{ $id }}" name="daten[{{ $k }}]" rows="{{ $zeilen ?? 5 }}" class="feld font-normal" @isset($max) maxlength="{{ $max }}" @endisset @isset($platzhalter) placeholder="{{ $platzhalter }}" @endisset>{{ $wert }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $art }}" name="daten[{{ $k }}]" value="{{ $wert }}" class="feld" @isset($max) maxlength="{{ $max }}" @endisset @isset($platzhalter) placeholder="{{ $platzhalter }}" @endisset @if ($art === 'number') step="any" @endif @if (! empty($liste)) list="webseite-links" @endif>
    @endif
    @isset($hilfe)<p class="mt-1 text-xs text-beton">{{ $hilfe }}</p>@endisset
    @error('daten.'.$k)@if ($alt)<p class="mt-1 text-xs text-rot">{{ $message }}</p>@endif @enderror
</div>
