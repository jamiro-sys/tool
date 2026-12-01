@props(['offen' => false])
{{-- Kurze Erklaerung der Begriffe, ueberall gleich: Turnier, Saison, Uebernahme, Weglassen --}}
<section {{ $attributes->merge(['class' => 'karte']) }} x-data="{ auf: {{ $offen ? 'true' : 'false' }} }" data-begriffe>
    <button type="button" class="karte-kopf w-full text-left" x-on:click="auf = !auf" :aria-expanded="auf">
        <span class="flex items-center gap-2"><x-icon name="buch" class="h-4 w-4" /><span class="titel text-sm">So hängt alles zusammen</span></span>
        <x-icon name="pfeil" class="h-4 w-4 transition-transform" ::class="auf ? 'rotate-90' : ''" />
    </button>
    <div x-show="auf" x-collapse @unless ($offen) x-cloak @endunless class="grid gap-5 p-4 text-sm md:grid-cols-2">
        <dl class="space-y-3">
            <div><dt class="font-bold">Turnier</dt><dd class="text-beton">Ein einzelner Anlass, z. B. Hallencup Dezember 2027. Jede Aufgabe gehört zu einem Turnier.</dd></div>
            <div><dt class="font-bold">Saison</dt><dd class="text-beton">Alle Turniere eines Vereinsjahres (Juli bis Juni), z. B. Dezember 2027 und Februar 2028 = Saison 2027/28.</dd></div>
            <div><dt class="font-bold">Für die ganze Saison</dt><dd class="text-beton">Eine Aufgabe, die nur einmal für alle Turniere der Saison anfällt, z. B. Sponsoren anfragen. Sie erscheint bei jedem Turnier der Saison.</dd></div>
        </dl>
        <div class="space-y-4">
            <div>
                <p class="label mb-1.5">Neue Saison: Übernahme</p>
                <ol class="space-y-1.5">
                    @foreach (['Saison eröffnen' => 'Die Turniere der neuen Saison mit Datum anlegen.', 'Aufgaben wählen' => 'Jede Ressortleitung hakt an, welche Aufgaben der letzten Saison wieder kommen. Hinweise vom letzten Mal stehen dabei.', 'Fertig' => 'Die Aufgaben entstehen mit neuem Datum, leerer Checkliste und der Person vom letzten Mal.'] as $titel => $text)
                        <li class="border-l-4 border-rot bg-kreide/60 px-3 py-1.5"><span class="font-bold">{{ $loop->iteration }}. {{ $titel }}</span><span class="block text-xs text-beton">{{ $text }}</span></li>
                    @endforeach
                </ol>
            </div>
            <div>
                <p class="label mb-1.5">Eine Aufgabe weglassen</p>
                <dl class="space-y-1 text-xs">
                    <div><dt class="inline font-bold">Entfällt:</dt> <dd class="inline text-beton">diesmal nicht nötig. Die Aufgabe bleibt sichtbar und ist bei der nächsten Übernahme nicht vorgewählt.</dd></div>
                    <div><dt class="inline font-bold">Löschen:</dt> <dd class="inline text-beton">die Aufgabe ganz entfernen, z. B. wenn sie doppelt erfasst ist.</dd></div>
                    <div><dt class="inline font-bold">Nicht übernehmen:</dt> <dd class="inline text-beton">bei der neuen Saison das Häkchen weglassen. Die alte Aufgabe bleibt im Verlauf.</dd></div>
                </dl>
            </div>
        </div>
    </div>
</section>
