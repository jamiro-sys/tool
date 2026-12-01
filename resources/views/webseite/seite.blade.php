{{-- Jede Seite der Webseite besteht aus Bausteinen. Bausteine ohne Inhalt erscheinen nicht. --}}
<x-webseite :titel="$schluessel === 'start' ? null : $name" :seo-titel="$meta['seo_titel']" :beschreibung="$meta['seo_beschreibung']">
    @if ($versteckt)
        <div class="border-b-2 border-gelb bg-white px-[6%] py-2 text-center text-xs font-bold uppercase tracking-label">Vorschau: Diese Seite ist versteckt und nur für Admins sichtbar.</div>
    @endif
    @php
        $ersterTitel = $bloecke->firstWhere('typ', 'titel')?->id;
        // Erst alle Bausteine aufbauen, leere fallen weg
        $teile = $bloecke->map(function ($b) use ($name, $ersterTitel) {
            $html = trim(view('webseite.bausteine.'.$b->typ, ['b' => $b, 'name' => $name, 'erster' => $b->id === $ersterTitel])->render());

            return ['b' => $b, 'html' => $html, 'voll' => $b->typ === 'hero' || ($b->typ === 'bild' && $b->wert('breite') === 'voll')];
        })->filter(fn ($t) => $t['html'] !== '')->values();
        $mitInhalt = $teile->contains(fn ($t) => ! in_array($t['b']->typ, ['titel', 'abstand'], true));
        // In Abschnitte teilen: Bausteine ueber die ganze Breite stehen fuer sich, die anderen im Raster
        $abschnitte = [];
        foreach ($teile as $t) {
            if ($t['voll']) {
                $abschnitte[] = ['voll' => true, 'teile' => [$t]];
            } elseif ($abschnitte && ! end($abschnitte)['voll']) {
                $abschnitte[array_key_last($abschnitte)]['teile'][] = $t;
            } else {
                $abschnitte[] = ['voll' => false, 'teile' => [$t]];
            }
        }
    @endphp

    @if ($teile->isEmpty())
        @include('webseite._kopf', ['ueber' => 'FC Münsterlingen', 'titel' => $name])
    @endif

    @foreach ($abschnitte as $abschnitt)
        @if ($abschnitt['voll'])
            <div id="baustein-{{ $abschnitt['teile'][0]['b']->id }}" data-baustein="{{ $abschnitt['teile'][0]['b']->typ }}">{!! $abschnitt['teile'][0]['html'] !!}</div>
        @else
            <div class="mx-auto grid max-w-6xl gap-6 px-[6%] py-8 md:grid-cols-2 md:px-[4%]">
                @foreach ($abschnitt['teile'] as $t)
                    @php
                        $b = $t['b'];
                        $akzent = in_array($b->typ, ['text'], true) && $b->wert('akzent') ? 'border-l-4 '.($b->hintergrund === 'rot' ? 'border-gelb' : 'border-rot').($b->hintergrund === 'kreide' ? ' pl-5' : '') : '';
                    @endphp
                    <div id="baustein-{{ $b->id }}" data-baustein="{{ $b->typ }}" class="{{ $b->breite === 'halb' ? '' : 'md:col-span-2' }} {{ \App\Support\Bausteine::flaeche($b->hintergrund) }} {{ $akzent }}">{!! $t['html'] !!}</div>
                @endforeach
            </div>
        @endif
    @endforeach

    @if (! $mitInhalt)
        <div class="mx-auto max-w-6xl px-[6%] md:px-[4%]">
            <p class="border-l-4 border-gelb bg-white px-5 py-4 text-sm">Die Infos folgen.</p>
        </div>
    @endif

    @if ($admin)
        <div class="mx-auto mt-8 max-w-6xl px-[6%] md:px-[4%]">
            <a href="{{ str_starts_with($schluessel, 'seite-') ? route('admin.webseite.seite.bearbeiten', substr($schluessel, 6)) : route('admin.webseite.editor', $schluessel) }}" class="knopf-rahmen knopf-klein" data-bearbeiten>Diese Seite bearbeiten</a>
        </div>
    @endif
</x-webseite>
