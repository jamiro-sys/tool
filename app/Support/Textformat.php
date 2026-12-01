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

    public const LINK_FEHLER = 'Bitte eine Webadresse (z. B. www.verein.ch), eine E-Mail-Adresse oder eine Seite dieser Webseite wie /infos angeben.';

    public const HILFE = '## Zwischentitel | - Aufzählung | [Text](https://link.ch) | > [Knopf](https://link.ch) | leere Zeile = neuer Absatz';

    /** Erlaubte Tags im Editor-HTML. Alles andere wird entfernt (Inhalt bleibt, ausser bei gefaehrlichen Tags). */
    protected const TAGS = ['p', 'br', 'h2', 'h3', 'h4', 'strong', 'em', 'u', 's', 'a', 'ul', 'ol', 'li', 'span', 'mark', 'blockquote', 'hr',
        'table', 'thead', 'tbody', 'tr', 'th', 'td'];

    /** Tags, die samt Inhalt wegfallen. */
    protected const WEG = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'form', 'input', 'button', 'textarea', 'select',
        'noscript', 'head', 'title', 'meta', 'link', 'img', 'video', 'audio', 'canvas', 'frame', 'frameset', 'base', 'applet', 'picture', 'source',
        'colgroup', 'col', 'xml', 'o:p'];

    /** Umbenennen statt entfernen. */
    protected const UMBENENNEN = ['b' => 'strong', 'i' => 'em', 'h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'strike' => 's', 'del' => 's', 'ins' => 'u', 'div' => 'p'];

    public const KNOEPFE = ['knopf-rot', 'knopf-nacht', 'knopf-rahmen'];

    /**
     * Links so annehmen, wie Leute sie tippen: "www.verein.ch" und "verein.ch/x" bekommen https://,
     * eine E-Mail-Adresse wird mailto:. Alles andere bleibt und wird danach mit LINK_MUSTER geprueft.
     */
    public static function linkNormalisieren(?string $link): string
    {
        $link = trim((string) $link);
        if ($link === '' || preg_match('#^(https?://|mailto:|/)#i', $link)) {
            return $link;
        }
        if (preg_match('/^[^\s@\/]+@[^\s@\/]+\.[a-z]{2,}$/i', $link)) {
            return 'mailto:'.$link;
        }
        if (preg_match('#^(www\.)?[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}(:\d+)?([/?\#]\S*)?$#i', $link)) {
            return 'https://'.$link;
        }

        return $link;
    }

    /** Stammt der Text aus dem Editor (HTML) statt aus den alten Kurzzeichen? */
    public static function istHtml(?string $text): bool
    {
        return (bool) preg_match('/^\s*<(p|h[1-6]|ul|ol|blockquote|hr|div|span|strong|em)[\s>\/]/i', (string) $text);
    }

    /** HTML fuer den Editor: Editor-Texte bereinigt, alte Texte mit Kurzzeichen umgewandelt. */
    public static function fuerEditor(?string $text): string
    {
        return self::istHtml($text) ? self::bereinigen((string) $text) : (string) self::html($text);
    }

    /** Nur der lesbare Text, z. B. fuer Zusammenfassungen. */
    public static function nurText(?string $text): string
    {
        $text = (string) $text;
        if (self::istHtml($text)) {
            $text = html_entity_decode(strip_tags(preg_replace('#<(/p|br|/h[2-4]|/li)[^>]*>#i', ' ', $text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Editor-HTML auf das Erlaubte reduzieren: nur bekannte Tags, Links nach LINK_MUSTER,
     * Stil nur Farbe, Hintergrundfarbe, Schriftgroesse, Zeilenabstand und Ausrichtung.
     */
    public static function bereinigen(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        $doc = new \DOMDocument;
        $vorher = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($vorher);
        $wurzel = $doc->getElementsByTagName('div')->item(0);
        if (! $wurzel) {
            return '';
        }
        self::reinigen($wurzel);
        $aus = '';
        foreach ($wurzel->childNodes as $k) {
            $aus .= $doc->saveHTML($k);
        }
        // Leere Absaetze am Anfang und Ende weglassen (in der Mitte bleiben sie als gewollter Abstand)
        $leer = '<p[^>]*>(?:\s|<br>|&nbsp;|\x{00a0})*</p>';
        $aus = preg_replace('#^(?:\s*'.$leer.')+|(?:'.$leer.'\s*)+$#u', '', trim($aus));

        // Nur leere Absaetze = leer
        return trim(strip_tags($aus)) === '' && ! str_contains($aus, '<hr') ? '' : $aus;
    }

    protected static function reinigen(\DOMNode $knoten): void
    {
        foreach (iterator_to_array($knoten->childNodes) as $kind) {
            if ($kind instanceof \DOMText) {
                continue;
            }
            if (! $kind instanceof \DOMElement) {
                $knoten->removeChild($kind);

                continue;
            }
            $tag = strtolower($kind->tagName);
            if (in_array($tag, self::WEG, true)) {
                $knoten->removeChild($kind);

                continue;
            }
            if (isset(self::UMBENENNEN[$tag])) {
                $neu = $kind->ownerDocument->createElement(self::UMBENENNEN[$tag]);
                if ($kind->hasAttribute('style')) {
                    $neu->setAttribute('style', $kind->getAttribute('style'));
                }
                while ($kind->firstChild) {
                    $neu->appendChild($kind->firstChild);
                }
                $knoten->replaceChild($neu, $kind);
                $kind = $neu;
                $tag = strtolower($kind->tagName);
            }
            self::reinigen($kind);
            if (! in_array($tag, self::TAGS, true) || ($tag === 'a' && ! self::erlaubt(trim($kind->getAttribute('href'))))) {
                // Unbekannt oder unerlaubter Link: Inhalt behalten, Tag weg
                while ($kind->firstChild) {
                    $knoten->insertBefore($kind->firstChild, $kind);
                }
                $knoten->removeChild($kind);

                continue;
            }
            $attribute = [];
            foreach (iterator_to_array($kind->attributes) as $a) {
                $attribute[strtolower($a->name)] = $a->value;
                $kind->removeAttribute($a->name);
            }
            if ($tag === 'a') {
                $href = trim($attribute['href']);
                $kind->setAttribute('href', $href);
                $klassen = array_values(array_intersect(preg_split('/\s+/', $attribute['class'] ?? ''), self::KNOEPFE));
                if ($klassen) {
                    $kind->setAttribute('class', $klassen[0]);
                }
                if (preg_match('#^https?://#i', $href)) {
                    $kind->setAttribute('target', '_blank');
                    $kind->setAttribute('rel', 'noopener');
                }
            } elseif (in_array($tag, ['td', 'th'], true)) {
                foreach (['colspan', 'rowspan'] as $a) {
                    if (isset($attribute[$a]) && ctype_digit($attribute[$a]) && (int) $attribute[$a] > 1 && (int) $attribute[$a] <= 20) {
                        $kind->setAttribute($a, $attribute[$a]);
                    }
                }
            } elseif ($tag === 'ol' && isset($attribute['start']) && ctype_digit($attribute['start'])) {
                $kind->setAttribute('start', (string) min(9999, (int) $attribute['start']));
            } elseif (isset($attribute['style']) && ! in_array($tag, ['br', 'hr', 'ul', 'ol'], true)) {
                $stil = self::stil($attribute['style']);
                if ($stil !== '') {
                    $kind->setAttribute('style', $stil);
                }
            }
            // Leere Spans ohne Stil entfernen
            if ($tag === 'span' && ! $kind->hasAttribute('style')) {
                while ($kind->firstChild) {
                    $knoten->insertBefore($kind->firstChild, $kind);
                }
                $knoten->removeChild($kind);
            }
        }
    }

    /** Nur sichere Stilangaben behalten. */
    public static function stil(string $stil): string
    {
        $aus = [];
        foreach (explode(';', $stil) as $dekl) {
            if (! str_contains($dekl, ':')) {
                continue;
            }
            [$name, $wert] = array_map('trim', explode(':', $dekl, 2));
            $name = strtolower($name);
            $wert = strtolower(preg_replace('/\s+/', ' ', $wert));
            // Word: "background" statt "background-color", Groessen in pt
            if ($name === 'background' && self::farbe($wert)) {
                $name = 'background-color';
            }
            if ($name === 'font-size' && preg_match('/^(\d{1,3}(?:\.\d+)?)pt$/', $wert, $m)) {
                $wert = round($m[1] * 4 / 3).'px';
            }
            $ok = match ($name) {
                'color', 'background-color' => self::farbe($wert),
                'font-size' => (bool) preg_match('/^(\d{1,3}(?:\.\d+)?)(px|rem|em|%)$/', $wert, $m) && match ($m[2]) {
                    'px' => $m[1] >= 8 && $m[1] <= 120, '%' => $m[1] >= 50 && $m[1] <= 600, default => $m[1] >= 0.5 && $m[1] <= 8,
                } || in_array($wert, ['x-small', 'small', 'medium', 'large', 'x-large', 'xx-large'], true),
                'line-height' => (bool) preg_match('/^(\d(?:\.\d+)?)$/', $wert, $m) && $m[1] >= 0.8 && $m[1] <= 3,
                'text-align' => in_array($wert, ['left', 'center', 'right', 'justify'], true),
                default => false,
            };
            if ($ok) {
                $aus[$name] = $name.': '.$wert;
            }
        }

        return implode('; ', $aus);
    }

    /** Farbe als #hex oder rgb()/rgba() mit Zahlen. */
    public static function farbe(string $wert): bool
    {
        return (bool) preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $wert)
            || (bool) preg_match('/^[a-z]{3,20}$/i', $wert) && ! in_array(strtolower($wert), ['inherit', 'initial', 'unset', 'revert', 'currentcolor', 'windowtext', 'auto', 'none'], true)
            || (bool) preg_match('/^hsla?\(\s*\d{1,3}(deg)?\s*,\s*\d{1,3}%\s*,\s*\d{1,3}%\s*(,\s*(0|1|0?\.\d+)\s*)?\)$/i', $wert)
            || (bool) preg_match('/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*(0|1|0?\.\d+)\s*)?\)$/i', $wert);
    }

    public static function html(?string $text): HtmlString
    {
        if (self::istHtml($text)) {
            return new HtmlString(self::bereinigen((string) $text));
        }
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
