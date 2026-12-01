{{-- Eingabefeld eines Bausteins: name daten[k], Wert aus old() oder dem Baustein --}}
@php
    $id = 'b'.$b->id.'_'.str_replace(['.', '[', ']'], '_', $k);
    $wert = $alt ? old('daten.'.$k) : $b->wert($k);
    $art = $art ?? 'text';
    // Texte mit Formatierung bekommen den Editor wie in Word
    $mitFormat = ! empty($editor);
@endphp
<div class="{{ $klasse ?? '' }}">
    <label class="feld-label" @if ($mitFormat) x-on:click="document.querySelector('#{{ $id }} .ProseMirror')?.focus()" @else for="{{ $id }}" @endif>{{ $label }}</label>
    @if ($mitFormat)
        @include('admin.bausteine._editor', ['id' => $id, 'name' => 'daten['.$k.']', 'html' => \App\Support\Textformat::fuerEditor($wert), 'hoehe' => max(5, ($zeilen ?? 5) * 1.4)])
    @elseif ($art === 'textarea')
        <textarea id="{{ $id }}" name="daten[{{ $k }}]" rows="{{ $zeilen ?? 5 }}" class="feld font-normal" @isset($max) maxlength="{{ $max }}" @endisset @isset($platzhalter) placeholder="{{ $platzhalter }}" @endisset>{{ $wert }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $art }}" name="daten[{{ $k }}]" value="{{ $wert }}" class="feld" @isset($max) maxlength="{{ $max }}" @endisset @isset($platzhalter) placeholder="{{ $platzhalter }}" @endisset @if ($art === 'number') step="any" @endif @if (! empty($liste)) list="webseite-links" data-link @endif>
    @endif
    @isset($hilfe)<p class="mt-1 text-xs text-beton">{{ $hilfe }}</p>@endisset
    @error('daten.'.$k)@if ($alt)<p class="mt-1 text-xs text-rot">{{ $message }}</p>@endif @enderror
</div>
