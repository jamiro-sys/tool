<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Einfache Formatierung fuer Texte der Webseite. Alles wird zuerst maskiert, erlaubt sind nur:
 *   ## Zwischentitel
 *   - Aufzaehlung
 *   [Linktext](https://...)   Link im Text (nur https, http, mailto)
 *   > [Knopftext](https://...) Knopf in eigener Zeile
 * Leere Zeile = neuer Absatz.
 */
class Textformat
{
    /** Erlaubte Links: https/http, mailto oder eine Seite dieser Webseite (auch mit #Anker oder ?Parameter), nie //andere-seite. */
    public const LINK_MUSTER = '#^(https?://[^\s<>"]+|mailto:[^\s<>"@]+@[^\s<>"]+|/(?!/)[a-z0-9/_\-.~%?=&\#]*)$#iu';

    public const LINK_FEHLER = 'Der Link muss mit https:// oder http:// beginnen, mit mailto: oder mit einer Seite dieser Webseite wie /infos.';

    public const HILFE = '## Zwischentitel | - Aufzählung | [Text](https://link.ch) | > [Knopf](https://link.ch) | leere Zeile = neuer Absatz';

    public static function html(?string $text): HtmlString
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim((string) $text));
        if ($text === '') {
            return new HtmlString('');
        }
        $html = [];
        $absatz = [];
        $liste = [];
        $schliessen = function () use (&$html, &$absatz, &$liste) {
            if ($absatz) {
                $html[] = '<p>'.implode('<br>', $absatz).'</p>';
                $absatz = [];
            }
            if ($liste) {
                $html[] = '<ul>'.implode('', array_map(fn ($l) => '<li>'.$l.'</li>', $liste)).'</ul>';
                $liste = [];
            }
        };

        foreach (explode("\n", $text) as $zeile) {
            $zeile = rtrim($zeile);
            if (trim($zeile) === '') {
                $schliessen();
            } elseif (preg_match('/^##\s+(.+)$/u', $zeile, $m)) {
                $schliessen();
                $html[] = '<h3>'.e($m[1]).'</h3>';
            } elseif (preg_match('/^>\s*\[([^\]]+)\]\(((?:[^()\s]|\([^()\s]*\))+)\)\s*$/u', $zeile, $m) && self::erlaubt($m[2])) {
                $schliessen();
                $html[] = '<p><a href="'.e($m[2]).'" class="knopf-rot"'.self::extern($m[2]).'>'.e($m[1]).'</a></p>';
            } elseif (preg_match('/^[-*]\s+(.+)$/u', $zeile, $m)) {
                if ($absatz) {
                    $html[] = '<p>'.implode('<br>', $absatz).'</p>';
                    $absatz = [];
                }
                $liste[] = self::zeile($m[1]);
            } else {
                if ($liste) {
                    $schliessen();
                }
                $absatz[] = self::zeile($zeile);
            }
        }
        $schliessen();

        return new HtmlString(implode("\n", $html));
    }

    /** Eine Zeile maskieren und Links [Text](url) erlauben. */
    protected static function zeile(string $zeile): string
    {
        $teile = preg_split('/(\[[^\]]+\]\((?:[^()\s]|\([^()\s]*\))+\))/u', $zeile, -1, PREG_SPLIT_DELIM_CAPTURE);
        $aus = '';
        foreach ($teile as $teil) {
            if (preg_match('/^\[([^\]]+)\]\(((?:[^()\s]|\([^()\s]*\))+)\)$/u', $teil, $m) && self::erlaubt($m[2])) {
                $aus .= '<a href="'.e($m[2]).'"'.self::extern($m[2]).'>'.e($m[1]).'</a>';
            } else {
                $aus .= e($teil);
            }
        }

        return $aus;
    }

    protected static function erlaubt(string $url): bool
    {
        return (bool) preg_match(self::LINK_MUSTER, $url);
    }

    protected static function extern(string $url): string
    {
        return preg_match('#^https?://#i', $url) ? ' target="_blank" rel="noopener"' : '';
    }
}
