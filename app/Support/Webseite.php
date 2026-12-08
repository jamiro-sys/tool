<?php

namespace App\Support;

use App\Models\Einstellung;
use App\Models\WebseiteSeite;
use Illuminate\Support\Collection;

/** Texte, Reiter, Titelbild und Ankuendigung der oeffentlichen Turnierwebseite (gepflegt unter Admin > Webseite). */
class Webseite
{
    public const TEXTE = [
        'begruessung' => ['Begrüssung', 'Steht auf der Startseite über den Turnieren.'],
        'anfahrt' => ['Anfahrt und Parkieren', 'Unter Infos. Die Adresse der Halle kommt automatisch aus dem Turnier.'],
        'festwirtschaft' => ['Festwirtschaft', 'Unter Infos, z. B. Öffnungszeiten und Angebot.'],
        'allgemein' => ['Allgemeine Infos', 'Unter Infos, z. B. Garderoben, Eintritt, Hallenschuhe.'],
        'kontakt' => ['Kontakt', 'Unter Kontakt, z. B. Ansprechpersonen im OK.'],
    ];

    /** Feste Reiter: Schluessel => [Route, Standardname, Standardposition]. */
    public const FESTE_REITER = [
        'start' => ['webseite.start', 'Turniere', 10],
        'spielplan' => ['webseite.spielplan', 'Spielplan', 20],
        'infos' => ['webseite.infos', 'Infos', 30],
        'sponsoren' => ['webseite.sponsoren', 'Sponsoren', 40],
        'kontakt' => ['webseite.kontakt', 'Kontakt', 50],
    ];

    /** Weitere feste Seiten ohne Reiter, verlinkt in der Fusszeile. */
    public const RECHTLICHES = [
        'impressum' => ['webseite.impressum', 'Impressum'],
        'datenschutz' => ['webseite.datenschutz', 'Datenschutz'],
    ];

    /** Soziale Netzwerke in der Fusszeile: Schluessel => [Name, erlaubte Hosts]. */
    public const SOCIAL = [
        'instagram' => ['Instagram', ['instagram.com']],
        'facebook' => ['Facebook', ['facebook.com', 'fb.com']],
        'youtube' => ['YouTube', ['youtube.com', 'youtu.be']],
        'tiktok' => ['TikTok', ['tiktok.com']],
        'website' => ['Webseite', []],
    ];

    public const KOPF_STANDARD = ['zeile1' => 'RAIFFEISEN', 'zeile2' => 'HALLENCUP', 'zeile3' => 'FC MÜNSTERLINGEN', 'fuss' => 'Raiffeisen-Hallencup | FC Münsterlingen'];

    /** Aussehen des Kopfs: wie fcmuensterlingen.ch (weiss, Menue rechts) oder Kopfzeile «Anstoss» (rot). */
    public const KOPF_STILE = ['verein' => 'Wie fcmuensterlingen.ch (weiss, Menü rechts)', 'anstoss' => 'Kopfzeile «Anstoss» (rot, Menü darunter)'];

    /** Kopf- und Fusszeile mit Standardwerten. Kontakt und E-Mail im Fuss bleiben leer, bis das OK sie eintraegt. */
    public static function kopf(): array
    {
        $g = (array) Einstellung::wertSicher('webseite.kopf', []);
        $kopf = collect(self::KOPF_STANDARD)->map(fn ($std, $k) => trim((string) ($g[$k] ?? '')) ?: $std)->all();
        $kopf['stil'] = isset(self::KOPF_STILE[$g['stil'] ?? '']) ? $g['stil'] : 'verein';
        $kopf['kontakt'] = trim((string) ($g['kontakt'] ?? ''));
        $kopf['email'] = trim((string) ($g['email'] ?? ''));

        return $kopf;
    }

    /** @return array<string, string> nur ausgefuellte Links */
    public static function social(): array
    {
        $g = (array) Einstellung::wertSicher('webseite.social', []);

        return collect(self::SOCIAL)->map(fn ($v, $k) => trim((string) ($g[$k] ?? '')))->filter(fn ($u) => preg_match('#^https?://#i', $u))->all();
    }

    /** Alle Seiten mit Bausteinen: feste Seiten, Rechtliches und eigene Seiten. */
    public static function seiten(): Collection
    {
        $fest = self::festeReiter()->sortBy('sortierung')->map(fn ($r) => [
            'schluessel' => $r['schluessel'], 'name' => $r['name'], 'art' => 'Fester Reiter', 'url' => route($r['route']), 'sichtbar' => $r['sichtbar'],
            'editor' => route('admin.webseite.editor', $r['schluessel']), 'seite' => null,
        ])->values();
        $eigene = WebseiteSeite::orderBy('sortierung')->orderBy('titel')->get()->map(fn ($s) => [
            'schluessel' => 'seite-'.$s->id, 'name' => $s->titel, 'art' => 'Eigene Seite', 'url' => route('webseite.seite', $s->slug), 'sichtbar' => $s->sichtbar,
            'editor' => route('admin.webseite.seite.bearbeiten', $s), 'seite' => $s,
        ]);
        $recht = collect(self::RECHTLICHES)->map(fn ($v, $k) => [
            'schluessel' => $k, 'name' => $v[1], 'art' => 'Fusszeile', 'url' => route($v[0]), 'sichtbar' => true,
            'editor' => route('admin.webseite.editor', $k), 'seite' => null,
        ])->values();

        return $fest->concat($eigene)->concat($recht)->values();
    }

    /** Oeffentliche Adresse einer Seite (fest, eigene oder Rechtliches). */
    public static function seitenUrl(string $schluessel): string
    {
        return (string) (self::seiten()->firstWhere('schluessel', $schluessel)['url'] ?? route('webseite.start'));
    }

    /** Gibt es diese Seite (fest oder eigene)? */
    public static function seiteGibtEs(string $schluessel): bool
    {
        if (isset(self::FESTE_REITER[$schluessel]) || isset(self::RECHTLICHES[$schluessel])) {
            return true;
        }

        return preg_match('/^seite-(\d+)$/', $schluessel, $m) && WebseiteSeite::whereKey($m[1])->exists();
    }

    public static function seiteSichtbar(string $schluessel): bool
    {
        if (isset(self::RECHTLICHES[$schluessel]) || $schluessel === 'start') {
            return true;
        }
        if (isset(self::FESTE_REITER[$schluessel])) {
            return (bool) (self::festeReiter()[$schluessel]['sichtbar'] ?? true);
        }

        return preg_match('/^seite-(\d+)$/', $schluessel, $m) && WebseiteSeite::whereKey($m[1])->where('sichtbar', true)->exists();
    }

    public static function seitenName(string $schluessel): string
    {
        if (isset(self::RECHTLICHES[$schluessel])) {
            return self::RECHTLICHES[$schluessel][1];
        }
        if (preg_match('/^seite-(\d+)$/', $schluessel, $m)) {
            return (string) WebseiteSeite::whereKey($m[1])->value('titel');
        }

        return self::name($schluessel);
    }

    /** SEO-Angaben einer Seite. */
    public static function meta(string $schluessel): array
    {
        $alle = (array) Einstellung::wertSicher('webseite.meta', []);
        $g = (array) ($alle[$schluessel] ?? []);

        return ['seo_titel' => trim((string) ($g['seo_titel'] ?? '')), 'seo_beschreibung' => trim((string) ($g['seo_beschreibung'] ?? ''))];
    }

    /** Rechtliche Seiten mit Inhalt, fuer die Fusszeile. */
    /** Hat ein Baustein Inhalt fuer Besucher? Seitentitel und Abstand allein zaehlen nicht. */
    public static function hatInhalt(\App\Models\WebseiteBlock $b): bool
    {
        if (in_array($b->typ, ['titel', 'abstand'], true)) {
            return false;
        }

        return trim(strip_tags(view('webseite.bausteine.'.$b->typ, ['b' => $b, 'name' => '', 'erster' => false])->render(), '<img><iframe><a>')) !== '';
    }

    public static function rechtlicheLinks(): array
    {
        $mitInhalt = rescue(fn () => \App\Models\WebseiteBlock::whereIn('seite', array_keys(self::RECHTLICHES))->where('sichtbar', true)->get()
            ->filter(fn ($b) => self::hatInhalt($b))->pluck('seite')->unique()->values()->all(), [], false);

        return collect(self::RECHTLICHES)->filter(fn ($v, $k) => in_array($k, $mitInhalt, true))->map(fn ($v) => ['name' => $v[1], 'url' => route($v[0])])->values()->all();
    }

    public static function text(string $schluessel): string
    {
        return trim((string) Einstellung::wertSicher('webseite.'.$schluessel, ''));
    }

    public static function email(): string
    {
        return trim((string) Einstellung::wertSicher('webseite.email', ''));
    }

    /** Einstellungen der festen Reiter (Name, sichtbar, Position), mit Standardwerten ergaenzt. */
    public static function festeReiter(): Collection
    {
        $gespeichert = (array) Einstellung::wertSicher('webseite.reiter', []);

        return collect(self::FESTE_REITER)->map(function ($std, $k) use ($gespeichert) {
            $g = (array) ($gespeichert[$k] ?? []);

            return [
                'schluessel' => $k,
                'route' => $std[0],
                'standard' => $std[1],
                'name' => trim((string) ($g['name'] ?? '')) ?: $std[1],
                // Die Startseite ist immer sichtbar
                'sichtbar' => $k === 'start' ? true : (bool) ($g['sichtbar'] ?? true),
                'sortierung' => (int) ($g['sortierung'] ?? $std[2]),
            ];
        });
    }

    public static function name(string $schluessel): string
    {
        return self::festeReiter()[$schluessel]['name'] ?? (self::FESTE_REITER[$schluessel][1] ?? $schluessel);
    }

    /**
     * Reiter in der Kopfzeile: feste und eigene Seiten, nach Position sortiert.
     *
     * @return Collection<int, array{name: string, url: string, aktiv: bool}>
     */
    public static function reiter(): Collection
    {
        $fest = self::festeReiter()->filter(fn ($r) => $r['sichtbar'])->map(fn ($r) => [
            'name' => $r['name'], 'url' => route($r['route']), 'aktiv' => request()->routeIs($r['route']), 'sortierung' => $r['sortierung'],
        ]);
        $seiten = rescue(fn () => WebseiteSeite::where('sichtbar', true)->get(), collect(), false)->map(fn ($s) => [
            'name' => $s->titel, 'url' => route('webseite.seite', $s->slug), 'aktiv' => request()->route('slug') === $s->slug, 'sortierung' => $s->sortierung,
        ]);

        return $fest->values()->concat($seiten)->sortBy('sortierung')->values();
    }

    /** @return array{aktiv: bool, text: string, link: string, linktext: string} */
    public static function ankuendigung(): array
    {
        $a = (array) Einstellung::wertSicher('webseite.ankuendigung', []);

        return [
            'aktiv' => (bool) ($a['aktiv'] ?? false),
            'text' => trim((string) ($a['text'] ?? '')),
            'link' => trim((string) ($a['link'] ?? '')),
            'linktext' => trim((string) ($a['linktext'] ?? '')),
        ];
    }

    public static function titelbild(): ?string
    {
        return Einstellung::wertSicher('webseite.titelbild') ?: null;
    }
}
