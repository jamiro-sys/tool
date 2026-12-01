<?php

namespace App\Services;

use App\Models\Aktivitaet;
use App\Models\Aufgabe;
use App\Models\Ausgabe;
use App\Models\Erkenntnis;
use App\Models\Ressort;
use App\Models\SaisonUebernahme;
use App\Models\User;
use App\Support\Saison;
use App\Support\Wann;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Saison-Uebernahme: Bei einer neuen Saison waehlt jedes Ressort aus den Aufgaben der letzten Saison,
 * was wieder kommt. Die neuen Aufgaben merken sich ihre Herkunft (aufgaben.herkunft_id).
 */
class Uebernahme
{
    public function __construct(protected Benachrichtiger $benachrichtiger) {}

    /** Aufgaben der letzten Saison (vor $saison), optional nur eines Ressorts. */
    public function alteAufgaben(string $saison, ?Ressort $ressort = null): Collection
    {
        $vorher = Saison::vorherige($saison);
        if (! $vorher) {
            return collect();
        }

        return Aufgabe::with(['ausgabe.turnier', 'verantwortlich', 'erkenntnisse.user'])
            ->whereHas('ausgabe', fn ($q) => $q->where('saison', $vorher))
            ->when($ressort, fn ($q) => $q->where('ressort_id', $ressort->id))
            ->get()
            ->sortBy(fn (Aufgabe $a) => [$a->ausgabe->datum_von->timestamp, $a->faellig_am?->timestamp ?? PHP_INT_MAX, $a->titel])
            ->values();
    }

    /** Neue Aufgaben der Saison, nach Herkunft: [alte Aufgabe-ID => neue Aufgabe]. */
    protected function schonUebernommen(string $saison, ?Ressort $ressort = null): Collection
    {
        return Aufgabe::with('ausgabe')
            ->whereHas('ausgabe', fn ($q) => $q->where('saison', $saison))
            ->when($ressort, fn ($q) => $q->where('ressort_id', $ressort->id))
            ->get();
    }

    /** In welches Turnier der neuen Saison gehoert die alte Aufgabe? Saison-Aufgaben notfalls ins erste Turnier. */
    public function ziel(Aufgabe $alt, Collection $neueTurniere): ?Ausgabe
    {
        $gleich = $neueTurniere->firstWhere('turnier_id', $alt->ausgabe->turnier_id);

        return $alt->saison_aufgabe ? ($gleich ?? $neueTurniere->first()) : $gleich;
    }

    /** Abstand zum Turnier: [tage, bezug]; bei fixem Datum aus dem Abstand zum Turnierbeginn. */
    public function abstand(Aufgabe $alt): array
    {
        if ($alt->tage_vorher !== null) {
            return [$alt->tage_vorher, $alt->bezug ?: 'beginn'];
        }
        if ($alt->faellig_am) {
            return [Wann::ausDatum($alt->ausgabe, $alt->faellig_am), 'beginn'];
        }

        return [null, 'beginn'];
    }

    /**
     * Auswahlseite eines Ressorts: Gruppen (Turnier der letzten Saison bzw. ganze Saison) mit Zeilen.
     *
     * @return array{vorher: ?string, turniere: Collection, gruppen: Collection, hinweise: Collection}
     */
    public function auswahl(string $saison, Ressort $ressort): array
    {
        $vorher = Saison::vorherige($saison);
        $neueTurniere = Saison::turniere($saison)->load('turnier');
        $alt = $this->alteAufgaben($saison, $ressort);
        $neu = $this->schonUebernommen($saison, $ressort);
        $nachHerkunft = $neu->whereNotNull('herkunft_id')->keyBy('herkunft_id');
        $aktiv = User::where('aktiv', true)->pluck('id')->all();

        // Erkenntnisse aus der Zeit des Jahresplans haengen teils nur am Jahresplan-Eintrag
        $vorlagenHinweise = Erkenntnis::with('user')->whereNull('aufgabe_id')->whereNull('umgesetzt_am')
            ->whereIn('vorlage_id', $alt->pluck('vorlage_id')->filter()->unique()->all())->get()->groupBy('vorlage_id');

        $zeilen = $alt->map(function (Aufgabe $a) use ($neueTurniere, $neu, $nachHerkunft, $aktiv, $vorlagenHinweise) {
            $ziel = $this->ziel($a, $neueTurniere);
            $schon = $nachHerkunft->get($a->id)
                ?? ($a->vorlage_id ? $neu->first(fn ($n) => $n->vorlage_id === $a->vorlage_id && (! $ziel || $n->ausgabe_id === $ziel->id)) : null);
            [$tage, $bezug] = $this->abstand($a);
            $erkenntnisse = $a->erkenntnisse->merge($a->vorlage_id ? ($vorlagenHinweise->get($a->vorlage_id) ?? collect()) : collect());

            return [
                'aufgabe' => $a,
                'ziel' => $ziel,
                'schon' => $schon,
                'tage' => $tage,
                'bezug' => $bezug,
                'datum' => $ziel && $tage !== null ? Wann::fuer($ziel, $tage, $bezug) : null,
                'erkenntnisse' => $erkenntnisse,
                'vorgewaehlt' => $a->status !== 'entfaellt' && ! $erkenntnisse->contains('vorschlag', 'streichen'),
                'person' => in_array($a->verantwortlich_id, $aktiv, true) ? $a->verantwortlich_id : null,
            ];
        });

        $gruppen = $zeilen->groupBy(fn ($z) => $z['aufgabe']->saison_aufgabe ? 'saison' : 'turnier-'.$z['aufgabe']->ausgabe_id)
            ->sortBy(fn ($g, $k) => $k === 'saison' ? PHP_INT_MAX : $g->first()['aufgabe']->ausgabe->datum_von->timestamp)
            ->map(function (Collection $g, string $k) {
                $alt = $g->first()['aufgabe']->ausgabe;

                return [
                    'schluessel' => $k,
                    'titel' => $k === 'saison' ? 'Für die ganze Saison' : ($alt->turnier?->name ?? $alt->titel),
                    'unter' => $k === 'saison' ? 'Einmal pro Saison, kommt ins erste passende Turnier.' : 'Letztes Mal: '.$alt->titel.', '.$alt->datumText(),
                    'ziel' => $g->first()['ziel'],
                    'zeilen' => $g->values(),
                ];
            })->values();

        $hinweise = $vorher ? Erkenntnis::with(['user', 'ausgabe'])->where('ressort_id', $ressort->id)->whereNull('aufgabe_id')->whereNull('vorlage_id')
            ->whereHas('ausgabe', fn ($q) => $q->where('saison', $vorher))->latest()->get() : collect();

        return ['vorher' => $vorher, 'turniere' => $neueTurniere, 'gruppen' => $gruppen, 'hinweise' => $hinweise];
    }

    /** Uebersicht aller Ressorts: Stand der Uebernahme. */
    public function uebersicht(string $saison): Collection
    {
        $alt = $this->alteAufgaben($saison)->groupBy('ressort_id');
        $neu = $this->schonUebernommen($saison)->whereNotNull('herkunft_id')->groupBy('ressort_id');
        $abschluesse = SaisonUebernahme::with('user')->where('saison', $saison)->get()->keyBy('ressort_id');

        return Ressort::with('mitglieder')->orderBy('sortierung')->orderBy('name')->get()->map(fn (Ressort $r) => [
            'ressort' => $r,
            'leitung' => $r->mitglieder->where('pivot.rolle', 'leitung')->values(),
            'vorher' => ($alt->get($r->id) ?? collect())->count(),
            'uebernommen' => ($neu->get($r->id) ?? collect())->count(),
            'abschluss' => $abschluesse->get($r->id),
        ]);
    }

    /**
     * Gewaehlte Aufgaben uebernehmen und den Abschluss festhalten.
     *
     * @param  array<int, array{nehmen?: mixed, verantwortlich_id?: int|null}>  $wahl  alte Aufgabe-ID => Wahl
     * @return Collection<int, Aufgabe> neu erstellte Aufgaben
     */
    /** Aufgaben, die beim letzten Aufruf nicht uebernommen werden konnten, weil ihr Turnier in der neuen Saison fehlt. */
    public int $ohneZiel = 0;

    public function uebernehmen(string $saison, Ressort $ressort, array $wahl, User $user): Collection
    {
        $daten = $this->auswahl($saison, $ressort);
        $this->ohneZiel = $daten['gruppen']->flatMap(fn ($g) => $g['zeilen'])
            ->filter(fn ($z) => ! $z['ziel'] && ! $z['schon'])->count();

        $neu = DB::transaction(function () use ($daten, $wahl, $ressort, $saison, $user) {
            $erstellt = collect();
            foreach ($daten['gruppen']->flatMap(fn ($g) => $g['zeilen']) as $z) {
                $alt = $z['aufgabe'];
                $w = $wahl[$alt->id] ?? null;
                if (! $w || empty($w['nehmen']) || ! $z['ziel'] || $z['schon']) {
                    continue;
                }
                $erstellt->push(Aufgabe::create([
                    'ausgabe_id' => $z['ziel']->id,
                    'herkunft_id' => $alt->id,
                    'ressort_id' => $ressort->id,
                    'verantwortlich_id' => filled($w['verantwortlich_id'] ?? null) ? (int) $w['verantwortlich_id'] : null,
                    'titel' => $alt->titel,
                    'beschreibung' => $alt->beschreibung,
                    'anleitung' => $alt->anleitung,
                    'checkliste' => collect($alt->checkliste ?? [])
                        ->map(fn ($p) => is_array($p) ? ($p['text'] ?? null) : $p)->filter(fn ($t) => filled($t))
                        ->map(fn ($t) => ['text' => (string) $t, 'erledigt' => false])->values()->all() ?: null,
                    'tage_vorher' => $z['tage'],
                    'bezug' => $z['bezug'],
                    'faellig_am' => $z['datum'],
                    'saison_aufgabe' => (bool) $alt->saison_aufgabe,
                    'prioritaet' => $alt->prioritaet ?: 'normal',
                    'aufwand_geplant' => $alt->aufwand_effektiv ?: $alt->aufwand_geplant,
                    'status' => 'offen',
                ]));
            }

            $total = Aufgabe::where('ressort_id', $ressort->id)->whereNotNull('herkunft_id')
                ->whereHas('ausgabe', fn ($q) => $q->where('saison', $saison))->count();
            SaisonUebernahme::updateOrCreate(
                ['saison' => $saison, 'ressort_id' => $ressort->id],
                ['user_id' => $user->id, 'abgeschlossen_am' => now(), 'anzahl' => $total]
            );
            Aktivitaet::protokolliere('saison.uebernommen', 'Saison '.$saison.', '.$ressort->name.': '.$erstellt->count().' '.($erstellt->count() === 1 ? 'Aufgabe' : 'Aufgaben').' übernommen', $ressort);

            return $erstellt;
        });

        // Eine Meldung pro Person statt einer pro Aufgabe
        $neu->whereNotNull('verantwortlich_id')->groupBy('verantwortlich_id')->each(function (Collection $liste, $id) use ($ressort, $saison, $user) {
            $person = User::find($id);
            $this->benachrichtiger->sende(
                $person, 'zugewiesen', $liste->count() === 1 ? 'Neue Aufgabe: '.$liste->first()->titel : $liste->count().' neue Aufgaben in der Saison '.$saison,
                'Aus der letzten Saison übernommen im Ressort '.$ressort->name.': '.$liste->pluck('titel')->take(5)->implode(', ').($liste->count() > 5 ? ' ...' : '').'.',
                $liste->count() === 1 ? route('aufgaben.show', $liste->first()) : route('aufgaben.index', [$liste->first()->ausgabe_id, 'person' => $id]),
                $user
            );
        });

        return $neu;
    }

    /** Neue Saison eroeffnet: jede Ressortleitung bekommt den Link zu ihrer Auswahl, alle anderen eine kurze Meldung. */
    public function benachrichtigen(string $saison, ?User $ausser = null): void
    {
        $vorher = Saison::vorherige($saison);
        $turniere = Saison::turniere($saison);
        $leitungen = collect();
        if ($vorher) {
            $mitAufgaben = $this->alteAufgaben($saison)->pluck('ressort_id')->unique();
            foreach (Ressort::with('mitglieder')->whereIn('id', $mitAufgaben)->get() as $r) {
                $leitung = $r->mitglieder->where('pivot.rolle', 'leitung');
                $leitungen = $leitungen->merge($leitung);
                $this->benachrichtiger->sende(
                    $leitung, 'ausgabe', 'Saison '.$saison.': Aufgaben übernehmen ('.$r->name.')',
                    'Wähle, welche Aufgaben von '.$r->name.' aus der Saison '.$vorher.' wieder kommen.',
                    route('uebernahme.ressort', [Saison::slug($saison), $r]), $ausser
                );
            }
        }
        $ids = $leitungen->pluck('id')->all();
        $this->benachrichtiger->sende(
            User::where('aktiv', true)->whereNotIn('id', $ids)->get(), 'ausgabe', 'Saison '.$saison.' geplant',
            'Die Planung hat begonnen: '.$turniere->map(fn ($a) => $a->titel.' ('.$a->datumText().')')->implode(', ').'.'
                .($vorher ? ' Die Ressortleitungen übernehmen jetzt die Aufgaben aus der letzten Saison.' : ''),
            route('uebernahme.index', Saison::slug($saison)), $ausser
        );
    }
}
