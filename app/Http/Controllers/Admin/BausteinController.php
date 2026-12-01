<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aktivitaet;
use App\Models\WebseiteBlock;
use App\Support\Bausteine;
use App\Support\Webseite;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Bausteine der Webseite anlegen, bearbeiten, ordnen, verstecken, kopieren, loeschen (nur Admin). */
class BausteinController extends Controller
{
    protected function editorUrl(string $seite): string
    {
        return preg_match('/^seite-(\d+)$/', $seite, $m)
            ? route('admin.webseite.seite.bearbeiten', $m[1])
            : route('admin.webseite.editor', $seite);
    }

    protected function zurueck(WebseiteBlock $b, string $meldung, bool $offen = false)
    {
        // Aus dem Gestalten-Modus zurueck auf die Seite selbst, sonst in die Liste
        if (request()->boolean('gestalten')) {
            return redirect(Webseite::seitenUrl($b->seite).'?gestalten=1'.($offen ? '&offen='.$b->id : '').'#baustein-'.$b->id)->with('erfolg', $meldung);
        }

        return redirect($this->editorUrl($b->seite).($offen ? '?offen='.$b->id : '').'#block-'.$b->id)->with('erfolg', $meldung);
    }

    public function neu(Request $request)
    {
        $daten = $request->validate([
            'seite' => ['required', 'string', 'max:40', function (string $a, mixed $w, \Closure $fehler) {
                if (! Webseite::seiteGibtEs((string) $w)) {
                    $fehler('Diese Seite gibt es nicht.');
                }
            }],
            'typ' => ['required', Rule::in(array_keys(Bausteine::TYPEN))],
            'nach' => ['nullable', 'integer'],
        ]);
        // Neuer Baustein am Ende oder direkt nach einem bestimmten
        $nach = isset($daten['nach']) ? WebseiteBlock::where('seite', $daten['seite'])->find($daten['nach']) : null;
        $pos = $nach ? $nach->sortierung + 5 : (int) WebseiteBlock::where('seite', $daten['seite'])->max('sortierung') + 10;
        $b = WebseiteBlock::create(['seite' => $daten['seite'], 'typ' => $daten['typ'], 'daten' => Bausteine::standard($daten['typ']), 'sortierung' => $pos,
            'hintergrund' => $daten['typ'] === 'hero' ? 'nacht' : 'kreide']);
        $this->neuNummerieren($b->seite);

        return $this->zurueck($b, 'Baustein «'.Bausteine::name($b->typ).'» hinzugefügt. Jetzt ausfüllen und speichern.', true);
    }

    public function speichern(Request $request, WebseiteBlock $block)
    {
        // Links wie getippt annehmen (www.verein.ch, name@verein.ch)
        $daten = (array) $request->input('daten', []);
        foreach (['link', 'knopf_link'] as $k) {
            if (isset($daten[$k]) && is_string($daten[$k])) {
                $daten[$k] = \App\Support\Textformat::linkNormalisieren($daten[$k]);
            }
        }
        foreach (['knoepfe', 'eintraege'] as $liste) {
            foreach ((array) ($daten[$liste] ?? []) as $i => $e) {
                if (is_array($e) && isset($e['link']) && is_string($e['link'])) {
                    $daten[$liste][$i]['link'] = \App\Support\Textformat::linkNormalisieren($e['link']);
                }
            }
        }
        $request->merge(['daten' => $daten]);
        $eingabe = $request->validate(Bausteine::regeln($block->typ) + [
            'hintergrund' => ['nullable', Rule::in(array_keys(Bausteine::HINTERGRUENDE))],
            'breite' => ['nullable', Rule::in(array_keys(Bausteine::BREITEN))],
        ] + Bausteine::stilRegeln(), Bausteine::MELDUNGEN + ['stil.*.regex' => 'Bitte eine Farbe wählen.']);

        $daten = Bausteine::daten($block, $eingabe, $request);
        if ($request->has('stil')) {
            $daten['stil'] = Bausteine::stilAusEingabe((array) ($eingabe['stil'] ?? []));
        }
        $block->daten = $daten;
        $block->hintergrund = $eingabe['hintergrund'] ?? $block->hintergrund;
        $block->breite = $eingabe['breite'] ?? $block->breite;
        $block->save();
        Aktivitaet::protokolliere('webseite.baustein', 'Baustein «'.Bausteine::name($block->typ).'» auf der Seite «'.Webseite::seitenName($block->seite).'» gespeichert');

        return $this->zurueck($block, 'Baustein «'.Bausteine::name($block->typ).'» gespeichert.');
    }

    public function verschieben(Request $request, WebseiteBlock $block)
    {
        $runter = $request->input('richtung') === 'runter';
        $ids = WebseiteBlock::vonSeite($block->seite)->pluck('id')->all();
        $i = array_search($block->id, $ids, true);
        $j = $runter ? $i + 1 : $i - 1;
        if ($i !== false && $j >= 0 && $j < count($ids)) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            $this->ordnen($block->seite, $ids);
        }

        return $this->zurueck($block, 'Reihenfolge geändert.');
    }

    /** Neue Reihenfolge nach Ziehen und Ablegen (JSON). */
    public function reihenfolge(Request $request)
    {
        $daten = $request->validate(['seite' => ['required', 'string', 'max:40'], 'ids' => ['required', 'array'], 'ids.*' => ['integer']]);
        $this->ordnen($daten['seite'], $daten['ids']);

        return response()->json(['ok' => true]);
    }

    protected function ordnen(string $seite, array $ids): void
    {
        $vorhanden = WebseiteBlock::vonSeite($seite)->pluck('id')->all();
        // Nur Bausteine dieser Seite; nicht genannte bleiben am Ende
        $reihe = array_values(array_unique(array_merge(array_values(array_intersect(array_map('intval', $ids), $vorhanden)), $vorhanden)));
        foreach ($reihe as $n => $id) {
            WebseiteBlock::whereKey($id)->update(['sortierung' => ($n + 1) * 10]);
        }
    }

    protected function neuNummerieren(string $seite): void
    {
        $this->ordnen($seite, WebseiteBlock::vonSeite($seite)->pluck('id')->all());
    }

    public function sichtbar(WebseiteBlock $block)
    {
        $block->update(['sichtbar' => ! $block->sichtbar]);

        return $this->zurueck($block, $block->sichtbar ? 'Baustein ist wieder sichtbar.' : 'Baustein ist versteckt.');
    }

    public function duplizieren(WebseiteBlock $block)
    {
        $kopie = $block->duplizieren();
        $this->neuNummerieren($block->seite);

        return $this->zurueck($kopie, 'Baustein kopiert. Die Kopie steht direkt darunter.', true);
    }

    public function loeschen(WebseiteBlock $block)
    {
        $block->delete();
        if (request()->boolean('gestalten')) {
            return redirect(Webseite::seitenUrl($block->seite).'?gestalten=1')->with('erfolg', 'Baustein «'.Bausteine::name($block->typ).'» gelöscht.');
        }

        return redirect($this->editorUrl($block->seite).'#bausteine')->with('erfolg', 'Baustein «'.Bausteine::name($block->typ).'» gelöscht.');
    }
}
