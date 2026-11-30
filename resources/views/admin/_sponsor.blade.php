<form method="POST" action="{{ route('admin.webseite.sponsor', $s) }}" enctype="multipart/form-data" class="grid gap-3 sm:grid-cols-2">@csrf
    <div><label class="feld-label" for="sp_name_{{ $s?->id ?? 'neu' }}">Name</label><input id="sp_name_{{ $s?->id ?? 'neu' }}" name="name" class="feld" required maxlength="120" value="{{ $s?->name }}"></div>
    <div><label class="feld-label" for="sp_url_{{ $s?->id ?? 'neu' }}">Webseite</label><input id="sp_url_{{ $s?->id ?? 'neu' }}" name="url" type="url" class="feld" maxlength="300" value="{{ $s?->url }}" placeholder="https://"></div>
    <div><label class="feld-label" for="sp_logo_{{ $s?->id ?? 'neu' }}">Logo {{ $s?->logo_pfad ? '(ersetzen)' : '' }}</label><input id="sp_logo_{{ $s?->id ?? 'neu' }}" name="logo" type="file" accept="image/png,image/jpeg,image/webp" class="feld"><p class="mt-1 text-xs text-beton">PNG, JPG oder WebP, am besten auf weissem oder durchsichtigem Grund.</p></div>
    <div><label class="feld-label" for="sp_sort_{{ $s?->id ?? 'neu' }}">Reihenfolge</label><input id="sp_sort_{{ $s?->id ?? 'neu' }}" name="sortierung" type="number" min="0" max="999" class="feld" value="{{ $s?->sortierung ?? 0 }}"></div>
    <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="hidden" name="hauptsponsor" value="0"><input type="checkbox" name="hauptsponsor" value="1" class="h-5 w-5" @checked($s?->hauptsponsor)> Hauptsponsor (gross oben und in der Fusszeile)</label>
    @if ($errors->hasAny(['name', 'url', 'logo']) && ! $s)
        <p class="text-xs text-rot sm:col-span-2">{{ $errors->first('name') ?: ($errors->first('url') ?: $errors->first('logo')) }}</p>
    @endif
    <div class="sm:col-span-2"><button class="knopf-rot">Speichern</button></div>
</form>
