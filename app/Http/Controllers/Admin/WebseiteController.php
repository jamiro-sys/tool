<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aktivitaet;
use App\Models\Einstellung;
use App\Models\Sponsor;
use App\Models\WebseiteBlock;
use App\Models\WebseiteSeite;
use App\Models\WebseiteTurnier;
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
    /** Die Webseite wird nur noch im Gestalter gepflegt: Admin > Webseite fuehrt direkt dorthin. */
    public function index()
    {
        return redirect(route('webseite.start').'?gestalten=1&panel=menu');
    }

    /** Nach dem Speichern zurueck in den Gestalter, auf dieselbe Seite und mit offenem Feld. */
    protected function gestalter(string $panel, ?string $pfad = null)
    {
        $pfad ??= (string) request('zurueck');
        if (! preg_match('#^/[a-z0-9/-]*$#', $pfad) || str_starts_with($pfad, '//') || str_starts_with($pfad, '/admin')) {
            $pfad = '/';
        }

        return redirect(url($pfad).'?gestalten=1&panel='.$panel);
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

        return $this->gestalter('seiten')->with('erfolg', 'Reiter gespeichert.');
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

        return $this->gestalter('ankuendigung')->with('erfolg', $request->boolean('aktiv') ? 'Ankündigung ist sichtbar.' : 'Ankündigung gespeichert, sie ist ausgeschaltet.');
    }

    /** Alte Adressen der Seiten-Editoren fuehren in den Gestalter. */
    public function seiteNeu()
    {
        return redirect(route('webseite.start').'?gestalten=1&panel=seiten');
    }

    public function seiteBearbeiten(WebseiteSeite $seite)
    {
        return redirect(route('webseite.seite', $seite->slug).'?gestalten=1&panel=seite');
    }

    public function editor(string $schluessel)
    {
        abort_unless(isset(Webseite::FESTE_REITER[$schluessel]) || isset(Webseite::RECHTLICHES[$schluessel]), 404);

        return redirect(Webseite::seitenUrl($schluessel).'?gestalten=1&panel=seite');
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

        return $this->gestalter('seite', '/'.$seite->slug)->with('erfolg', $seite->sichtbar ? 'Gespeichert. Die Seite ist auf der Webseite sichtbar.' : 'Gespeichert. Die Seite ist noch versteckt.');
    }

    public function seiteLoeschen(WebseiteSeite $seite)
    {
        // Einzeln loeschen, damit die Bilder der Bausteine mitgehen
        WebseiteBlock::where('seite', 'seite-'.$seite->id)->get()->each->delete();
        WebseiteBild::loeschen($seite->bild_pfad);
        $this->metaSetzen('seite-'.$seite->id, null);
        $seite->delete();

        return $this->gestalter('seiten', '/')->with('erfolg', 'Seite «'.$seite->titel.'» gelöscht.');
    }

    /** SEO-Titel und Beschreibung einer Seite. */
    public function meta(Request $request, string $schluessel)
    {
        abort_unless(Webseite::seiteGibtEs($schluessel), 404);
        $daten = $request->validate(['seo_titel' => ['nullable', 'string', 'max:70'], 'seo_beschreibung' => ['nullable', 'string', 'max:160']]);
        $this->metaSetzen($schluessel, ['seo_titel' => trim((string) ($daten['seo_titel'] ?? '')), 'seo_beschreibung' => trim((string) ($daten['seo_beschreibung'] ?? ''))]);

        return $this->gestalter('seite')->with('erfolg', 'Angaben für Suchmaschinen gespeichert.');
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

        return $this->gestalter('kopf')->with('erfolg', 'Kopf- und Fusszeile gespeichert.');
    }

    /** Turnier der Webseite: eigene Angaben, unabhaengig vom OK-Tool. */
    public function turnier(Request $request, ?WebseiteTurnier $turnier = null)
    {
        if (filled($request->input('link'))) {
            $request->merge(['link' => \App\Support\Textformat::linkNormalisieren($request->input('link'))]);
        }
        $daten = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'datum_von' => ['required', 'date'],
            'datum_bis' => ['nullable', 'date', 'after_or_equal:datum_von'],
            'halle' => ['nullable', 'string', 'max:120'],
            'ort' => ['nullable', 'string', 'max:120'],
            'adresse' => ['nullable', 'string', 'max:300'],
            'text' => ['nullable', 'string', 'max:30000'],
            'link' => ['nullable', 'url:http,https', 'max:300'],
            'ausgabe_id' => ['nullable', 'integer'],
        ], ['name.required' => 'Bitte einen Namen eingeben, z. B. Raiffeisen-Hallencup Altnau.', 'datum_von.required' => 'Bitte den ersten Turniertag wählen.',
            'datum_bis.after_or_equal' => 'Der letzte Turniertag darf nicht vor dem ersten liegen.', 'link.url' => 'Der Link muss mit https:// oder http:// beginnen.']);
        $text = \App\Support\Textformat::istHtml($daten['text'] ?? '') ? \App\Support\Textformat::bereinigen($daten['text']) : trim((string) ($daten['text'] ?? ''));
        $werte = collect($daten)->except('text')->map(fn ($w) => is_string($w) ? (trim($w) !== '' ? trim($w) : null) : $w)->all()
            + ['text' => $text !== '' ? $text : null, 'sichtbar' => $request->boolean('sichtbar')];
        $neu = ! ($turnier && $turnier->exists);
        $turnier = $neu ? WebseiteTurnier::create($werte) : tap($turnier)->update(collect($werte)->except('ausgabe_id')->all());
        Aktivitaet::protokolliere('webseite.turnier', 'Turnier «'.$turnier->name.'» der Webseite gespeichert');

        return $this->gestalter('turniere')->with('erfolg', $turnier->name.' gespeichert.'.($turnier->sichtbar ? '' : ' Es ist versteckt.'));
    }

    public function turnierLoeschen(WebseiteTurnier $turnier)
    {
        $turnier->delete();

        return $this->gestalter('turniere')->with('erfolg', $turnier->name.' von der Webseite gelöscht.');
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

        return $this->gestalter('sponsoren')->with('erfolg', $sponsor->name.' gespeichert.');
    }

    public function sponsorLoeschen(Sponsor $sponsor)
    {
        if ($sponsor->logo_pfad) {
            Storage::disk('local')->delete($sponsor->logo_pfad);
        }
        $sponsor->delete();

        return $this->gestalter('sponsoren')->with('erfolg', $sponsor->name.' gelöscht.');
    }
}
