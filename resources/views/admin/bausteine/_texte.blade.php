{{-- Feste Texte eines Bausteins (Beschriftungen, Knopftexte, Hinweise). Leer = Standardtext, der als Platzhalter steht. --}}
@php
    $felder = \App\Support\Bausteine::TEXTE[$b->typ];
    $eigen = collect($felder)->keys()->filter(fn ($k) => trim((string) ($alt ? old('daten.texte.'.$k) : $b->wert('texte.'.$k))) !== '');
@endphp
<div class="sm:col-span-2 border-t border-nacht/10 pt-4" x-data="{ auf: {{ $eigen->isNotEmpty() || ($alt && $errors->has('daten.texte.*')) ? 'true' : 'false' }} }" data-feste-texte>
    <button type="button" class="flex w-full items-center justify-between gap-3 text-left" x-on:click="auf = !auf" :aria-expanded="auf">
        <span>
            <span class="feld-label mb-0 block">Weitere Texte im Baustein</span>
            <span class="block text-xs text-beton">Beschriftungen, Knöpfe und Hinweise anpassen{{ $eigen->isNotEmpty() ? ' ('.$eigen->count().' angepasst)' : '' }}</span>
        </span>
        <svg class="h-4 w-4 shrink-0 transition" :class="auf && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg>
    </button>
    <div x-show="auf" x-collapse class="mt-4 grid gap-4 sm:grid-cols-2">
        @foreach ($felder as $k => [$label, $standard])
            @php $id = 'b'.$b->id.'_texte_'.$k; @endphp
            <div>
                <label class="feld-label" for="{{ $id }}">{{ $label }}</label>
                <input id="{{ $id }}" type="text" name="daten[texte][{{ $k }}]" value="{{ $alt ? old('daten.texte.'.$k) : $b->wert('texte.'.$k) }}" maxlength="200" class="feld" placeholder="{{ $standard !== '' ? $standard : 'Leer = Baustein verschwindet' }}">
                @error('daten.texte.'.$k)@if ($alt)<p class="mt-1 text-xs text-rot">{{ $message }}</p>@endif @enderror
            </div>
        @endforeach
        <p class="text-xs text-beton sm:col-span-2">Leer gelassen steht der grau vorgeschlagene Text.</p>
    </div>
</div>
