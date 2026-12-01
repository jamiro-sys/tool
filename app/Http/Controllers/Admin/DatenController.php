<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aktivitaet;
use App\Models\Ausgabe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatenController extends Controller
{
    public function index()
    {
        return view('admin.daten', ['ausgaben' => Ausgabe::with('turnier')->orderByDesc('datum_von')->get()]);
    }

    /** Neu beginnen: alle Inhalte leeren, Personen und Einstellungen behalten. */
    public function leeren(Request $request, \App\Services\Inhalte $inhalte)
    {
        $request->validate(['bestaetigung' => ['required', 'in:LEEREN']], ['bestaetigung.in' => 'Bitte genau LEEREN eintippen.']);

        try {
            $ergebnis = $inhalte->leeren();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('warnung', 'Leeren abgebrochen, es wurde nichts gelöscht. Grund: '.\Illuminate\Support\Str::limit($e->getMessage(), 200));
        }
        Aktivitaet::protokolliere('daten.leeren', 'Alle Inhalte geleert (Sicherung '.$ergebnis['sicherung'].')');

        return redirect()->route('admin.einstellungen')
            ->with('erfolg', 'Alle Inhalte sind geleert. Eine Sicherung liegt unter Admin > Sicherungen. Lege jetzt Hallen und Turnierarten an.');
    }

    /** CSV aller Aufgaben einer Ausgabe (fuer Excel). */
    public function aufgabenCsv(Ausgabe $ausgabe)
    {
        $aufgaben = $ausgabe->aufgaben()->with('ressort', 'verantwortlich')->orderBy('faellig_am')->get();

        return response()->streamDownload(function () use ($aufgaben) {
            $h = fopen('php://output', 'w');
            fwrite($h, "\xEF\xBB\xBF");
            fputcsv($h, ['Ressort', 'Aufgabe', 'Verantwortlich', 'Fällig', 'Status', 'Aufwand geplant', 'Aufwand effektiv', 'Erledigt am'], ';');
            foreach ($aufgaben as $a) {
                fputcsv($h, [
                    $a->ressort->name, $a->titel, $a->verantwortlich?->name, $a->faellig_am?->format('d.m.Y'),
                    \App\Models\Aufgabe::STATUS[$a->status], $a->aufwand_geplant, $a->aufwand_effektiv, $a->erledigt_am?->format('d.m.Y'),
                ], ';');
            }
            fclose($h);
        }, Str::slug($ausgabe->titel).'-aufgaben.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Vollstaendiger Export als JSON (Archiv). */
    public function gesamtExport()
    {
        $sicherung = app(\App\Services\Sicherung::class);
        $daten = ['erstellt' => now()->toIso8601String(), 'tabellen' => []];
        foreach ($sicherung->tabellen() as $t) {
            if (in_array($t, ['password_reset_tokens', 'push_abos'], true)) {
                continue;
            }
            $daten['tabellen'][$t] = DB::table($t)->get()->map(function ($r) {
                $r = (array) $r;
                unset($r['password'], $r['remember_token'], $r['einladung_token']);

                return $r;
            })->all();
        }

        return response()->streamDownload(fn () => print (json_encode($daten, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)), 'ok-tool-export-'.now()->format('Y-m-d').'.json', ['Content-Type' => 'application/json']);
    }
}
