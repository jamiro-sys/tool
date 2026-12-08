@php $hier = (string) old('_sponsor') === (string) ($s?->id ?? 'neu'); $wert = fn ($k, $standard) => $hier ? old($k, $standard) : $standard; @endphp
<form method="POST" action="{{ route('admin.webseite.sponsor', $s) }}" enctype="multipart/form-data" class="grid gap-3 sm:grid-cols-2">@csrf
    <input type="hidden" name="_sponsor" value="{{ $s?->id ?? 'neu' }}"><input type="hidden" name="_panel" value="sponsoren"><input type="hidden" name="zurueck" value="{{ $hier ?? '/' }}">
    <div><label class="feld-label" for="sp_name_{{ $s?->id ?? 'neu' }}">Name</label><input id="sp_name_{{ $s?->id ?? 'neu' }}" name="name" class="feld" required maxlength="120" value="{{ $wert('name', $s?->name) }}"></div>
    <div><label class="feld-label" for="sp_url_{{ $s?->id ?? 'neu' }}">Webseite</label><input id="sp_url_{{ $s?->id ?? 'neu' }}" name="url" type="url" class="feld" maxlength="300" value="{{ $wert('url', $s?->url) }}" placeholder="https://"></div>
    <div><label class="feld-label" for="sp_logo_{{ $s?->id ?? 'neu' }}">Logo {{ $s?->logo_pfad ? '(ersetzen)' : '' }}</label><input id="sp_logo_{{ $s?->id ?? 'neu' }}" name="logo" type="file" accept="image/png,image/jpeg,image/webp" class="feld"><p class="mt-1 text-xs text-beton">PNG, JPG oder WebP, am besten auf weissem oder durchsichtigem Grund.</p></div>
    <div><label class="feld-label" for="sp_gruppe_{{ $s?->id ?? 'neu' }}">Gruppe (freiwillig)</label><input id="sp_gruppe_{{ $s?->id ?? 'neu' }}" name="gruppe" class="feld" maxlength="60" value="{{ $wert('gruppe', $s?->gruppe) }}" list="sponsor-gruppen" placeholder="z.B. Co-Sponsoren"><p class="mt-1 text-xs text-beton">Für die Darstellung «Nach Gruppen». Gleicher Name = gleiche Gruppe.</p></div>
    <div><label class="feld-label" for="sp_sort_{{ $s?->id ?? 'neu' }}">Reihenfolge</label><input id="sp_sort_{{ $s?->id ?? 'neu' }}" name="sortierung" type="number" min="0" max="999" class="feld" value="{{ $wert('sortierung', $s?->sortierung ?? 0) }}"></div>
    <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="hidden" name="hauptsponsor" value="0"><input type="checkbox" name="hauptsponsor" value="1" class="h-5 w-5" @checked($wert('hauptsponsor', $s?->hauptsponsor))> Hauptsponsor (gross oben und in der Fusszeile)</label>
    @if ($hier && $errors->hasAny(['name', 'url', 'logo', 'sortierung', 'gruppe']))
        <p class="text-xs text-rot sm:col-span-2">{{ collect(['name', 'url', 'logo', 'gruppe', 'sortierung'])->map(fn ($k) => $errors->first($k))->filter()->first() }}</p>
    @endif
    <div class="sm:col-span-2"><button class="knopf-rot">Speichern</button></div>
</form>
