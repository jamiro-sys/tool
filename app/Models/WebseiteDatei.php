<?php

namespace App\Models;

use App\Support\Webseite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Datei zum Herunterladen auf der Webseite. Eigene Ablage, unabhaengig von der Dateiablage des OK-Tools. */
class WebseiteDatei extends Model
{
    public const ORDNER = 'webseite/dateien';

    protected $table = 'webseite_dateien';

    protected $fillable = ['titel', 'pfad', 'original_name', 'mime', 'groesse', 'dokument_id'];

    public static function hochladen(UploadedFile $datei): self
    {
        $name = $datei->getClientOriginalName();
        $endung = strtolower($datei->getClientOriginalExtension() ?: $datei->extension() ?: 'bin');

        return self::create([
            'titel' => mb_substr(\App\Support\Dateiname::titel($name), 0, 200),
            'pfad' => $datei->storeAs(self::ORDNER, Str::random(24).'.'.$endung, 'local'),
            'original_name' => $name, 'groesse' => $datei->getSize(), 'mime' => $datei->getMimeType(),
        ]);
    }

    public function endung(): string
    {
        return strtoupper(pathinfo($this->original_name ?: $this->pfad, PATHINFO_EXTENSION) ?: 'Datei');
    }

    /** In einem sichtbaren Downloads-Baustein einer sichtbaren Seite? */
    public function istOeffentlich(): bool
    {
        return WebseiteBlock::where('typ', 'downloads')->where('sichtbar', true)->get()
            ->contains(fn (WebseiteBlock $b) => in_array($this->id, array_map('intval', (array) $b->wert('dateien', [])), true) && Webseite::seiteSichtbar($b->seite));
    }

    /** Dateien, die in keinem Downloads-Baustein mehr stehen, samt Datei loeschen. */
    public static function aufraeumen(): void
    {
        $genutzt = WebseiteBlock::where('typ', 'downloads')->get()->flatMap(fn ($b) => array_map('intval', (array) $b->wert('dateien', [])))->unique()->all();
        self::whereNotIn('id', $genutzt ?: [0])->get()->each(function (self $d) {
            Storage::disk('local')->delete($d->pfad);
            $d->delete();
        });
    }
}
