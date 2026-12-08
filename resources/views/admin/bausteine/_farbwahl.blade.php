{{-- Farbwahl: FCM-Farben zuerst, dann jede Farbe. Leer = Standard. --}}
@php $ohneStandard = ! empty($ohneStandard); @endphp
<div x-data="{ f: @js(strtoupper((string) $wert) ?: ($ohneStandard ? '#141617' : '')) }">
    <p class="feld-label">{{ $label }}</p>
    <input type="hidden" name="{{ $name }}" :value="f">
    <div class="flex flex-wrap items-center gap-1">
        @unless ($ohneStandard)<button type="button" class="h-8 border px-2 text-xs" :class="f === '' ? 'border-nacht bg-nacht text-white' : 'border-nacht/20 bg-white'" x-on:click="f = ''; $dispatch('input')">Standard</button>@endunless
        @foreach (\App\Support\Bausteine::FCM_FARBEN as $hex => $n)
            <button type="button" class="h-8 w-8 border" style="background: {{ $hex }}" :class="f === '{{ $hex }}' ? 'outline outline-2 outline-offset-1 outline-rot border-nacht' : 'border-nacht/20'" title="{{ $n }}" aria-label="{{ $n }}" x-on:click="f = '{{ $hex }}'; $dispatch('input')"></button>
        @endforeach
        <label class="flex h-8 cursor-pointer items-center gap-1 border border-nacht/20 bg-white px-1 text-xs" title="Andere Farbe">
            <input id="{{ $id }}" type="color" class="h-6 w-7 cursor-pointer border-0 bg-transparent p-0" :value="f || '#141617'" x-on:input="f = $event.target.value.toUpperCase()" aria-label="{{ $label }}: andere Farbe"> Andere
        </label>
    </div>
</div>
