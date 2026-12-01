{{-- Haekchen eines Bausteins: name daten[k], 0 wenn nicht angehakt --}}
@php $wert = $alt ? old('daten.'.$k) : $b->wert($k); @endphp
<label class="flex items-center gap-2 text-sm {{ $klasse ?? '' }}"><input type="hidden" name="daten[{{ $k }}]" value="0"><input type="checkbox" name="daten[{{ $k }}]" value="1" class="h-5 w-5" @checked($wert)> {{ $label }}</label>
