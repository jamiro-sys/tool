<?php

namespace App\Support;

use App\Models\Einstellung;

/** Texte der oeffentlichen Turnierwebseite (gepflegt unter Admin > Webseite). */
class Webseite
{
    public const TEXTE = [
        'begruessung' => ['Begrüssung', 'Steht auf der Startseite über den Turnieren.'],
        'anfahrt' => ['Anfahrt und Parkieren', 'Unter Infos. Die Adresse der Halle kommt automatisch aus dem Turnier.'],
        'festwirtschaft' => ['Festwirtschaft', 'Unter Infos, z. B. Öffnungszeiten und Angebot.'],
        'allgemein' => ['Allgemeine Infos', 'Unter Infos, z. B. Garderoben, Eintritt, Hallenschuhe.'],
        'kontakt' => ['Kontakt', 'Unter Kontakt, z. B. Ansprechpersonen im OK.'],
    ];

    public static function text(string $schluessel): string
    {
        return trim((string) Einstellung::wertSicher('webseite.'.$schluessel, ''));
    }

    public static function email(): string
    {
        return trim((string) Einstellung::wertSicher('webseite.email', ''));
    }
}
