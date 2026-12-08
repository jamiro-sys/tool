<?php

namespace App\Support;

use App\Models\Ausgabe;
use App\Models\Dokument;
use App\Models\Sponsor;
use App\Models\WebseiteBlock;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Bausteine der Webseite: Typen, Pruefregeln, Aufbereitung beim Speichern und Hilfen zum Anzeigen.
 * Kein Baustein erlaubt eigenes HTML. Texte laufen durch Textformat, Bilder durch WebseiteBild,
 * Videos nur von YouTube (youtube-nocookie) und Vimeo.
 */
class Bausteine
{
    /** Typ => [Name, kurze Beschreibung, Symbol]. Reihenfolge = Reihenfolge in der Auswahl. */
    public const TYPEN = [
        'titel' => ['Seitentitel', 'Überzeile, grosser Titel und kurzer Einleitungstext.', 'titel'],
        'text' => ['Text', 'Absätze mit Zwischentiteln, Aufzählungen, Links und Knöpfen.', 'text'],
        'bild' => ['Bild', 'Ein Foto mit Bildunterschrift, schmal, breit oder über die ganze Breite.', 'bild'],
        'galerie' => ['Bildergalerie', 'Fotos als Raster, Mosaik oder Karussell, z. B. vom Turnier.', 'galerie'],
        'video' => ['Video', 'YouTube- oder Vimeo-Video, lädt erst nach einem Klick.', 'video'],
        'knopf' => ['Knöpfe', 'Bis zu vier Knöpfe, z. B. Anmelden oder Spielplan.', 'knopf'],
        'links' => ['Links', 'Liste mit Links, z. B. Verband, Anmeldung, Partner, Fotos.', 'links'],
        'downloads' => ['Downloads', 'Dateien aus der Dateiablage zum Herunterladen.', 'download'],
        'tabelle' => ['Tabelle', 'Einfache Tabelle, z. B. Spielzeiten oder Kategorien.', 'tabelle'],
        'karte' => ['Karte', 'Halle oder Adresse mit Karte von OpenStreetMap.', 'karte'],
        'turniere' => ['Turnierliste', 'Turnierkarten mit Datum, Halle und Spielplan-Link.', 'pokal'],
        'countdown' => ['Countdown', 'Zählt bis zum nächsten Turnier oder einem Datum.', 'uhr'],
        'sponsoren' => ['Sponsoren', 'Logos der Sponsoren: nach Gruppen, gross oder als Band.', 'sponsor'],
        'kontakt' => ['Kontaktbox', 'Text, E-Mail und Telefon des OK.', 'mail'],
        'spalten' => ['Zwei Spalten', 'Text und Bild nebeneinander.', 'spalten'],
        'hero' => ['Banner', 'Grosses Bild über die ganze Breite, rot getönt wie auf fcmuensterlingen.ch, mit Titel und Knopf.', 'banner'],
        'kacheln' => ['Kacheln', 'Zwei bis vier graue Kacheln mit Symbol, Titel und Link, wie auf fcmuensterlingen.ch.', 'kacheln'],
        'team' => ['Team', 'Personen mit Foto, Funktion und Kontakt, z. B. das OK.', 'team'],
        'faq' => ['Fragen und Antworten', 'Aufklapper, z. B. für häufige Fragen.', 'faq'],
        'abstand' => ['Abstand oder Linie', 'Luft zwischen Bausteinen, auf Wunsch mit Linie.', 'abstand'],
    ];

    /** Gruppen in der Auswahl «Baustein hinzufuegen»: Titel => Typen. */
    public const GRUPPEN = [
        'Aufbau wie fcmuensterlingen.ch' => ['hero', 'kacheln', 'turniere', 'sponsoren'],
        'Text und Bild' => ['titel', 'text', 'spalten', 'bild', 'galerie', 'video'],
        'Infos für Besucher' => ['knopf', 'links', 'downloads', 'tabelle', 'karte', 'countdown', 'kontakt', 'team', 'faq'],
        'Gliederung' => ['abstand'],
    ];

    /** Grundgeruest einer Startseite wie fcmuensterlingen.ch: Banner, Kacheln, Turniere, Sponsoren (ohne Inhalte). */
    public const GRUNDGERUEST = ['hero', 'kacheln', 'turniere', 'sponsoren'];

    /** Symbole fuer Kacheln: Schluessel => Name. Gezeichnet in admin.bausteine._symbol. */
    public const KACHEL_SYMBOLE = ['team' => 'Mannschaften', 'pokal' => 'Pokal', 'kalender' => 'Kalender', 'ball' => 'Ball', 'hand' => 'Handschlag', 'sponsor' => 'Stern', 'tabelle' => 'Spielplan', 'karte' => 'Ort', 'info' => 'Info', 'download' => 'Download', 'bild' => 'Fotos', 'mail' => 'Kontakt'];

    /** Hintergruende: FCM-Farben zuerst, dazu jede eigene Farbe. Die Schrift passt sich an (Weiss auf dunklen Flaechen). */
    public const HINTERGRUENDE = ['kreide' => 'Weiss (ohne Fläche)', 'weiss' => 'Hellgrau', 'nacht' => 'Anthrazit', 'rot' => 'FCM-Rot', 'eigen' => 'Eigene Farbe'];

    /** Gestaltung je Baustein (daten.stil): Wahlfelder mit ihren Werten. Leer = Standard. */
    public const STIL_WAHL = [
        'titelgroesse' => ['Titelgrösse', ['klein' => 'Klein', 'gross' => 'Gross', 'riesig' => 'Sehr gross']],
        'textgroesse' => ['Textgrösse', ['klein' => 'Klein', 'gross' => 'Gross', 'riesig' => 'Sehr gross']],
        'ausrichtung' => ['Ausrichtung', ['links' => 'Links', 'mitte' => 'Zentriert', 'rechts' => 'Rechts']],
        'abstand_oben' => ['Abstand oben', ['kein' => 'Kein', 'mehr' => 'Mehr', 'viel' => 'Viel']],
        'abstand_unten' => ['Abstand unten', ['kein' => 'Kein', 'mehr' => 'Mehr', 'viel' => 'Viel']],
        'innen' => ['Innenabstand (bei Farbfläche)', ['kein' => 'Kein', 'klein' => 'Klein', 'gross' => 'Gross']],
    ];

    /** Farbfelder der Gestaltung (daten.stil), jeweils #rrggbb. */
    public const STIL_FARBEN = ['hg_farbe' => 'Eigene Hintergrundfarbe', 'textfarbe' => 'Textfarbe', 'titelfarbe' => 'Titelfarbe'];

    public const FCM_FARBEN = ['#B8161C' => 'FCM-Rot', '#141617' => 'Anthrazit', '#DAB5BB' => 'Rosé', '#4A4E57' => 'Schiefergrau', '#F2F3F5' => 'Hellgrau', '#FFFFFF' => 'Weiss'];

    /** Pruefregeln fuer die Gestaltung. */
    public static function stilRegeln(): array
    {
        $r = ['stil' => ['nullable', 'array']];
        foreach (self::STIL_WAHL as $k => [, $werte]) {
            $r['stil.'.$k] = ['nullable', Rule::in(array_keys($werte))];
        }
        foreach (array_keys(self::STIL_FARBEN) as $k) {
            $r['stil.'.$k] = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];
        }

        return $r;
    }

    /** Gestaltung aus dem Formular: nur gesetzte Werte speichern. */
    public static function stilAusEingabe(array $eingabe): array
    {
        $stil = [];
        foreach (array_merge(array_keys(self::STIL_WAHL), array_keys(self::STIL_FARBEN)) as $k) {
            $w = trim((string) ($eingabe[$k] ?? ''));
            if ($w !== '') {
                $stil[$k] = isset(self::STIL_FARBEN[$k]) ? strtoupper($w) : $w;
            }
        }

        return $stil;
    }

    /** Ist eine Farbe dunkel (dann weisse Schrift)? */
    public static function dunkel(string $hex): bool
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return false;
        }
        [$r, $g, $b] = array_map(fn ($i) => hexdec(substr($hex, $i, 2)) / 255, [0, 2, 4]);
        $lin = fn ($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;

        return 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b) < 0.4;
    }

    /** Klassen und Stil fuer den Rahmen eines Bausteins auf der Seite. $voll = ueber die ganze Breite (ohne Flaeche). */
    public static function rahmen(WebseiteBlock $b, bool $voll = false): array
    {
        $stil = (array) $b->wert('stil', []);
        $w = fn ($k) => (string) ($stil[$k] ?? '');
        $klassen = [];
        $css = [];
        if (! $voll) {
            if ($b->hintergrund === 'eigen' && $w('hg_farbe') !== '') {
                $klassen[] = self::dunkel($w('hg_farbe')) ? 'flaeche flaeche-nacht text-white p-5 sm:p-8' : 'flaeche flaeche-weiss p-5 sm:p-8';
                $css[] = 'background-color: '.$w('hg_farbe');
            } else {
                $klassen[] = self::flaeche($b->hintergrund === 'eigen' ? 'kreide' : $b->hintergrund);
            }
            $farbig = $b->hintergrund !== 'kreide';
            if ($farbig && ($p = ['kein' => '0', 'klein' => '0.75rem', 'gross' => '3.5rem'][$w('innen')] ?? null) !== null) {
                $css[] = 'padding: '.$p;
            }
        }
        $abstand = ['kein' => '-1.5rem', 'mehr' => '2rem', 'viel' => '5rem'];
        if (isset($abstand[$w('abstand_oben')])) {
            $css[] = 'margin-top: '.($voll && $w('abstand_oben') === 'kein' ? '0' : $abstand[$w('abstand_oben')]);
        }
        if (isset($abstand[$w('abstand_unten')])) {
            $css[] = 'margin-bottom: '.($voll && $w('abstand_unten') === 'kein' ? '0' : $abstand[$w('abstand_unten')]);
        }
        if ($w('textfarbe') !== '') {
            $klassen[] = 'gst-textfarbe';
            $css[] = '--gst-text: '.$w('textfarbe');
        }
        if ($w('titelfarbe') !== '') {
            $klassen[] = 'gst-titelfarbe';
            $css[] = '--gst-titel: '.$w('titelfarbe');
        }
        foreach (['titelgroesse' => 'gst-titel-', 'textgroesse' => 'gst-text-', 'ausrichtung' => 'gst-'] as $k => $vor) {
            if ($w($k) !== '') {
                $klassen[] = $vor.$w($k);
            }
        }

        return ['klasse' => implode(' ', $klassen), 'style' => implode('; ', $css)];
    }

    public const BREITEN = ['voll' => 'Ganze Zeile', 'halb' => 'Halbe Zeile (am PC)'];

    public const ZU_GROSS = 'Nicht gespeichert: Die Dateien waren zusammen zu gross für den Server. Bitte weniger Dateien auf einmal hochladen und danach den Rest.';

    /**
     * Feste Texte, die ein Baustein von sich aus zeigt (Beschriftungen, Knopftexte, Hinweise).
     * Typ => [Schluessel => [Feldname im Editor, Standardtext]]. Leer gelassen gilt der Standardtext.
     */
    public const TEXTE = [
        'countdown' => [
            'tage' => ['Beschriftung Tage', 'Tage'], 'stunden' => ['Beschriftung Stunden', 'Std'],
            'minuten' => ['Beschriftung Minuten', 'Min'], 'sekunden' => ['Beschriftung Sekunden', 'Sek'],
            'laeuft' => ['Text während des Turniers (nur «nächstes Turnier»)', 'Heute wird gespielt. Wir freuen uns auf euch in der Halle!'],
            'vorbei' => ['Text, wenn das eigene Datum vorbei ist', ''],
        ],
        'turniere' => [
            'band' => ['Text im roten Band', 'Nächstes Turnier:'],
            'spielplan' => ['Knopf auf der Turnierkarte', 'Spielplan und Resultate'],
            'leer' => ['Hinweis ohne kommende Turniere', 'Die nächsten Turnierdaten folgen. Schau bald wieder vorbei.'],
            'leer_alle' => ['Hinweis ganz ohne Turniere', 'Der Spielplan folgt, sobald die Turniere ausgeschrieben sind.'],
            'resultate_titel' => ['Titel über den Resultaten', 'Resultate früherer Turniere'],
            'resultate_knopf' => ['Knopf bei den Resultaten', 'Resultate'],
        ],
        'karte' => [
            'halle' => ['Überzeile bei den Hallen', 'Halle'],
            'knopf' => ['Knopf zur Karte', 'Auf der Karte zeigen'],
        ],
        'sponsoren' => [
            'haupt' => ['Überzeile Hauptsponsor', 'Hauptsponsor'],
            'besuchen' => ['Knopf zur Webseite des Sponsors', 'Webseite besuchen'],
            'weitere' => ['Titel über den weiteren Sponsoren', 'Weitere Sponsoren'],
            'leer' => ['Hinweis ohne Sponsoren', 'Die Sponsoren werden bald vorgestellt.'],
        ],
        'kontakt' => [
            'leer' => ['Hinweis ohne Kontaktangaben', 'Die Kontaktangaben folgen.'],
        ],
        'video' => [
            'abspielen' => ['Text auf dem Video', 'Video abspielen'],
        ],
    ];

    /** Formatierter Text: Editor-HTML bereinigt, alte Kurzzeichen bleiben. Leerer Editor = leer. */
    public static function formatText(string $text): string
    {
        $text = trim($text);

        return Textformat::istHtml($text) ? Textformat::bereinigen($text) : $text;
    }

    /**
     * Personen aus dem OK-Tool fuer den Team-Baustein: jede aktive Person einmal, Reihenfolge nach Ressort.
     * Bereich = erstes geleitetes Ressort (sonst erstes Ressort), Funktion = "Leitung X" bzw. die Ressorts.
     * Keine Kontaktdaten: die Webseite ist oeffentlich.
     */
    public static function teamAusTool(): Collection
    {
        $ressorts = \App\Models\Ressort::with(['mitglieder' => fn ($q) => $q->where('aktiv', true)])->orderBy('sortierung')->orderBy('name')->get();
        $personen = [];
        foreach ($ressorts as $r) {
            foreach ($r->mitglieder->whereIn('pivot.rolle', ['leitung', 'mitglied']) as $u) {
                $personen[$u->id] ??= ['name' => $u->name, 'leitet' => [], 'in' => []];
                $personen[$u->id][$u->pivot->rolle === 'leitung' ? 'leitet' : 'in'][] = $r->name;
            }
        }

        return collect($personen)->map(fn ($p) => [
            'name' => $p['name'],
            'bereich' => $p['leitet'][0] ?? $p['in'][0],
            // "Leitung Finanzen", aber nicht "Leitung Gesamtleitung"
            'rolle' => $p['leitet'] ? implode(', ', array_map(fn ($r) => str_contains(mb_strtolower($r), 'leitung') ? $r : 'Leitung '.$r, $p['leitet'])) : (count($p['in']) > 1 ? implode(', ', $p['in']) : ''),
            'leitung' => (bool) $p['leitet'],
        ])->sortBy(fn ($p) => [array_search($p['bereich'], $ressorts->pluck('name')->all(), true), $p['leitung'] ? 0 : 1, $p['name']])
            ->map(fn ($p) => \Illuminate\Support\Arr::except($p, 'leitung'))->values();
    }

    /** Fester Text eines Bausteins: eigener Text oder der Standard. */
    public static function text(WebseiteBlock $b, string $schluessel): string
    {
        $eigen = trim((string) $b->wert('texte.'.$schluessel));

        return $eigen !== '' ? $eigen : (string) (self::TEXTE[$b->typ][$schluessel][1] ?? '');
    }

    /** Adressen dieser Webseite fuer die Linkauswahl im Editor: Pfad => Name. */
    public static function seitenLinks(): array
    {
        $fest = Webseite::festeReiter()->mapWithKeys(fn ($r) => [parse_url(route($r['route']), PHP_URL_PATH) ?: '/' => $r['name']]);
        $eigene = \App\Models\WebseiteSeite::orderBy('sortierung')->get()->mapWithKeys(fn ($s) => ['/'.$s->slug => $s->titel]);
        $recht = collect(Webseite::RECHTLICHES)->mapWithKeys(fn ($v) => [parse_url(route($v[0]), PHP_URL_PATH) => $v[1]]);

        return $fest->merge($eigene)->merge($recht)->all();
    }

    /** Links: https, http, mailto oder eine Adresse dieser Webseite. */
    public const LINK = ['nullable', 'string', 'max:300', 'regex:'.Textformat::LINK_MUSTER];

    /** Standardinhalt eines neuen Bausteins. */
    public static function standard(string $typ): array
    {
        return match ($typ) {
            'titel' => ['ueber' => '', 'titel' => '', 'text' => '', 'gross' => false],
            'text' => ['titel' => '', 'text' => '', 'akzent' => false],
            'bild' => ['bild' => null, 'name' => '', 'text' => '', 'alt' => '', 'breite' => 'breit', 'link' => ''],
            'galerie' => ['titel' => '', 'anzeige' => 'raster', 'spalten' => 3, 'spalten_handy' => 2, 'auto' => false, 'karussell_bild' => 'ganz', 'beschriftung' => 'unter', 'bilder' => []],
            'video' => ['titel' => '', 'url' => '', 'text' => ''],
            'knopf' => ['knoepfe' => [], 'ausrichtung' => 'links'],
            'links' => ['titel' => '', 'eintraege' => []],
            'downloads' => ['titel' => 'Downloads', 'quelle' => 'auswahl', 'dokumente' => [], 'namen' => []],
            'tabelle' => ['titel' => '', 'inhalt' => '', 'kopfzeile' => true],
            'karte' => ['titel' => '', 'quelle' => 'adresse', 'name' => '', 'adresse' => '', 'lat' => '', 'lon' => ''],
            'turniere' => ['titel' => 'Turniere', 'anzeige' => 'kommende', 'band' => false],
            'countdown' => ['titel' => 'Bis zum Anpfiff', 'ziel' => 'naechstes', 'datum' => '', 'zeit' => '', 'unterzeile_art' => 'auto', 'unterzeile' => ''],
            'sponsoren' => ['titel' => '', 'anzeige' => 'band'],
            'kacheln' => ['titel' => '', 'kacheln' => []],
            'kontakt' => ['titel' => '', 'text' => '', 'email' => '', 'telefon' => ''],
            'spalten' => ['titel' => '', 'text' => '', 'bild' => null, 'bild_name' => '', 'bild_text' => '', 'bild_seite' => 'rechts', 'knopf_text' => '', 'knopf_link' => ''],
            'hero' => ['bild' => null, 'ueber' => '', 'titel' => '', 'text' => '', 'knopf_text' => '', 'knopf_link' => '', 'hoehe' => 'normal', 'bildstil' => 'rot'],
            'team' => ['titel' => '', 'spalten' => 4, 'spalten_handy' => 2, 'form' => 'hoch', 'gruppieren' => false, 'personen' => []],
            'faq' => ['titel' => '', 'eintraege' => []],
            'abstand' => ['groesse' => 'mittel', 'linie' => false],
            default => [],
        };
    }

    public static function name(string $typ): string
    {
        return self::TYPEN[$typ][0] ?? $typ;
    }

    /** Pruefregeln fuer die Felder eines Typs (Formularfelder heissen daten[...]). */
    public static function regeln(string $typ): array
    {
        $titel = ['daten.titel' => ['nullable', 'string', 'max:120'], 'daten.texte' => ['nullable', 'array'], 'daten.texte.*' => ['nullable', 'string', 'max:200']];
        $bild = ['bild' => WebseiteBild::REGELN, 'bild_entfernen' => ['nullable', 'boolean']];

        return match ($typ) {
            'titel' => ['daten.ueber' => ['nullable', 'string', 'max:60'], 'daten.titel' => ['nullable', 'string', 'max:120'], 'daten.text' => ['nullable', 'string', 'max:30000'], 'daten.gross' => ['nullable', 'boolean']],
            'text' => $titel + ['daten.text' => ['nullable', 'string', 'max:100000'], 'daten.akzent' => ['nullable', 'boolean']],
            'bild' => $bild + ['daten.name' => ['nullable', 'string', 'max:120'], 'daten.text' => ['nullable', 'string', 'max:300'], 'daten.alt' => ['nullable', 'string', 'max:200'], 'daten.breite' => ['required', Rule::in(['voll', 'breit', 'schmal'])], 'daten.link' => self::LINK],
            'galerie' => $titel + ['daten.anzeige' => ['nullable', Rule::in(['raster', 'mosaik', 'karussell'])], 'daten.spalten' => ['required', Rule::in([2, 3, 4, 5, 6])],
                'daten.spalten_handy' => ['nullable', Rule::in([1, 2, 3])], 'daten.auto' => ['nullable', 'boolean'], 'daten.karussell_bild' => ['nullable', Rule::in(['fuellen', 'ganz'])], 'daten.beschriftung' => ['nullable', Rule::in(['unter', 'gross'])], 'daten.bilder' => ['nullable', 'array'], 'daten.bilder.*.name' => ['nullable', 'string', 'max:120'], 'daten.bilder.*.text' => ['nullable', 'string', 'max:300'],
                'daten.bilder.*.pos' => ['nullable', 'integer', 'min:0', 'max:9999'], 'daten.bilder.*.entfernen' => ['nullable', 'boolean'],
                'neue_bilder' => ['nullable', 'array', 'max:40'], 'neue_bilder.*' => array_slice(WebseiteBild::REGELN, 1)],
            'video' => $titel + ['daten.url' => ['nullable', 'string', 'max:300', function (string $a, mixed $wert, Closure $fehler) {
                if (trim((string) $wert) !== '' && ! self::video((string) $wert)) {
                    $fehler('Nur Links von YouTube oder Vimeo sind möglich, z. B. https://www.youtube.com/watch?v=...');
                }
            }], 'daten.text' => ['nullable', 'string', 'max:300']],
            'knopf' => ['daten.knoepfe' => ['nullable', 'array', 'max:4'], 'daten.knoepfe.*.text' => ['nullable', 'string', 'max:40', 'required_with:daten.knoepfe.*.link'], 'daten.knoepfe.*.link' => [...self::LINK, 'required_with:daten.knoepfe.*.text'],
                'daten.knoepfe.*.stil' => ['nullable', Rule::in(['rot', 'nacht', 'rahmen'])], 'daten.ausrichtung' => ['required', Rule::in(['links', 'mitte'])]],
            'links' => $titel + ['daten.eintraege' => ['nullable', 'array', 'max:30'], 'daten.eintraege.*.text' => ['nullable', 'string', 'max:80'], 'daten.eintraege.*.link' => [...self::LINK, 'required_with:daten.eintraege.*.text,daten.eintraege.*.info'],
                'daten.eintraege.*.info' => ['nullable', 'string', 'max:160']],
            'downloads' => $titel + ['daten.quelle' => ['required', Rule::in(['freigegeben', 'auswahl'])], 'daten.dokumente' => ['nullable', 'array', 'max:100'], 'daten.dokumente.*' => ['integer', 'exists:dokumente,id'],
                'daten.namen' => ['nullable', 'array'], 'daten.namen.*' => ['nullable', 'string', 'max:200'],
                'neue_dateien' => ['nullable', 'array', 'max:20'], 'neue_dateien.*' => ['file', 'max:51200', 'mimes:'.implode(',', self::DOWNLOAD_ENDUNGEN)]],
            'tabelle' => $titel + ['daten.inhalt' => ['nullable', 'string', 'max:10000'], 'daten.kopfzeile' => ['nullable', 'boolean']],
            'karte' => $titel + ['daten.quelle' => ['required', Rule::in(['turniere', 'adresse'])], 'daten.name' => ['nullable', 'string', 'max:120'], 'daten.adresse' => ['nullable', 'string', 'max:300'],
                'daten.lat' => ['nullable', 'numeric', 'between:-90,90'], 'daten.lon' => ['nullable', 'numeric', 'between:-180,180']],
            'turniere' => $titel + ['daten.anzeige' => ['required', Rule::in(['kommende', 'beide', 'resultate'])], 'daten.band' => ['nullable', 'boolean']],
            'countdown' => $titel + ['daten.ziel' => ['required', Rule::in(['naechstes', 'datum'])], 'daten.datum' => ['nullable', 'date', 'required_if:daten.ziel,datum'], 'daten.zeit' => ['nullable', 'date_format:H:i'],
                'daten.unterzeile_art' => ['nullable', Rule::in(['auto', 'eigen', 'keine'])], 'daten.unterzeile' => ['nullable', 'string', 'max:200']],
            'sponsoren' => $titel + ['daten.anzeige' => ['required', Rule::in(['gross', 'band', 'gruppen'])]],
            'kacheln' => $titel + ['daten.kacheln' => ['nullable', 'array', 'max:4'], 'daten.kacheln.*.symbol' => ['nullable', Rule::in(array_keys(self::KACHEL_SYMBOLE))],
                'daten.kacheln.*.titel' => ['nullable', 'string', 'max:60', 'required_with:daten.kacheln.*.link'], 'daten.kacheln.*.link' => self::LINK, 'daten.kacheln.*.linktext' => ['nullable', 'string', 'max:40']],
            'kontakt' => $titel + ['daten.text' => ['nullable', 'string', 'max:40000'], 'daten.email' => ['nullable', 'email', 'max:150'], 'daten.telefon' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+ ()\/.-]+$/']],
            'spalten' => $titel + $bild + ['daten.text' => ['nullable', 'string', 'max:40000'], 'daten.bild_name' => ['nullable', 'string', 'max:120'], 'daten.bild_text' => ['nullable', 'string', 'max:300'], 'daten.bild_seite' => ['required', Rule::in(['links', 'rechts'])], 'daten.knopf_text' => ['nullable', 'string', 'max:40'], 'daten.knopf_link' => self::LINK],
            'hero' => $bild + ['daten.ueber' => ['nullable', 'string', 'max:60'], 'daten.titel' => ['nullable', 'string', 'max:120'], 'daten.text' => ['nullable', 'string', 'max:500'],
                'daten.knopf_text' => ['nullable', 'string', 'max:40'], 'daten.knopf_link' => self::LINK, 'daten.hoehe' => ['required', Rule::in(['normal', 'gross'])], 'daten.bildstil' => ['nullable', Rule::in(['rot', 'dunkel'])]],
            'team' => $titel + ['daten.spalten' => ['required', Rule::in([2, 3, 4, 5, 6, 7, 8])], 'daten.spalten_handy' => ['nullable', Rule::in([1, 2, 3])], 'daten.form' => ['required', Rule::in(['quadrat', 'hoch', 'rund'])], 'daten.gruppieren' => ['nullable', 'boolean'],
                'daten.personen' => ['nullable', 'array', 'max:60'], 'daten.personen.*.name' => ['nullable', 'string', 'max:80'], 'daten.personen.*.bereich' => ['nullable', 'string', 'max:60'], 'daten.personen.*.rolle' => ['nullable', 'string', 'max:80'],
                'daten.personen.*.text' => ['nullable', 'string', 'max:500'], 'daten.personen.*.email' => ['nullable', 'email', 'max:150'],
                'daten.personen.*.telefon' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+ ()\/.-]+$/'], 'daten.personen.*.bild' => ['nullable', 'string', 'max:200'],
                'daten.personen.*.bild_entfernen' => ['nullable', 'boolean'], 'personen_bild' => ['nullable', 'array'], 'personen_bild.*' => array_slice(WebseiteBild::REGELN, 1)],
            'faq' => $titel + ['daten.eintraege' => ['nullable', 'array', 'max:40'], 'daten.eintraege.*.frage' => ['nullable', 'string', 'max:200', 'required_with:daten.eintraege.*.antwort'], 'daten.eintraege.*.antwort' => ['nullable', 'string', 'max:30000']],
            'abstand' => ['daten.groesse' => ['required', Rule::in(['klein', 'mittel', 'gross'])], 'daten.linie' => ['nullable', 'boolean']],
            default => [],
        };
    }

    /**
     * Was der Server pro Speichern wirklich annimmt (PHP max_file_uploads, upload_max_filesize, post_max_size).
     *
     * @return array{anzahl: int, mb: int, total_mb: int}
     */
    public static function uploadGrenzen(): array
    {
        $mb = function (string $wert): int {
            $wert = trim($wert);
            $zahl = (float) $wert;

            return (int) floor(match (strtolower(substr($wert, -1))) { 'g' => $zahl * 1024, 'm' => $zahl, 'k' => $zahl / 1024, default => $zahl / 1048576 });
        };
        $datei = max(1, $mb((string) ini_get('upload_max_filesize')));
        $total = max(1, $mb((string) ini_get('post_max_size')));

        return ['anzahl' => max(1, min(40, (int) ini_get('max_file_uploads') ?: 20)), 'mb' => min($datei, $total, 50), 'total_mb' => $total];
    }

    /** Dateitypen, die direkt im Baustein Downloads hochgeladen werden duerfen. */
    public const DOWNLOAD_ENDUNGEN = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'txt', 'csv', 'zip'];

    public const MELDUNGEN = [
        'neue_dateien.*.mimes' => 'Erlaubt sind PDF, Bilder, Word, Excel, PowerPoint, Text und ZIP.',
        'neue_dateien.*.max' => 'Eine Datei ist grösser als 50 MB.',
        'neue_dateien.max' => 'Höchstens 20 Dateien auf einmal hochladen.',
        'bild.mimes' => 'Das Bild muss ein JPG-, PNG- oder WebP-Bild sein.',
        'neue_bilder.*.mimes' => 'Alle Bilder müssen JPG-, PNG- oder WebP-Bilder sein.',
        'neue_bilder.max' => 'Höchstens 40 Bilder auf einmal hochladen.',
        'daten.knoepfe.*.link.regex' => Textformat::LINK_FEHLER,
        'daten.knopf_link.regex' => Textformat::LINK_FEHLER,
        'daten.link.regex' => Textformat::LINK_FEHLER,
        'daten.eintraege.*.link.regex' => Textformat::LINK_FEHLER,
        'daten.kacheln.*.titel.required_with' => 'Jede Kachel mit Link braucht einen Titel.',
        'daten.kacheln.*.link.regex' => Textformat::LINK_FEHLER,
        'daten.knoepfe.*.text.required_with' => 'Jeder Knopf braucht einen Text.',
        'daten.knoepfe.*.link.required_with' => 'Jeder Knopf braucht einen Link.',
        'daten.eintraege.*.link.required_with' => 'Jeder Eintrag braucht einen Link.',
        'daten.eintraege.*.frage.required_with' => 'Zu jeder Antwort gehört eine Frage.',
        'daten.lat.between' => 'Breitengrad zwischen -90 und 90, z. B. 47.5821.',
        'daten.lon.between' => 'Längengrad zwischen -180 und 180, z. B. 9.2510.',
        'daten.email.email' => 'Bitte eine gültige E-Mail-Adresse eingeben.',
        'bild.uploaded' => 'Das Bild ist zu gross für den Server. Bitte ein kleineres wählen.',
        'neue_bilder.*.uploaded' => 'Ein Bild ist zu gross für den Server. Bitte kleinere wählen.',
        'neue_dateien.*.uploaded' => 'Eine Datei ist zu gross für den Server.',
        'daten.telefon.regex' => 'Die Telefonnummer darf nur Ziffern, Leerzeichen und + enthalten.',
        'daten.datum.required_if' => 'Bitte ein Datum wählen.',
        'daten.personen.*.email.email' => 'Bitte bei jeder Person eine gültige E-Mail-Adresse eingeben.',
        'daten.personen.*.telefon.regex' => 'Die Telefonnummer darf nur Ziffern, Leerzeichen und + enthalten.',
        'personen_bild.*.mimes' => 'Fotos müssen JPG-, PNG- oder WebP-Bilder sein.',
        'personen_bild.*.max' => 'Ein Foto ist grösser als 12 MB.',
        'personen_bild.*.uploaded' => 'Ein Foto ist zu gross für den Server.',
    ];

    /** Geprueftes Formular in die gespeicherten Daten eines Bausteins uebersetzen (inkl. Bilder). */
    public static function daten(WebseiteBlock $block, array $eingabe, Request $request): array
    {
        $alt = $block->daten ?? [];
        $d = array_replace(self::standard($block->typ), $alt);
        $neu = (array) ($eingabe['daten'] ?? []);
        $text = fn ($k) => trim((string) ($neu[$k] ?? ''));
        $bool = fn ($k) => filter_var($neu[$k] ?? false, FILTER_VALIDATE_BOOLEAN);

        foreach (['titel', 'ueber', 'text', 'alt', 'url', 'inhalt', 'name', 'adresse', 'email', 'telefon', 'knopf_text', 'knopf_link', 'link', 'datum', 'zeit', 'unterzeile', 'bild_name', 'bild_text'] as $k) {
            if (array_key_exists($k, $d)) {
                $d[$k] = $text($k);
            }
        }
        foreach (['gross', 'akzent', 'band', 'kopfzeile', 'linie', 'auto', 'gruppieren'] as $k) {
            if (array_key_exists($k, $d)) {
                $d[$k] = $bool($k);
            }
        }
        foreach (['breite', 'quelle', 'anzeige', 'ausrichtung', 'bild_seite', 'hoehe', 'groesse', 'ziel', 'unterzeile_art', 'form', 'karussell_bild', 'beschriftung', 'bildstil'] as $k) {
            if (array_key_exists($k, $d) && isset($neu[$k])) {
                $d[$k] = (string) $neu[$k];
            }
        }
        foreach (['lat', 'lon'] as $k) {
            if (array_key_exists($k, $d)) {
                $d[$k] = $text($k) === '' ? '' : (string) round((float) $text($k), 6);
            }
        }

        // Texte aus dem Editor: nur erlaubtes HTML speichern
        if (in_array($block->typ, ['titel', 'text', 'spalten', 'kontakt'], true)) {
            $d['text'] = self::formatText($d['text']);
        }

        if (isset(self::TEXTE[$block->typ]) && array_key_exists('texte', $neu)) {
            $eingegeben = (array) $neu['texte'];
            $d['texte'] = collect(self::TEXTE[$block->typ])->keys()
                ->mapWithKeys(fn ($k) => [$k => trim((string) ($eingegeben[$k] ?? ''))])
                ->filter(fn ($v) => $v !== '')->all();
        }

        switch ($block->typ) {
            case 'galerie':
                $d['spalten'] = (int) ($neu['spalten'] ?? 3);
                $d['spalten_handy'] = (int) ($neu['spalten_handy'] ?? 2);
                $bilder = [];
                foreach (array_values((array) ($alt['bilder'] ?? [])) as $i => $b) {
                    $f = (array) ($neu['bilder'][$i] ?? []);
                    if (filter_var($f['entfernen'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                        WebseiteBild::loeschen($b['pfad'] ?? null);

                        continue;
                    }
                    $bilder[] = ['pfad' => $b['pfad'], 'name' => array_key_exists('name', $f) ? trim((string) $f['name']) : ($b['name'] ?? ''), 'text' => array_key_exists('text', $f) ? trim((string) $f['text']) : ($b['text'] ?? ''), 'pos' => (int) ($f['pos'] ?? ($i + 1) * 10)];
                }
                usort($bilder, fn ($a, $b) => $a['pos'] <=> $b['pos']);
                foreach ((array) $request->file('neue_bilder', []) as $datei) {
                    if (count($bilder) >= 120) {
                        break;
                    }
                    $bilder[] = ['pfad' => WebseiteBild::speichern($datei), 'name' => '', 'text' => '', 'pos' => 0];
                }
                $d['bilder'] = array_map(fn ($b) => ['pfad' => $b['pfad'], 'name' => $b['name'], 'text' => $b['text']], $bilder);
                break;
            case 'knopf':
                $d['knoepfe'] = collect((array) ($neu['knoepfe'] ?? []))->map(fn ($k) => ['text' => trim((string) ($k['text'] ?? '')), 'link' => trim((string) ($k['link'] ?? '')), 'stil' => in_array($k['stil'] ?? '', ['rot', 'nacht', 'rahmen'], true) ? $k['stil'] : 'rot'])
                    ->filter(fn ($k) => $k['text'] !== '' && $k['link'] !== '')->take(4)->values()->all();
                break;
            case 'kacheln':
                $d['kacheln'] = collect((array) ($neu['kacheln'] ?? []))->map(fn ($e) => [
                    'symbol' => isset(self::KACHEL_SYMBOLE[$e['symbol'] ?? '']) ? $e['symbol'] : 'info',
                    'titel' => trim((string) ($e['titel'] ?? '')), 'link' => trim((string) ($e['link'] ?? '')), 'linktext' => trim((string) ($e['linktext'] ?? '')),
                ])->filter(fn ($e) => $e['titel'] !== '')->take(4)->values()->all();
                break;
            case 'links':
                $d['eintraege'] = collect((array) ($neu['eintraege'] ?? []))->map(fn ($e) => ['text' => trim((string) ($e['text'] ?? '')), 'link' => trim((string) ($e['link'] ?? '')), 'info' => trim((string) ($e['info'] ?? ''))])
                    ->filter(fn ($e) => $e['link'] !== '')->map(fn ($e) => $e + ['text' => ''])->map(fn ($e) => ['text' => $e['text'] !== '' ? $e['text'] : $e['link'], 'link' => $e['link'], 'info' => $e['info']])
                    ->take(30)->values()->all();
                break;
            case 'downloads':
                // Reihenfolge wie im Formular, nur Dateien (keine Links), keine doppelten
                $ids = array_values(array_unique(array_map('intval', (array) ($neu['dokumente'] ?? []))));
                $gueltig = Dokument::whereIn('id', $ids)->where('typ', 'datei')->pluck('id')->map(fn ($i) => (int) $i)->all();
                $ids = array_values(array_filter($ids, fn ($i) => in_array($i, $gueltig, true)));
                // Neue Dateien landen in der Dateiablage unter Allgemein / Webseite und kommen ans Ende der Liste
                $neueDateien = (array) $request->file('neue_dateien', []);
                if ($neueDateien) {
                    $ordner = \App\Models\Ordner::firstOrCreate(['ressort_id' => null, 'name' => 'Webseite']);
                    foreach ($neueDateien as $datei) {
                        $name = $datei->getClientOriginalName();
                        $ids[] = Dokument::create([
                            'ressort_id' => null, 'ordner_id' => $ordner->id, 'user_id' => $request->user()?->id,
                            'titel' => \App\Support\Dateiname::titel($name), 'typ' => 'datei',
                            'pfad' => $datei->store('dokumente/allgemein', 'local'), 'original_name' => $name,
                            'groesse' => $datei->getSize(), 'mime' => $datei->getMimeType(),
                        ])->id;
                    }
                }
                $d['dokumente'] = $ids;
                $namen = (array) ($neu['namen'] ?? []);
                $d['namen'] = collect($ids)->mapWithKeys(fn ($i) => [(string) $i => trim((string) ($namen[$i] ?? $namen[(string) $i] ?? ''))])->filter()->all();
                break;
            case 'team':
                $d['spalten'] = (int) ($neu['spalten'] ?? 4);
                $d['spalten_handy'] = (int) ($neu['spalten_handy'] ?? 2);
                $alteBilder = collect((array) ($alt['personen'] ?? []))->pluck('bild')->filter()->values()->all();
                $personen = [];
                foreach ((array) ($neu['personen'] ?? []) as $i => $p) {
                    $bild = in_array($p['bild'] ?? null, $alteBilder, true) ? $p['bild'] : null; // nur eigene, bestehende Bilder
                    if (filter_var($p['bild_entfernen'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                        $bild = null;
                    }
                    if ($datei = $request->file('personen_bild.'.$i)) {
                        $bild = WebseiteBild::speichern($datei);
                    }
                    $person = ['name' => trim((string) ($p['name'] ?? '')), 'bereich' => trim((string) ($p['bereich'] ?? '')), 'rolle' => trim((string) ($p['rolle'] ?? '')), 'text' => trim((string) ($p['text'] ?? '')),
                        'email' => trim((string) ($p['email'] ?? '')), 'telefon' => trim((string) ($p['telefon'] ?? '')), 'bild' => $bild];
                    if ($person['name'] !== '' || $person['rolle'] !== '' || $bild) {
                        $personen[] = $person;
                    }
                }
                $d['personen'] = array_slice($personen, 0, 60);
                // Nicht mehr gebrauchte Fotos loeschen
                $genutzt = collect($d['personen'])->pluck('bild')->filter()->all();
                foreach (array_diff($alteBilder, $genutzt) as $weg) {
                    WebseiteBild::loeschen($weg);
                }
                break;
            case 'faq':
                $d['eintraege'] = collect((array) ($neu['eintraege'] ?? []))->map(fn ($e) => ['frage' => trim((string) ($e['frage'] ?? '')), 'antwort' => self::formatText((string) ($e['antwort'] ?? ''))])
                    ->filter(fn ($e) => $e['frage'] !== '')->take(40)->values()->all();
                break;
            case 'video':
                $d['url'] = $text('url');
                break;
        }

        // Einzelbild (Bild, Zwei Spalten, Banner)
        if (array_key_exists('bild', $d)) {
            if ($request->boolean('bild_entfernen')) {
                WebseiteBild::loeschen($d['bild']);
                $d['bild'] = null;
            }
            if ($request->hasFile('bild')) {
                $vorher = $d['bild'];
                $d['bild'] = WebseiteBild::speichern($request->file('bild'));
                WebseiteBild::loeschen($vorher);
            }
        }

        return $d;
    }

    /**
     * YouTube- oder Vimeo-Link erkennen. Gibt nur die ID und eine Einbettung auf festen Hosts zurueck.
     *
     * @return array{anbieter: string, id: string, embed: string}|null
     */
    public static function video(string $url): ?array
    {
        $url = trim($url);
        if ($url !== '' && ! preg_match('#^[a-z]+://#i', $url)) {
            $url = 'https://'.$url;
        }
        if (! preg_match('#^https?://#i', $url)) {
            return null;
        }
        $teile = parse_url($url);
        $host = strtolower($teile['host'] ?? '');
        $pfad = $teile['path'] ?? '';
        parse_str($teile['query'] ?? '', $query);

        $id = null;
        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
            if ($pfad === '/watch') {
                $id = $query['v'] ?? null;
            } elseif (preg_match('#^/(embed|shorts|live|v)/([^/?]+)#', $pfad, $m)) {
                $id = $m[2];
            }
        } elseif ($host === 'youtu.be') {
            $id = ltrim($pfad, '/');
        }
        if ($id !== null) {
            return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id)
                ? ['anbieter' => 'YouTube', 'id' => $id, 'embed' => 'https://www.youtube-nocookie.com/embed/'.$id.'?rel=0']
                : null;
        }
        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true) && preg_match('#^/(?:video/|channels/[^/]+/|groups/[^/]+/videos/|showcase/\d+/video/)?(\d{5,12})(?:/|$)#', $pfad, $m)) {
            return ['anbieter' => 'Vimeo', 'id' => $m[1], 'embed' => 'https://player.vimeo.com/video/'.$m[1].'?dnt=1'];
        }

        return null;
    }

    /** Tabelle aus Zeilen, Spalten mit | getrennt. */
    public static function tabelle(string $inhalt): array
    {
        $zeilen = collect(preg_split('/\R/u', trim($inhalt)))->map(fn ($z) => trim($z))->filter(fn ($z) => $z !== '')->take(80)
            // Spalten mit | oder Tabulator (aus Excel oder Word kopiert)
            ->map(fn ($z) => array_slice(array_map('trim', str_contains($z, "\t") && ! str_contains($z, '|') ? explode("\t", $z) : explode('|', trim($z, '| '))), 0, 8))->values();
        $spalten = (int) $zeilen->map(fn ($z) => count($z))->max();

        return $zeilen->map(fn ($z) => array_pad($z, $spalten, ''))->all();
    }

    /** Freigegebene Turniere, einmal pro Anfrage geladen. */
    public static function turniere(): Collection
    {
        return self::merken('turniere', fn () => Ausgabe::aufWebseite()->with(['turnier', 'halle', 'verknuepfungen'])->orderBy('datum_von')->get());
    }

    public static function kommende(): Collection
    {
        return self::turniere()->reject(fn (Ausgabe $a) => $a->istVorbei())->values();
    }

    public static function vergangene(): Collection
    {
        return self::turniere()->filter(fn (Ausgabe $a) => $a->istVorbei())->sortByDesc('datum_von')->take(6)->values();
    }

    public static function sponsoren(): Collection
    {
        return self::merken('sponsoren', fn () => Sponsor::reihenfolge()->get());
    }

    /** Pro Anfrage einmal laden (nicht ueber Anfragen hinweg). */
    protected static function merken(string $schluessel, Closure $laden): mixed
    {
        $attr = request()->attributes;
        if (! $attr->has('webseite.'.$schluessel)) {
            $attr->set('webseite.'.$schluessel, $laden());
        }

        return $attr->get('webseite.'.$schluessel);
    }

    /** Dateien eines Download-Bausteins. */
    public static function downloads(WebseiteBlock $b): Collection
    {
        $q = Dokument::where('typ', 'datei');
        if ($b->wert('quelle') === 'freigegeben') {
            return $q->where('oeffentlich', true)->orderBy('titel')->get();
        }
        $ids = (array) $b->wert('dokumente', []);

        return $q->whereIn('id', $ids)->get()->sortBy(fn ($d) => array_search($d->id, $ids))->values();
    }

    /** Ist eine Datei in einem sichtbaren Download-Baustein einer sichtbaren Seite ausgewaehlt? */
    /**
     * Wo steht eine Datei in einem Downloads-Baustein (eigene Auswahl)? Dokument-ID => Seitennamen.
     *
     * @return array<int, list<string>>
     */
    public static function downloadVerwendung(): array
    {
        $aus = [];
        foreach (WebseiteBlock::where('typ', 'downloads')->get() as $b) {
            if ($b->wert('quelle') !== 'auswahl') {
                continue;
            }
            foreach ((array) $b->wert('dokumente', []) as $id) {
                $aus[(int) $id][] = Webseite::seitenName($b->seite).($b->sichtbar ? '' : ' (versteckt)');
            }
        }

        return array_map(fn ($l) => array_values(array_unique($l)), $aus);
    }

    public static function dateiFreigegeben(Dokument $d): bool
    {
        return WebseiteBlock::where('typ', 'downloads')->where('sichtbar', true)->get()
            ->contains(fn (WebseiteBlock $b) => in_array($d->id, array_map('intval', (array) $b->wert('dokumente', [])), true)
                && $b->wert('quelle') === 'auswahl' && Webseite::seiteSichtbar($b->seite));
    }

    /** Zielzeit des Countdowns als ISO-Zeit, oder null. */
    public static function countdownZiel(WebseiteBlock $b): ?\Illuminate\Support\Carbon
    {
        if ($b->wert('ziel') === 'datum') {
            $datum = $b->wert('datum');
            if (! $datum) {
                return null;
            }
            $ziel = \Illuminate\Support\Carbon::parse($datum.' '.($b->wert('zeit') ?: '00:00'), config('app.timezone'));
        } else {
            $a = self::kommende()->first(fn (Ausgabe $a) => $a->datum_von->isFuture() || $a->datum_von->isToday());
            if (! $a) {
                return null;
            }
            $ziel = $a->datum_von->copy()->setTimeFromTimeString($b->wert('zeit') ?: '00:00');
        }

        return $ziel->isFuture() ? $ziel : null;
    }

    /**
     * Koordinaten zu einer Adresse ueber OpenStreetMap (Nominatim). Treffer werden fuer immer gemerkt,
     * Fehlschlaege einen Tag, damit die Seite nicht bei jedem Aufruf wartet.
     *
     * @return array{lat: float, lon: float}|null
     */
    public static function koordinaten(string $suche): ?array
    {
        $suche = trim(preg_replace('/\s+/u', ' ', $suche));
        if ($suche === '' || ! config('services.karte.suche', true)) {
            return null;
        }
        $schluessel = 'karte:'.md5(mb_strtolower($suche));
        if (\Illuminate\Support\Facades\Cache::has($schluessel)) {
            return \Illuminate\Support\Facades\Cache::get($schluessel) ?: null;
        }
        $treffer = rescue(function () use ($suche) {
            $antwort = \Illuminate\Support\Facades\Http::timeout(4)->withHeaders(['User-Agent' => 'Raiffeisen-Hallencup-Webseite'])
                ->get('https://nominatim.openstreetmap.org/search', ['format' => 'json', 'limit' => 1, 'countrycodes' => 'ch,de,at,li', 'q' => $suche]);
            $e = $antwort->successful() ? ($antwort->json()[0] ?? null) : null;

            return $e && is_numeric($e['lat'] ?? null) && is_numeric($e['lon'] ?? null) ? ['lat' => round((float) $e['lat'], 6), 'lon' => round((float) $e['lon'], 6)] : null;
        }, null, false);
        if ($treffer) {
            \Illuminate\Support\Facades\Cache::forever($schluessel, $treffer);
        } else {
            \Illuminate\Support\Facades\Cache::put($schluessel, false, now()->addDay());
        }

        return $treffer;
    }

    /** Turnier, das gerade laeuft (heute zwischen erstem und letztem Turniertag), fuer den Countdown. */
    public static function laufendesTurnier(WebseiteBlock $b): ?Ausgabe
    {
        if ($b->wert('ziel') === 'datum') {
            return null;
        }
        $heute = now()->startOfDay();

        return self::kommende()->first(fn (Ausgabe $a) => $a->datum_von->copy()->startOfDay()->lte($heute) && ($a->datum_bis ?? $a->datum_von)->copy()->startOfDay()->gte($heute));
    }

    /** Klassen der Flaeche je Hintergrund. */
    public static function flaeche(string $hintergrund): string
    {
        return match ($hintergrund) {
            'weiss' => 'flaeche flaeche-weiss bg-kreide p-5 sm:p-8',
            'nacht' => 'flaeche flaeche-nacht bg-nacht text-white p-5 sm:p-8',
            'rot' => 'flaeche flaeche-rot bg-rot text-white p-5 sm:p-8',
            default => '',
        };
    }

    /** Kurzer Text fuer die Liste im Editor, damit man Bausteine wiedererkennt. */
    public static function zusammenfassung(WebseiteBlock $b): string
    {
        $t = fn ($k) => trim((string) $b->wert($k));
        $s = match ($b->typ) {
            'titel' => $t('titel') ?: 'Name der Seite',
            'text' => $t('titel') ?: Textformat::nurText($t('text')),
            'bild' => $b->wert('bild') ? ($t('name') ?: $t('text') ?: 'Bild') : 'Noch kein Bild',
            'galerie' => count((array) $b->wert('bilder', [])).' Bilder, '.(['raster' => 'Raster', 'mosaik' => 'Mosaik', 'karussell' => 'Karussell'][$b->wert('anzeige', 'raster')] ?? 'Raster'),
            'video' => ($v = self::video($t('url'))) ? $v['anbieter'].' '.$v['id'] : 'Noch kein Video',
            'knopf' => collect((array) $b->wert('knoepfe', []))->pluck('text')->implode(', ') ?: 'Noch keine Knöpfe',
            'links' => ($n = count((array) $b->wert('eintraege', []))) ? $n.' '.($n === 1 ? 'Link' : 'Links').': '.collect((array) $b->wert('eintraege', []))->pluck('text')->implode(', ') : 'Noch keine Links',
            'downloads' => $b->wert('quelle') === 'freigegeben' ? 'Alle freigegebenen Dateien' : count((array) $b->wert('dokumente', [])).' Dateien',
            'tabelle' => count(self::tabelle($t('inhalt'))).' Zeilen',
            'karte' => $b->wert('quelle') === 'turniere' ? 'Hallen der kommenden Turniere' : ($t('name') ?: $t('adresse')),
            'turniere' => ['kommende' => 'Kommende Turniere', 'beide' => 'Kommende und Resultate', 'resultate' => 'Resultate'][$b->wert('anzeige')] ?? '',
            'countdown' => $b->wert('ziel') === 'datum' ? (string) $t('datum') : 'Bis zum nächsten Turnier',
            'sponsoren' => ['gross' => 'Hauptsponsor gross, weitere im Raster', 'gruppen' => 'Nach Gruppen wie fcmuensterlingen.ch'][$b->wert('anzeige')] ?? 'Logo-Band',
            'kacheln' => collect((array) $b->wert('kacheln', []))->pluck('titel')->implode(', ') ?: 'Noch keine Kacheln',
            'kontakt' => $t('email') ?: Textformat::nurText($t('text')),
            'spalten', 'hero' => $t('titel') ?: Textformat::nurText($t('text')),
            'team' => ($n = count((array) $b->wert('personen', []))) ? $n.' '.($n === 1 ? 'Person' : 'Personen').': '.collect((array) $b->wert('personen', []))->pluck('name')->filter()->implode(', ') : 'Noch keine Personen',
            'faq' => count((array) $b->wert('eintraege', [])).' Fragen',
            'abstand' => ucfirst((string) $b->wert('groesse')).($b->wert('linie') ? ' mit Linie' : ''),
            default => '',
        };

        return \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', (string) $s), 70);
    }
}
