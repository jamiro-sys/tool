{{-- Symbole der Baustein-Typen im Editor --}}
@php
    $pfade = [
        'titel' => '<path d="M4 6V4h16v2"/><path d="M12 4v16"/><path d="M9 20h6"/>',
        'text' => '<path d="M4 6h16"/><path d="M4 10h16"/><path d="M4 14h10"/><path d="M4 18h12"/>',
        'bild' => '<rect x="3" y="4" width="18" height="16"/><circle cx="9" cy="10" r="2"/><path d="m21 17-5-5-9 8"/>',
        'galerie' => '<rect x="3" y="3" width="8" height="8"/><rect x="13" y="3" width="8" height="8"/><rect x="3" y="13" width="8" height="8"/><rect x="13" y="13" width="8" height="8"/>',
        'video' => '<rect x="2" y="5" width="20" height="14"/><path d="m10 9 5 3-5 3z"/>',
        'knopf' => '<rect x="3" y="8" width="18" height="8"/><path d="M8 12h8"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        'tabelle' => '<rect x="3" y="4" width="18" height="16"/><path d="M3 10h18"/><path d="M3 15h18"/><path d="M10 4v16"/>',
        'karte' => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'pokal' => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 15v3l-2 4"/><path d="M14 15v3l2 4"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
        'uhr' => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2"/><path d="M9 2h6"/>',
        'sponsor' => '<path d="M12 2 15 8.5l7 .8-5.2 4.7 1.5 7L12 17.5 5.7 21l1.5-7L2 9.3l7-.8z"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16"/><path d="m22 7-10 6L2 7"/>',
        'spalten' => '<rect x="3" y="4" width="8" height="16"/><rect x="13" y="4" width="8" height="16"/>',
        'banner' => '<rect x="2" y="5" width="20" height="14"/><path d="M6 10h8"/><path d="M6 14h5"/>',
        'team' => '<circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.5a5 5 0 0 1 5 5.5"/>',
        'faq' => '<path d="M4 6h16"/><path d="m8 10 4 4 4-4"/><path d="M4 18h16"/>',
        'links' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'kacheln' => '<rect x="2" y="6" width="5.5" height="12"/><rect x="9.25" y="6" width="5.5" height="12"/><rect x="16.5" y="6" width="5.5" height="12"/>',
        'kalender' => '<rect x="3" y="5" width="18" height="16"/><path d="M3 10h18"/><path d="M8 3v4"/><path d="M16 3v4"/><path d="M8 14h3v3H8z"/>',
        'ball' => '<circle cx="12" cy="12" r="9"/><path d="m12 7 4 3-1.5 4.5h-5L8 10z"/><path d="M12 3v4M16 10l4.5-1.5M14.5 14.5l2.5 4M9.5 14.5 7 18.5M8 10 3.5 8.5"/>',
        'hand' => '<path d="m11 17 2 2a1 1 0 1 0 3-3"/><path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.9-3.9a3 3 0 0 0-4.2 0l-.9.9a1 1 0 1 1-3-3l2.8-2.8a5.8 5.8 0 0 1 7.1-.9l.5.3a2 2 0 0 0 1.4.3L21 4"/><path d="m21 3 1 11h-2"/><path d="M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3"/><path d="M3 4h8"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6"/><path d="M12 7.5v.5"/>',
        'abstand' => '<path d="M4 12h16"/><path d="m9 7 3-3 3 3"/><path d="m9 17 3 3 3-3"/>',
    ];
@endphp
<svg class="{{ $klasse ?? 'h-5 w-5' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $pfade[$name] ?? $pfade['text'] !!}</svg>
