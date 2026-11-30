<?php

namespace App\Http\Controllers;

use App\Models\Ausgabe;
use App\Models\Dokument;
use App\Models\Sponsor;
use App\Support\Webseite;
use Illuminate\Support\Facades\Storage;

/** Oeffentliche Turnierwebseite. Zeigt nur, was der Admin dafuer freigegeben hat. */
class WebseiteController extends Controller
{
    protected function turniere()
    {
        return Ausgabe::aufWebseite()->with(['turnier', 'halle', 'verknuepfungen'])->orderBy('datum_von')->get();
    }

    public function start()
    {
        $kommende = $this->turniere()->reject(fn (Ausgabe $a) => $a->istVorbei())->values();

        return view('webseite.start', ['kommende' => $kommende, 'begruessung' => Webseite::text('begruessung')]);
    }

    public function spielplan()
    {
        $alle = $this->turniere();

        return view('webseite.spielplan', [
            'kommende' => $alle->reject(fn (Ausgabe $a) => $a->istVorbei())->values(),
            'vergangene' => $alle->filter(fn (Ausgabe $a) => $a->istVorbei())->sortByDesc('datum_von')->take(6)->values(),
        ]);
    }

    public function infos()
    {
        $hallen = $this->turniere()->reject(fn (Ausgabe $a) => $a->istVorbei())->pluck('halle')->filter()->unique('id')->values();

        return view('webseite.infos', [
            'hallen' => $hallen,
            'texte' => collect(['anfahrt', 'festwirtschaft', 'allgemein'])->mapWithKeys(fn ($k) => [$k => Webseite::text($k)]),
            'downloads' => Dokument::where('oeffentlich', true)->where('typ', 'datei')->orderBy('titel')->get(),
        ]);
    }

    public function sponsoren()
    {
        return view('webseite.sponsoren', ['sponsoren' => Sponsor::reihenfolge()->get()]);
    }

    public function kontakt()
    {
        return view('webseite.kontakt', ['text' => Webseite::text('kontakt'), 'email' => Webseite::email()]);
    }

    public function download(Dokument $dokument)
    {
        abort_unless($dokument->oeffentlich && $dokument->typ === 'datei' && $dokument->pfad && Storage::disk('local')->exists($dokument->pfad), 404);
        $name = \Illuminate\Support\Str::slug($dokument->titel).'.'.pathinfo($dokument->pfad, PATHINFO_EXTENSION);
        $kopf = ['X-Content-Type-Options' => 'nosniff'];

        // PDF und Bilder im Browser zeigen (kein SVG), sonst herunterladen
        return in_array($dokument->mime, ['application/pdf', 'image/png', 'image/jpeg', 'image/webp'], true)
            ? Storage::disk('local')->response($dokument->pfad, $name, ['Content-Type' => $dokument->mime] + $kopf)
            : Storage::disk('local')->download($dokument->pfad, $name, $kopf);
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
