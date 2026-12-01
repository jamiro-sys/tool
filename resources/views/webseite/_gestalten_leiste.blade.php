{{-- Gestalten: Werkzeugleiste am Baustein (wie bei Wix und Jimdo) --}}
<div class="gestalten-leiste" data-gestalten-ui>
    <span class="hidden px-2 text-[10px] font-bold uppercase tracking-label text-white/80 sm:inline">{{ \App\Support\Bausteine::name($b->typ) }}@unless ($b->sichtbar) | versteckt @endunless</span>
    <button type="button" class="gestalten-knopf bg-rot hover:bg-rot-dunkel" x-on:click="$store.gestalten.oeffnen({{ $b->id }})" title="Bearbeiten"><x-icon name="stift" class="h-4 w-4" /><span class="sr-only sm:not-sr-only sm:ml-1">Bearbeiten</span></button>
    <form method="POST" action="{{ route('admin.webseite.block.verschieben', $b) }}">@csrf<input type="hidden" name="gestalten" value="1"><input type="hidden" name="richtung" value="hoch">
        <button class="gestalten-knopf" title="Nach oben" aria-label="Nach oben"><x-icon name="pfeil" class="h-4 w-4 -rotate-90" /></button></form>
    <form method="POST" action="{{ route('admin.webseite.block.verschieben', $b) }}">@csrf<input type="hidden" name="gestalten" value="1"><input type="hidden" name="richtung" value="runter">
        <button class="gestalten-knopf" title="Nach unten" aria-label="Nach unten"><x-icon name="pfeil" class="h-4 w-4 rotate-90" /></button></form>
    <form method="POST" action="{{ route('admin.webseite.block.duplizieren', $b) }}">@csrf<input type="hidden" name="gestalten" value="1">
        <button class="gestalten-knopf" title="Kopieren" aria-label="Kopieren"><x-icon name="vorlagen" class="h-4 w-4" /></button></form>
    <form method="POST" action="{{ route('admin.webseite.block.sichtbar', $b) }}">@csrf<input type="hidden" name="gestalten" value="1">
        <button class="gestalten-knopf" title="{{ $b->sichtbar ? 'Verstecken' : 'Wieder zeigen' }}" aria-label="{{ $b->sichtbar ? 'Verstecken' : 'Wieder zeigen' }}"><x-icon name="{{ $b->sichtbar ? 'auge' : 'x' }}" class="h-4 w-4" /></button></form>
    <form method="POST" action="{{ route('admin.webseite.block.loeschen', $b) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Baustein «'.\App\Support\Bausteine::name($b->typ).'» löschen? Bilder in diesem Baustein werden mitgelöscht.') }})">@csrf @method('DELETE')<input type="hidden" name="gestalten" value="1">
        <button class="gestalten-knopf hover:bg-rot" title="Löschen" aria-label="Löschen"><x-icon name="loeschen" class="h-4 w-4" /></button></form>
</div>
