<?php

namespace App\Http\Controllers;

use App\Models\Ressort;
use App\Models\User;
use App\Services\Uebernahme;
use App\Support\Saison;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Saison-Uebernahme: Uebersicht aller Ressorts und Auswahl pro Ressort,
 * welche Aufgaben der letzten Saison in der neuen Saison wieder kommen.
 */
class UebernahmeController extends Controller
{
    public function __construct(protected Uebernahme $uebernahme) {}

    /** Kurzlink aus dem Menue: zur neuesten Saison. */
    public function start()
    {
        $saison = Saison::neueste();

        return $saison
            ? redirect()->route('uebernahme.index', Saison::slug($saison))
            : view('saison.uebernahme', ['saison' => null, 'vorher' => null, 'zeilen' => collect(), 'turniere' => collect()]);
    }

    public function index(string $saison)
    {
        $saison = $this->saison($saison);

        return view('saison.uebernahme', [
            'saison' => $saison,
            'vorher' => Saison::vorherige($saison),
            'turniere' => Saison::turniere($saison)->load('turnier'),
            'zeilen' => $this->uebernahme->uebersicht($saison),
        ]);
    }

    public function ressort(string $saison, Ressort $ressort)
    {
        $saison = $this->saison($saison);
        Gate::authorize('ressort-verwalten', $ressort);

        return view('saison.ressort', $this->uebernahme->auswahl($saison, $ressort) + [
            'saison' => $saison,
            'ressort' => $ressort,
            'abschluss' => \App\Models\SaisonUebernahme::with('user')->where('saison', $saison)->where('ressort_id', $ressort->id)->first(),
            'personen' => User::where('aktiv', true)->orderBy('name')->get(),
        ]);
    }

    public function speichern(Request $request, string $saison, Ressort $ressort)
    {
        $saison = $this->saison($saison);
        Gate::authorize('ressort-verwalten', $ressort);
        $daten = $request->validate([
            'wahl' => ['nullable', 'array'],
            'wahl.*.nehmen' => ['nullable', 'boolean'],
            'wahl.*.verantwortlich_id' => ['nullable', 'exists:users,id'],
        ]);

        $neu = $this->uebernahme->uebernehmen($saison, $ressort, $daten['wahl'] ?? [], $request->user());
        $n = $neu->count();

        return redirect()->route('uebernahme.index', Saison::slug($saison))->with('erfolg', $ressort->name.': '
            .($n === 0 ? 'keine neuen Aufgaben übernommen.' : ($n === 1 ? 'eine Aufgabe übernommen.' : $n.' Aufgaben übernommen.'))
            .($this->uebernahme->ohneZiel ? ' '.($this->uebernahme->ohneZiel === 1 ? 'Eine Aufgabe wartet' : $this->uebernahme->ohneZiel.' Aufgaben warten').' noch, weil ihr Turnier in dieser Saison fehlt. Sobald es angelegt ist, hier ergänzen.' : '')
            .' Die Übernahme ist abgeschlossen, du kannst sie jederzeit ergänzen.');
    }

    protected function saison(string $slug): string
    {
        $saison = Saison::ausSlug($slug);
        abort_unless($saison && Saison::turniere($saison)->isNotEmpty(), 404);

        return $saison;
    }
}
