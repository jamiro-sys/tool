<?php

namespace App\Http\Controllers;

use App\Models\Aufgabe;
use App\Models\Erkenntnis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ErkenntnisController extends Controller
{
    public function store(Request $request)
    {
        Gate::authorize('schreiben');
        $daten = $request->validate([
            'text' => ['required', 'string', 'max:5000'],
            'vorschlag' => ['required', Rule::in(array_keys(Erkenntnis::VORSCHLAEGE))],
            'aufgabe_id' => ['nullable', 'exists:aufgaben,id'],
            'ressort_id' => ['required_without:aufgabe_id', 'nullable', 'exists:ressorts,id'],
            'ausgabe_id' => ['nullable', 'exists:ausgaben,id'],
        ]);

        if (! empty($daten['aufgabe_id'])) {
            $aufgabe = Aufgabe::findOrFail($daten['aufgabe_id']);
            $daten['ressort_id'] = $aufgabe->ressort_id;
            $daten['ausgabe_id'] = $aufgabe->ausgabe_id;
        }

        Erkenntnis::create($daten + ['user_id' => $request->user()->id]);

        return back()->with('erfolg', 'Danke! Die Erkenntnis erscheint bei der Übernahme in die nächste Saison.');
    }

    public function destroy(Request $request, Erkenntnis $erkenntnis)
    {
        abort_unless($erkenntnis->user_id === $request->user()->id || Gate::allows('ressort-verwalten', $erkenntnis->ressort), 403);
        $erkenntnis->delete();

        return back()->with('erfolg', 'Erkenntnis verworfen.');
    }
}
