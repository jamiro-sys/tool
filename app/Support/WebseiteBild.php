<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Bilder fuer die Webseite: werden neu gespeichert (max. 2000 px breit), dabei fallen
 * Metadaten wie Aufnahmeort weg. Ablage unter storage/app/webseite/bilder.
 */
class WebseiteBild
{
    public const ORDNER = 'webseite/bilder';

    public const REGELN = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:12288'];

    public static function speichern(UploadedFile $datei): string
    {
        $roh = @imagecreatefromstring((string) file_get_contents($datei->getRealPath()));
        abort_if(! $roh, 422, 'Das Bild konnte nicht gelesen werden.');
        $breite = imagesx($roh);
        $hoehe = imagesy($roh);
        $ziel = min(2000, $breite);
        $bild = $roh;
        if ($ziel < $breite) {
            $bild = imagescale($roh, $ziel, (int) round($hoehe * $ziel / $breite), IMG_BICUBIC);
            imagedestroy($roh);
        }
        // PNG mit Transparenz bleibt PNG (Logos, Grafiken), alles andere wird JPG
        $png = $datei->getMimeType() === 'image/png';
        ob_start();
        if ($png) {
            imagesavealpha($bild, true);
            imagepng($bild, null, 7);
        } else {
            imageinterlace($bild, true);
            imagejpeg($bild, null, 82);
        }
        $inhalt = ob_get_clean();
        imagedestroy($bild);

        $pfad = self::ORDNER.'/'.Str::random(24).($png ? '.png' : '.jpg');
        Storage::disk('local')->put($pfad, $inhalt);

        return $pfad;
    }

    public static function loeschen(?string $pfad): void
    {
        if ($pfad && str_starts_with($pfad, self::ORDNER.'/')) {
            Storage::disk('local')->delete($pfad);
        }
    }

    /** Oeffentliche Adresse eines gespeicherten Bildes. */
    public static function url(?string $pfad): ?string
    {
        return $pfad ? route('webseite.bild', basename($pfad)) : null;
    }
}
