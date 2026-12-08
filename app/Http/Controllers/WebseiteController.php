<?php

namespace App\Http\Controllers;

use App\Models\Sponsor;
use App\Models\WebseiteBlock;
use App\Models\WebseiteDatei;
use App\Models\WebseiteSeite;
use App\Support\WebseiteBild;
use App\Support\Webseite;
use Illuminate\Support\Facades\Storage;

/** Oeffentliche Turnierwebseite. Zeigt nur, was der Admin dafuer freigegeben hat. */
class WebseiteController extends Controller
{
    public function start()
    {
        return $this->zeigen('start');
    }

    public function spielplan()
    {
        return $this->zeigen('spielplan');
    }

    public function infos()
    {
        return $this->zeigen('infos');
    }

    public function sponsoren()
    {
        return $this->zeigen('sponsoren');
    }

    public function kontakt()
    {
        return $this->zeigen('kontakt');
    }

    public function impressum()
    {
        return $this->zeigen('impressum');
    }

    public function datenschutz()
    {
        return $this->zeigen('datenschutz');
    }

    public function seite(string $slug)
    {
        $seite = WebseiteSeite::where('slug', $slug)->first();
        if (! $seite) {
            // Umbenannte Seite: alte Adresse leitet auf die neue weiter
            $neu = WebseiteSeite::whereJsonContains('frueher', $slug)->first();
            abort_unless($neu, 404);

            return redirect()->route('webseite.seite', $neu->slug, 301);
        }
        // Versteckte Seiten sieht nur der Admin als Vorschau
        abort_unless($seite->sichtbar || auth()->user()?->can('admin'), 404);

        return $this->zeigen('seite-'.$seite->id, $seite);
    }

    /** Seite aus ihren Bausteinen aufbauen. */
    protected function zeigen(string $schluessel, ?WebseiteSeite $seite = null)
    {
        $admin = (bool) auth()->user()?->can('admin');
        // Ausgeblendete feste Reiter sind wie versteckte eigene Seiten nur fuer Admins zu sehen
        abort_unless($admin || $seite || Webseite::seiteSichtbar($schluessel), 404);
        // Gestalten wie bei Wix/Jimdo: Admins bearbeiten direkt auf der Seite (?gestalten=1)
        $gestalten = $admin && request()->boolean('gestalten');
        $bloecke = WebseiteBlock::vonSeite($schluessel);

        return view('webseite.seite', [
            'schluessel' => $schluessel,
            'name' => $seite?->titel ?? Webseite::seitenName($schluessel),
            'bloecke' => $gestalten ? $bloecke->get() : $bloecke->where('sichtbar', true)->get(),
            'meta' => Webseite::meta($schluessel),
            'versteckt' => $seite && ! $seite->sichtbar,
            // In der Handy-Vorschau (?vorschau=1) wie fuer Besucher, ohne Knopf zum Gestalten
            'admin' => $admin && ! request()->boolean('vorschau'),
            'gestalten' => $gestalten,
        ]);
    }

    public function bild(string $datei)
    {
        $pfad = WebseiteBild::ORDNER.'/'.$datei;
        abort_unless(Storage::disk('local')->exists($pfad), 404);

        return Storage::disk('local')->response($pfad, null, [
            'Content-Type' => str_ends_with($datei, '.png') ? 'image/png' : 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    public function download(WebseiteDatei $datei)
    {
        // Nur Dateien in einem sichtbaren Downloads-Baustein einer sichtbaren Seite; Admins sehen alle
        abort_unless($datei->istOeffentlich() || auth()->user()?->can('admin'), 404);
        abort_unless(Storage::disk('local')->exists($datei->pfad), 404);
        // Eigener Name aus einem Downloads-Baustein, wenn er dort wirklich so heisst
        $titel = $datei->titel;
        $wunsch = trim((string) request('name'));
        if ($wunsch !== '' && WebseiteBlock::where('typ', 'downloads')->where('sichtbar', true)->get()
            ->contains(fn ($b) => trim((string) (((array) $b->wert('namen', []))[(string) $datei->id] ?? '')) === $wunsch)) {
            $titel = $wunsch;
        }
        $endung = strtolower(pathinfo((string) ($datei->original_name ?: $datei->pfad), PATHINFO_EXTENSION) ?: pathinfo($datei->pfad, PATHINFO_EXTENSION));
        $name = (\Illuminate\Support\Str::slug(strtr($titel, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue'])) ?: 'datei').'.'.$endung;
        $kopf = ['X-Content-Type-Options' => 'nosniff'];

        // PDF und Bilder im Browser zeigen (kein SVG), sonst herunterladen
        return in_array($datei->mime, ['application/pdf', 'image/png', 'image/jpeg', 'image/webp'], true)
            ? Storage::disk('local')->response($datei->pfad, $name, ['Content-Type' => $datei->mime] + $kopf)
            : Storage::disk('local')->download($datei->pfad, $name, $kopf);
    }

    /** Alte Links aus der Zeit, als Downloads aus der Dateiablage kamen. */
    public function alterDownload(int $dokument)
    {
        $datei = WebseiteDatei::where('dokument_id', $dokument)->first();
        abort_unless($datei, 404);

        return redirect()->route('webseite.download', $datei, 301);
    }

    public function logo(Sponsor $sponsor)
    {
        abort_unless($sponsor->logo_pfad && Storage::disk('local')->exists($sponsor->logo_pfad), 404);

        return Storage::disk('local')->response($sponsor->logo_pfad, null, [
            'Content-Type' => $sponsor->logo_mime ?: 'image/png',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
