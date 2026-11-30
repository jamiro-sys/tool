<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aktivitaet;
use App\Models\Ausgabe;
use App\Models\Dokument;
use App\Models\Einstellung;
use App\Models\Sponsor;
use App\Support\Webseite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Pflege der oeffentlichen Turnierwebseite (nur Admin). */
class WebseiteController extends Controller
{
    public function index()
    {
        return view('admin.webseite', [
            'texte' => collect(Webseite::TEXTE)->mapWithKeys(fn ($v, $k) => [$k => Webseite::text($k)]),
            'email' => Webseite::email(),
            'turniere' => Ausgabe::with(['turnier', 'halle', 'verknuepfungen'])->orderByDesc('datum_von')->get(),
            'sponsoren' => Sponsor::reihenfolge()->get(),
            'dateien' => Dokument::with(['ressort', 'ordner'])->where('typ', 'datei')->orderByDesc('oeffentlich')->orderBy('titel')->get(),
        ]);
    }

    public function texte(Request $request)
    {
        $regeln = collect(Webseite::TEXTE)->mapWithKeys(fn ($v, $k) => [$k => ['nullable', 'string', 'max:5000']])->all();
        $daten = $request->validate($regeln + ['email' => ['nullable', 'email', 'max:150']]);
        foreach ($daten as $k => $wert) {
            Einstellung::setze('webseite.'.$k, trim((string) $wert));
        }
        Aktivitaet::protokolliere('webseite.texte', 'Texte der Webseite geändert');

        return redirect(route('admin.webseite').'#texte')->with('erfolg', 'Texte gespeichert. Sie stehen sofort auf der Webseite.');
    }

    public function turnier(Request $request, Ausgabe $ausgabe)
    {
        $daten = $request->validate(['auf_webseite' => ['boolean'], 'webseite_text' => ['nullable', 'string', 'max:3000']]);
        $ausgabe->update(['auf_webseite' => $request->boolean('auf_webseite'), 'webseite_text' => $daten['webseite_text'] ?? null]);

        return redirect(route('admin.webseite').'#turniere')->with('erfolg', $ausgabe->titel.' gespeichert.');
    }

    public function sponsor(Request $request, ?Sponsor $sponsor = null)
    {
        $daten = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'url' => ['nullable', 'url:http,https', 'max:300'],
            'hauptsponsor' => ['boolean'],
            'sortierung' => ['nullable', 'integer', 'min:0', 'max:999'],
            // Keine SVG: koennen Skripte enthalten
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ], ['logo.mimes' => 'Das Logo muss ein PNG-, JPG- oder WebP-Bild sein.']);
        $werte = ['name' => $daten['name'], 'url' => $daten['url'] ?? null, 'hauptsponsor' => $request->boolean('hauptsponsor'), 'sortierung' => $daten['sortierung'] ?? 0];
        $sponsor = $sponsor && $sponsor->exists ? tap($sponsor)->update($werte) : Sponsor::create($werte);
        if ($request->hasFile('logo')) {
            if ($sponsor->logo_pfad) {
                Storage::disk('local')->delete($sponsor->logo_pfad);
            }
            $datei = $request->file('logo');
            $sponsor->update(['logo_pfad' => $datei->store('webseite/sponsoren', 'local'), 'logo_mime' => $datei->getMimeType()]);
        }

        return redirect(route('admin.webseite').'#sponsoren')->with('erfolg', $sponsor->name.' gespeichert.');
    }

    public function sponsorLoeschen(Sponsor $sponsor)
    {
        if ($sponsor->logo_pfad) {
            Storage::disk('local')->delete($sponsor->logo_pfad);
        }
        $sponsor->delete();

        return redirect(route('admin.webseite').'#sponsoren')->with('erfolg', $sponsor->name.' gelöscht.');
    }

    public function download(Request $request, Dokument $dokument)
    {
        abort_unless($dokument->typ === 'datei', 404);
        $dokument->update(['oeffentlich' => $request->boolean('oeffentlich')]);

        return redirect(route('admin.webseite').'#downloads')->with('erfolg', $dokument->oeffentlich ? '«'.$dokument->titel.'» steht jetzt auf der Webseite.' : '«'.$dokument->titel.'» ist nicht mehr auf der Webseite.');
    }
}
