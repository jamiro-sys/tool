<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aktivitaet;
use App\Models\Ausgabe;
use App\Models\Dokument;
use App\Models\Einstellung;
use App\Models\Sponsor;
use App\Models\WebseiteBlock;
use App\Models\WebseiteSeite;
use App\Support\Bausteine;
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
            'turniere' => Ausgabe::with(['turnier', 'halle', 'verknuepfungen'])->orderByDesc('datum_von')->get(),
            'sponsoren' => Sponsor::reihenfolge()->get(),
            'dateien' => Dokument::with(['ressort', 'ordner'])->where('typ', 'datei')->orderByDesc('oeffentlich')->orderBy('titel')->get(),
            'festeReiter' => Webseite::festeReiter()->sortBy('sortierung'),
            'seiten' => WebseiteSeite::orderBy('sortierung')->orderBy('titel')->get(),
            'alleSeiten' => Webseite::seiten(),
            'anzahl' => WebseiteBlock::selectRaw('seite, count(*) as n')->groupBy('seite')->pluck('n', 'seite'),
            'ankuendigung' => Webseite::ankuendigung(),
            'kopf' => Webseite::kopf(),
            'social' => (array) \App\Models\Einstellung::wertSicher('webseite.social', []),
        ]);
    }

    /** Adressen, die eine eigene Seite nicht belegen darf. */
    public const RESERVIERT = ['admin', 'spielplan', 'infos', 'sponsoren', 'kontakt', 'downloads', 'bilder', 'up', 'build', 'img', 'storage', 'sw', 'manifest', 'robots', 'favicon',
        'anmelden', 'einladung', 'passwort-vergessen', 'passwort-zuruecksetzen', 'suche', 'ausgaben', 'saison', 'dateien', 'material', 'aufgaben', 'vorlagen', 'ressorts',
        'dokumente', 'uebergaben', 'auswertung', 'benachrichtigungen', 'profil', 'styleguide', 'neuigkeiten', 'offline', 'impressum', 'datenschutz'];

    public function reiter(Request $request)
    {
        $daten = $request->validate([
            'reiter' => ['array'],
            'reiter.*.name' => ['nullable', 'string', 'max:30'],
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

        return redirect(route('admin.webseite').'#seiten')->with('erfolg', 'Reiter gespeichert.');
    }

    public function ankuendigung(Request $request)
    {
        $request->merge(['link' => \App\Support\Textformat::linkNormalisieren($request->input('link'))]);
        $daten = $request->validate([
            'text' => ['nullable', 'string', 'max:200', 'required_if:aktiv,1'],
            'link' => ['nullable', 'string', 'max:300', 'regex:'.\App\Support\Textformat::LINK_MUSTER],
            'linktext' => ['nullable', 'string', 'max:40'],
        ], ['text.required_if' => 'Für ein sichtbares Band braucht es einen Text.', 'link.regex' => \App\Support\Textformat::LINK_FEHLER]);
        Einstellung::setze('webseite.ankuendigung', ['aktiv' => $request->boolean('aktiv'), 'text' => trim((string) ($daten['text'] ?? '')), 'link' => trim((string) ($daten['link'] ?? '')), 'linktext' => trim((string) ($daten['linktext'] ?? ''))]);

        return redirect(route('admin.webseite').'#ankuendigung')->with('erfolg', $request->boolean('aktiv') ? 'Ankündigung ist sichtbar.' : 'Ankündigung gespeichert, sie ist ausgeschaltet.');
    }

    public function seiteNeu()
    {
        return view('admin.webseite-seite', $this->editorDaten('neu', new WebseiteSeite(['sichtbar' => false, 'sortierung' => 60])));
    }

    public function seiteBearbeiten(WebseiteSeite $seite)
    {
        return view('admin.webseite-seite', $this->editorDaten('seite-'.$seite->id, $seite));
    }

    /** Editor einer festen Seite (Startseite, Spielplan, ..., Impressum, Datenschutz). */
    public function editor(string $schluessel)
    {
        abort_unless(isset(Webseite::FESTE_REITER[$schluessel]) || isset(Webseite::RECHTLICHES[$schluessel]), 404);

        return view('admin.webseite-seite', $this->editorDaten($schluessel));
    }

    protected function editorDaten(string $schluessel, ?WebseiteSeite $seite = null): array
    {
        $fest = isset(Webseite::RECHTLICHES[$schluessel]) ? route(Webseite::RECHTLICHES[$schluessel][0]) : (isset(Webseite::FESTE_REITER[$schluessel]) ? route(Webseite::FESTE_REITER[$schluessel][0]) : null);

        return [
            'schluessel' => $schluessel,
            'seite' => $seite,
            'name' => $seite ? ($seite->titel ?: 'Neue Seite') : Webseite::seitenName($schluessel),
            'vorschau' => $seite?->exists ? route('webseite.seite', $seite->slug) : $fest,
            'bloecke' => $seite && ! $seite->exists ? collect() : WebseiteBlock::vonSeite($schluessel)->get(),
            'meta' => Webseite::meta($schluessel),
            'dateien' => $this->dateien(),
        ];
    }

    protected function dateien()
    {
        return Dokument::with(['ressort', 'ordner'])->where('typ', 'datei')->orderBy('titel')->get();
    }

    public function seiteSpeichern(Request $request, ?WebseiteSeite $seite = null)
    {
        $seite = $seite && $seite->exists ? $seite : new WebseiteSeite;
        // Umlaute wie im Deutschen: Über uns wird ueber-uns
        $umlaute = ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue'];
        $request->merge(['slug' => Str::slug(strtr((string) ($request->input('slug') ?: $request->input('titel')), $umlaute))]);
        $daten = $request->validate([
            'titel' => ['required', 'string', 'max:30'],
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::notIn(self::RESERVIERT), Rule::unique('webseite_seiten', 'slug')->ignore($seite->id)],
            'sortierung' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], ['slug.not_in' => 'Diese Adresse ist schon für einen festen Teil der Webseite vergeben.', 'slug.unique' => 'Diese Adresse hat schon eine andere Seite.',
            'slug.required' => 'Bitte einen Titel mit Buchstaben oder Zahlen eingeben.', 'slug.regex' => 'Bitte einen Titel mit Buchstaben oder Zahlen eingeben.', 'titel.max' => 'Der Titel ist auch der Name des Reiters, bitte höchstens 30 Zeichen.']);

        $neu = ! $seite->exists;
        // Alte Adresse merken, damit Links darauf weiter funktionieren
        if ($seite->exists && $seite->slug !== $daten['slug']) {
            $seite->frueher = array_values(array_unique([...(array) $seite->frueher, $seite->slug]));
        }
        \App\Models\WebseiteSeite::whereJsonContains('frueher', $daten['slug'])->get()->each(fn ($s) => $s->update(['frueher' => array_values(array_diff((array) $s->frueher, [$daten['slug']]))]));
        $seite->fill(['titel' => $daten['titel'], 'slug' => $daten['slug'], 'sortierung' => $daten['sortierung'] ?? 100, 'sichtbar' => $request->boolean('sichtbar')]);
        $seite->save();
        if ($neu) {
            // Jede neue Seite beginnt mit ihrem Titel
            WebseiteBlock::create(['seite' => 'seite-'.$seite->id, 'typ' => 'titel', 'daten' => Bausteine::standard('titel'), 'sortierung' => 10]);
        }
        Aktivitaet::protokolliere('webseite.seite', 'Seite «'.$seite->titel.'» der Webseite gespeichert');

        return redirect()->route('admin.webseite.seite.bearbeiten', $seite)->with('erfolg', $seite->sichtbar ? 'Gespeichert. Die Seite ist auf der Webseite sichtbar.' : 'Gespeichert. Die Seite ist noch versteckt.');
    }

    public function seiteLoeschen(WebseiteSeite $seite)
    {
        // Einzeln loeschen, damit die Bilder der Bausteine mitgehen
        WebseiteBlock::where('seite', 'seite-'.$seite->id)->get()->each->delete();
        WebseiteBild::loeschen($seite->bild_pfad);
        $this->metaSetzen('seite-'.$seite->id, null);
        $seite->delete();

        return redirect(route('admin.webseite').'#seiten')->with('erfolg', 'Seite «'.$seite->titel.'» gelöscht.');
    }

    /** SEO-Titel und Beschreibung einer Seite. */
    public function meta(Request $request, string $schluessel)
    {
        abort_unless(Webseite::seiteGibtEs($schluessel), 404);
        $daten = $request->validate(['seo_titel' => ['nullable', 'string', 'max:70'], 'seo_beschreibung' => ['nullable', 'string', 'max:160']]);
        $this->metaSetzen($schluessel, ['seo_titel' => trim((string) ($daten['seo_titel'] ?? '')), 'seo_beschreibung' => trim((string) ($daten['seo_beschreibung'] ?? ''))]);

        return back()->with('erfolg', 'Angaben für Suchmaschinen gespeichert.');
    }

    protected function metaSetzen(string $schluessel, ?array $wert): void
    {
        $alle = (array) \App\Models\Einstellung::wertSicher('webseite.meta', []);
        if ($wert === null) {
            unset($alle[$schluessel]);
        } else {
            $alle[$schluessel] = $wert;
        }
        Einstellung::setze('webseite.meta', $alle);
    }

    /** Kopf- und Fusszeile, soziale Netzwerke. */
    public function kopf(Request $request)
    {
        $regeln = ['zeile1' => ['nullable', 'string', 'max:30'], 'zeile2' => ['nullable', 'string', 'max:30'], 'zeile3' => ['nullable', 'string', 'max:40'], 'fuss' => ['nullable', 'string', 'max:150'],
            'stil' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(Webseite::KOPF_STILE))], 'kontakt' => ['nullable', 'string', 'max:300'], 'email' => ['nullable', 'email', 'max:150']];
        $meldungen = [];
        foreach (Webseite::SOCIAL as $k => [$name, $hosts]) {
            $regeln['social.'.$k] = ['nullable', 'string', 'max:300', 'url:http,https', function (string $a, mixed $wert, \Closure $fehler) use ($hosts, $name) {
                $host = strtolower((string) parse_url((string) $wert, PHP_URL_HOST));
                if ($wert && $hosts && ! collect($hosts)->contains(fn ($h) => $host === $h || str_ends_with($host, '.'.$h))) {
                    $fehler('Der Link für '.$name.' muss auf '.$hosts[0].' zeigen.');
                }
            }];
            $meldungen['social.'.$k.'.url'] = 'Der Link für '.$name.' muss mit https:// oder http:// beginnen.';
        }
        $daten = $request->validate($regeln, $meldungen);
        Einstellung::setze('webseite.kopf', collect(['zeile1', 'zeile2', 'zeile3', 'fuss', 'stil', 'kontakt', 'email'])->mapWithKeys(fn ($k) => [$k => trim((string) ($daten[$k] ?? ''))])->all());
        Einstellung::setze('webseite.social', collect(Webseite::SOCIAL)->map(fn ($v, $k) => trim((string) ($daten['social'][$k] ?? '')))->all());
        Aktivitaet::protokolliere('webseite.kopf', 'Kopf- und Fusszeile der Webseite geändert');

        return redirect(route('admin.webseite').'#kopf')->with('erfolg', 'Kopf- und Fusszeile gespeichert.');
    }

    public function turnier(Request $request, Ausgabe $ausgabe)
    {
        $daten = $request->validate(['auf_webseite' => ['boolean'], 'webseite_text' => ['nullable', 'string', 'max:30000']]);
        $text = \App\Support\Textformat::istHtml($daten['webseite_text'] ?? '') ? \App\Support\Textformat::bereinigen($daten['webseite_text']) : trim((string) ($daten['webseite_text'] ?? ''));
        $ausgabe->update(['auf_webseite' => $request->boolean('auf_webseite'), 'webseite_text' => $text !== '' ? $text : null]);

        return redirect(route('admin.webseite').'#turniere')->with('erfolg', $ausgabe->titel.' gespeichert.');
    }

    public function sponsor(Request $request, ?Sponsor $sponsor = null)
    {
        if (filled($request->input('url')) && ! str_starts_with((string) $request->input('url'), 'mailto:')) {
            $url = \App\Support\Textformat::linkNormalisieren($request->input('url'));
            $request->merge(['url' => str_starts_with($url, 'mailto:') ? $request->input('url') : $url]);
        }
        $daten = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'url' => ['nullable', 'url:http,https', 'max:300'],
            'hauptsponsor' => ['boolean'],
            'gruppe' => ['nullable', 'string', 'max:60'],
            'sortierung' => ['nullable', 'integer', 'min:0', 'max:999'],
            // Keine SVG: koennen Skripte enthalten
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ], ['logo.mimes' => 'Das Logo muss ein PNG-, JPG- oder WebP-Bild sein.', 'logo.max' => 'Das Logo ist zu gross (höchstens 4 MB).', 'url.url' => 'Die Webseite muss mit https:// oder http:// beginnen.']);
        $werte = ['name' => $daten['name'], 'url' => $daten['url'] ?? null, 'hauptsponsor' => $request->boolean('hauptsponsor'), 'gruppe' => trim((string) ($daten['gruppe'] ?? '')) ?: null, 'sortierung' => $daten['sortierung'] ?? 0];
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
