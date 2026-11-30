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
