{{-- Gestaltung eines Bausteins: Hintergrund, Breite und weitere Einstellungen (daten.stil). $id = Praefix fuer Feld-IDs --}}
@php
    $stil = $alt ? (array) old('stil', []) : (array) $b->wert('stil', []);
    $hg = $alt ? old('hintergrund', $b->hintergrund) : $b->hintergrund;
    $gesetzt = collect($stil)->except('hg_farbe')->filter(fn ($v) => (string) $v !== '')->count();
@endphp
<div class="grid gap-4 {{ $spalten ?? '' }}" x-data="{ hg: @js($hg) }">
    <div><label class="feld-label" for="{{ $id }}_hg">Hintergrund</label>
        <select id="{{ $id }}_hg" name="hintergrund" class="feld" x-model="hg">@foreach (\App\Support\Bausteine::HINTERGRUENDE as $k => $t)<option value="{{ $k }}" @selected($hg === $k)>{{ $t }}</option>@endforeach</select>
        <p class="mt-1 text-xs text-beton">Auf dunklen Flächen wird die Schrift automatisch weiss.</p></div>
    <div x-show="hg === 'eigen'" x-cloak>@include('admin.bausteine._farbwahl', ['id' => $id.'_hgf', 'name' => 'stil[hg_farbe]', 'label' => 'Eigene Hintergrundfarbe', 'wert' => $stil['hg_farbe'] ?? '', 'ohneStandard' => true])</div>
    @unless (in_array($b->typ, ['hero'], true) || ($b->typ === 'bild' && $b->wert('breite') === 'voll'))
        <div><label class="feld-label" for="{{ $id }}_br">Breite</label>
            <select id="{{ $id }}_br" name="breite" class="feld">@foreach (\App\Support\Bausteine::BREITEN as $k => $t)<option value="{{ $k }}" @selected(($alt ? old('breite') : $b->breite) === $k)>{{ $t }}</option>@endforeach</select>
            <p class="mt-1 text-xs text-beton">Zwei halbe Bausteine nacheinander stehen am PC nebeneinander.</p></div>
    @endunless
    <div class="{{ ($spalten ?? '') !== '' ? 'sm:col-span-2' : '' }} border-t border-nacht/10 pt-4" x-data="{ auf: {{ $gesetzt || ($alt && $errors->has('stil.*')) ? 'true' : 'false' }} }" data-gestaltung>
        <button type="button" class="flex w-full items-center justify-between gap-3 text-left" x-on:click="auf = !auf" :aria-expanded="auf">
            <span><span class="feld-label mb-0 block">Farben, Grössen und Abstände</span>
                <span class="block text-xs text-beton">Text- und Titelfarbe, Schriftgrösse, Ausrichtung, Abstände{{ $gesetzt ? ' ('.$gesetzt.' angepasst)' : '' }}</span></span>
            <svg class="h-4 w-4 shrink-0 transition" :class="auf && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg>
        </button>
        <div x-show="auf" x-collapse class="mt-4 grid gap-4 sm:grid-cols-2">
            @include('admin.bausteine._farbwahl', ['id' => $id.'_tf', 'name' => 'stil[textfarbe]', 'label' => 'Textfarbe', 'wert' => $stil['textfarbe'] ?? ''])
            @include('admin.bausteine._farbwahl', ['id' => $id.'_tif', 'name' => 'stil[titelfarbe]', 'label' => 'Titelfarbe', 'wert' => $stil['titelfarbe'] ?? ''])
            @foreach (\App\Support\Bausteine::STIL_WAHL as $k => [$label, $werte])
                <div><label class="feld-label" for="{{ $id }}_{{ $k }}">{{ $label }}</label>
                    <select id="{{ $id }}_{{ $k }}" name="stil[{{ $k }}]" class="feld"><option value="">Standard</option>@foreach ($werte as $w => $t)<option value="{{ $w }}" @selected(($stil[$k] ?? '') === $w)>{{ $t }}</option>@endforeach</select></div>
            @endforeach
            <p class="text-xs text-beton sm:col-span-2">Gilt für den ganzen Baustein. Einzelne Wörter formatierst du direkt im Text.</p>
        </div>
    </div>
    @if ($alt) @foreach ($errors->get('stil.*') as $fehler)<p class="text-xs text-rot">{{ $fehler[0] }}</p>@endforeach @endif
</div>
