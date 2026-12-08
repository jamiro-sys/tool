{{-- Auswahl eines Bausteins: name daten[k] --}}
@php $id = 'b'.$b->id.'_'.$k; $wert = (string) ($alt ? old('daten.'.$k) : $b->wert($k, $vorgabe ?? '')); @endphp
<div class="{{ $klasse ?? '' }}">
    <label class="feld-label" for="{{ $id }}">{{ $label }}</label>
    <select id="{{ $id }}" name="daten[{{ $k }}]" class="feld">
        @foreach ($optionen as $v => $text)<option value="{{ $v }}" @selected($wert === (string) $v)>{{ $text }}</option>@endforeach
    </select>
    @isset($hilfe)<p class="mt-1 text-xs text-beton">{{ $hilfe }}</p>@endisset
</div>
