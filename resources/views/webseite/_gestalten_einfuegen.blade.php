{{-- Gestalten: Plus am unteren Rand, fuegt einen Baustein direkt darunter ein --}}
<div class="gestalten-plus" data-gestalten-ui>
    <button type="button" class="flex h-8 items-center gap-1 bg-rot px-3 text-[11px] font-bold uppercase tracking-label text-white hover:bg-rot-dunkel" x-on:click="$store.gestalten.auswaehlen({{ $vor->id }})" aria-label="Baustein darunter einfügen">
        <x-icon name="plus" class="h-4 w-4" /> Hier einfügen</button>
</div>
