{{-- Jede Seite der Webseite besteht aus Bausteinen. Bausteine ohne Inhalt erscheinen nicht. --}}
@php $mitSponsoren = $bloecke->contains(fn ($b) => $b->typ === 'sponsoren' && $b->sichtbar) && \App\Support\Bausteine::sponsoren()->isNotEmpty(); @endphp
<x-webseite :titel="$schluessel === 'start' ? null : $name" :seo-titel="$meta['seo_titel']" :beschreibung="$meta['seo_beschreibung']" :ohne-sponsorband="$mitSponsoren">
    @if ($versteckt)
        <div class="border-b-2 border-gelb bg-white px-[6%] py-2 text-center text-xs font-bold uppercase tracking-label">Vorschau: Diese Seite ist versteckt und nur für Admins sichtbar.</div>
    @endif
    @php
        $ersterTitel = $bloecke->firstWhere('typ', 'titel')?->id;
        // Erst alle Bausteine aufbauen, leere fallen weg
        $teile = $bloecke->map(function ($b) use ($name, $ersterTitel, $gestalten) {
            $html = trim(view('webseite.bausteine.'.$b->typ, ['b' => $b, 'name' => $name, 'erster' => $b->id === $ersterTitel])->render());
            // Beim Gestalten auch leere Bausteine zeigen, damit man sie anklicken und ausfuellen kann
            if ($gestalten && $html === '') {
                $html = '<div class="border-2 border-dashed border-nacht/20 bg-white px-5 py-6 text-center text-sm text-beton">'.e(\App\Support\Bausteine::name($b->typ)).': noch leer. Zum Ausfüllen anklicken.</div>';
            }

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
            @php $b = $abschnitt['teile'][0]['b']; @endphp
            @php $r = \App\Support\Bausteine::rahmen($b, true); @endphp
            <div id="baustein-{{ $b->id }}" data-baustein="{{ $b->typ }}" @if ($r['klasse']) class="{{ $r['klasse'] }}" @endif @if ($r['style']) style="{{ $r['style'] }}" @endif @if ($gestalten) @include('webseite._gestalten_attr') @endif>
                {!! $abschnitt['teile'][0]['html'] !!}
                @if ($gestalten) @include('webseite._gestalten_leiste') @include('webseite._gestalten_einfuegen', ['vor' => $b]) @endif
            </div>
        @else
            <div class="mx-auto grid max-w-6xl gap-6 px-[6%] py-8 md:grid-cols-2 md:px-[4%]">
                @foreach ($abschnitt['teile'] as $t)
                    @php
                        $b = $t['b'];
                        $akzent = in_array($b->typ, ['text'], true) && $b->wert('akzent') ? 'border-l-4 '.($b->hintergrund === 'rot' ? 'border-gelb' : 'border-rot').($b->hintergrund === 'kreide' ? ' pl-5' : '') : '';
                        $r = \App\Support\Bausteine::rahmen($b);
                    @endphp
                    <div id="baustein-{{ $b->id }}" data-baustein="{{ $b->typ }}" class="{{ $b->breite === 'halb' ? '' : 'md:col-span-2' }} {{ $r['klasse'] }} {{ $akzent }}" @if ($r['style']) style="{{ $r['style'] }}" @endif @if ($gestalten) @include('webseite._gestalten_attr') @endif>{!! $t['html'] !!}@if ($gestalten)@include('webseite._gestalten_leiste')@include('webseite._gestalten_einfuegen', ['vor' => $b])@endif</div>
                @endforeach
            </div>
        @endif
    @endforeach

    @if (! $mitInhalt && ! $gestalten)
        <div class="mx-auto max-w-6xl px-[6%] md:px-[4%]">
            <p class="border-l-4 border-gelb bg-white px-5 py-4 text-sm">Die Infos folgen.</p>
        </div>
    @endif

    @if ($gestalten)
        @include('webseite._gestalten')
    @elseif ($admin)
        <div class="mx-auto mt-8 max-w-6xl px-[6%] md:px-[4%]">
            <a href="{{ url()->current() }}?gestalten=1" class="knopf-rot knopf-klein" data-bearbeiten><x-icon name="stift" class="h-4 w-4" /> Diese Seite gestalten</a>
        </div>
    @endif
</x-webseite>
