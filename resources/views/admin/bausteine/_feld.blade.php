{{-- Eingabefeld eines Bausteins: name daten[k], Wert aus old() oder dem Baustein --}}
@php
    $id = 'b'.$b->id.'_'.str_replace(['.', '[', ']'], '_', $k);
    $wert = $alt ? old('daten.'.$k) : $b->wert($k);
    $art = $art ?? 'text';
@endphp
<div class="{{ $klasse ?? '' }}">
    <label class="feld-label" for="{{ $id }}">{{ $label }}</label>
    @if ($art === 'textarea')
        <textarea id="{{ $id }}" name="daten[{{ $k }}]" rows="{{ $zeilen ?? 5 }}" class="feld font-normal" @isset($max) maxlength="{{ $max }}" @endisset @isset($platzhalter) placeholder="{{ $platzhalter }}" @endisset>{{ $wert }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $art }}" name="daten[{{ $k }}]" value="{{ $wert }}" class="feld" @isset($max) maxlength="{{ $max }}" @endisset @isset($platzhalter) placeholder="{{ $platzhalter }}" @endisset @if ($art === 'number') step="any" @endif>
    @endif
    @isset($hilfe)<p class="mt-1 text-xs text-beton">{{ $hilfe }}</p>@endisset
    @error('daten.'.$k)@if ($alt)<p class="mt-1 text-xs text-rot">{{ $message }}</p>@endif @enderror
</div>
