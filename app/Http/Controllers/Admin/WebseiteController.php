<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aktivitaet;
use App\Models\Ausgabe;
use App\Models\Dokument;
use App\Models\Einstellung;
use App\Models\Sponsor;
use App\Models\WebseiteSeite;
use App\Support\Webseite;
use App\Support\WebseiteBild;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
            'festeReiter' => Webseite::festeReiter()->sortBy('sortierung'),
            'seiten' => WebseiteSeite::withCount('dokumente')->orderBy('sortierung')->orderBy('titel')->get(),
            'ankuendigung' => Webseite::ankuendigung(),
            'titelbild' => Webseite::titelbild(),
        ]);
    }

    /** Adressen, die eine eigene Seite nicht belegen darf. */
    public const RESERVIERT = ['admin', 'spielplan', 'infos', 'sponsoren', 'kontakt', 'downloads', 'bilder', 'up', 'build', 'img', 'storage', 'sw', 'manifest', 'robots', 'favicon',
        'anmelden', 'einladung', 'passwort-vergessen', 'passwort-zuruecksetzen', 'suche', 'ausgaben', 'saison', 'dateien', 'material', 'aufgaben', 'vorlagen', 'ressorts',
        'dokumente', 'uebergaben', 'auswertung', 'benachrichtigungen', 'profil', 'styleguide', 'neuigkeiten', 'offline'];

    public function reiter(Request $request)
    {
        $daten = $request->validate([
            'reiter' => ['array'],
            'reiter.*.name' => ['nullable', 'string', 'max:40'],
            'reiter.*.sortierung' => ['nullable', 'integer', 'min:0', 'max:999'],
            'seiten' => ['array'],
            'seiten.*.sortierung' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $neu = [];
        foreach (Webseite::FESTE_REITER as $k => $std) {
            $r = $daten['reiter'][$k] ?? [];
            $neu[$k] = ['name' => trim((string) ($r['name'] ?? '')), 'sichtbar' => $k === 'start' || $request->boolean("reiter.$k.sichtbar"), 'sortierung' => (int) ($r['sortierung'] ?? $std[2])];
        }
        Einstellung::setze('webseite.reiter', $neu);
        foreach ($daten['seiten'] ?? [] as $id => $w) {
            WebseiteSeite::whereKey($id)->update(['sichtbar' => $request->boolean("seiten.$id.sichtbar"), 'sortierung' => (int) ($w['sortierung'] ?? 100)]);
        }
        Aktivitaet::protokolliere('webseite.reiter', 'Reiter der Webseite geändert');

        return redirect(route('admin.webseite').'#reiter')->with('erfolg', 'Reiter gespeichert.');
    }

    public function ankuendigung(Request $request)
    {
        $daten = $request->validate([
            'text' => ['nullable', 'string', 'max:200', 'required_if:aktiv,1'],
            'link' => ['nullable', 'string', 'max:300', 'regex:#^(https?://\S+|/[a-z0-9/_\-]*)$#i'],
            'linktext' => ['nullable', 'string', 'max:40'],
        ], ['text.required_if' => 'Für ein sichtbares Band braucht es einen Text.', 'link.regex' => 'Der Link muss mit https:// oder / beginnen.']);
        Einstellung::setze('webseite.ankuendigung', ['aktiv' => $request->boolean('aktiv'), 'text' => trim((string) ($daten['text'] ?? '')), 'link' => trim((string) ($daten['link'] ?? '')), 'linktext' => trim((string) ($daten['linktext'] ?? ''))]);

        return redirect(route('admin.webseite').'#ankuendigung')->with('erfolg', $request->boolean('aktiv') ? 'Ankündigung ist sichtbar.' : 'Ankündigung gespeichert, sie ist ausgeschaltet.');
    }

    public function titelbild(Request $request)
    {
        $request->validate(['bild' => WebseiteBild::REGELN], ['bild.mimes' => 'Das Bild muss ein JPG-, PNG- oder WebP-Bild sein.']);
        $alt = Webseite::titelbild();
        if ($request->boolean('entfernen')) {
            WebseiteBild::loeschen($alt);
            Einstellung::setze('webseite.titelbild', null);

            return redirect(route('admin.webseite').'#texte')->with('erfolg', 'Titelbild entfernt.');
        }
        if ($request->hasFile('bild')) {
            Einstellung::setze('webseite.titelbild', WebseiteBild::speichern($request->file('bild')));
            WebseiteBild::loeschen($alt);
        }

        return redirect(route('admin.webseite').'#texte')->with('erfolg', 'Titelbild gespeichert.');
    }

    public function seiteNeu()
    {
        return view('admin.webseite-seite', ['seite' => new WebseiteSeite(['sichtbar' => false, 'sortierung' => 60]), 'dateien' => $this->dateien()]);
    }

    public function seiteBearbeiten(WebseiteSeite $seite)
    {
        return view('admin.webseite-seite', ['seite' => $seite->load('dokumente'), 'dateien' => $this->dateien()]);
    }

    protected function dateien()
    {
        return Dokument::with(['ressort', 'ordner'])->where('typ', 'datei')->orderBy('titel')->get();
    }

    public function seiteSpeichern(Request $request, ?WebseiteSeite $seite = null)
    {
        $seite = $seite && $seite->exists ? $seite : new WebseiteSeite;
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('titel')))]);
        $daten = $request->validate([
            'titel' => ['required', 'string', 'max:60'],
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::notIn(self::RESERVIERT), Rule::unique('webseite_seiten', 'slug')->ignore($seite->id)],
            'inhalt' => ['nullable', 'string', 'max:20000'],
            'sortierung' => ['nullable', 'integer', 'min:0', 'max:999'],
            'bild' => WebseiteBild::REGELN,
            'dokumente' => ['array'],
            'dokumente.*' => ['integer', 'exists:dokumente,id'],
        ], ['slug.not_in' => 'Diese Adresse ist schon für einen festen Teil der Webseite vergeben.', 'slug.unique' => 'Diese Adresse hat schon eine andere Seite.', 'bild.mimes' => 'Das Bild muss ein JPG-, PNG- oder WebP-Bild sein.']);

        $seite->fill(['titel' => $daten['titel'], 'slug' => $daten['slug'], 'inhalt' => $daten['inhalt'] ?? null, 'sortierung' => $daten['sortierung'] ?? 100, 'sichtbar' => $request->boolean('sichtbar')]);
        if ($request->boolean('bild_entfernen')) {
            WebseiteBild::loeschen($seite->bild_pfad);
            $seite->bild_pfad = null;
        }
        if ($request->hasFile('bild')) {
            $alt = $seite->bild_pfad;
            $seite->bild_pfad = WebseiteBild::speichern($request->file('bild'));
            WebseiteBild::loeschen($alt);
        }
        $seite->save();
        $seite->dokumente()->sync(Dokument::whereIn('id', $daten['dokumente'] ?? [])->where('typ', 'datei')->pluck('id'));
        Aktivitaet::protokolliere('webseite.seite', 'Seite «'.$seite->titel.'» der Webseite gespeichert');

        return redirect()->route('admin.webseite.seite.bearbeiten', $seite)->with('erfolg', $seite->sichtbar ? 'Gespeichert. Die Seite ist auf der Webseite sichtbar.' : 'Gespeichert. Die Seite ist noch versteckt.');
    }

    public function seiteLoeschen(WebseiteSeite $seite)
    {
        WebseiteBild::loeschen($seite->bild_pfad);
        $seite->delete();

        return redirect(route('admin.webseite').'#reiter')->with('erfolg', 'Seite «'.$seite->titel.'» gelöscht.');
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
