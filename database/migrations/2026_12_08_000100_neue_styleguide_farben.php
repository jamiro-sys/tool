<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Neuer Styleguide (abgestimmt auf fcmuensterlingen.ch): gespeicherte Farben der Webseite
 * (Bausteine, eigene Seiten, Texte) von den alten auf die neuen Werte umstellen.
 */
return new class extends Migration
{
    private const NEU = ['#14213D' => '#141617', '#F6F5F0' => '#F2F3F5', '#F5D000' => '#DAB5BB', '#5B6472' => '#4A4E57'];

    public function up(): void
    {
        $this->ersetze(self::NEU);
    }

    public function down(): void
    {
        $this->ersetze(array_flip(self::NEU));
    }

    private function ersetze(array $karte): void
    {
        $ziele = ['webseite_bloecke' => ['id', ['daten']], 'webseite_seiten' => ['id', ['inhalt']], 'einstellungen' => ['schluessel', ['wert']]];
        foreach ($ziele as $tabelle => [$schluessel, $spalten]) {
            if (! Schema::hasTable($tabelle)) {
                continue;
            }
            foreach ($spalten as $spalte) {
                if (! Schema::hasColumn($tabelle, $spalte)) {
                    continue;
                }
                DB::table($tabelle)->whereNotNull($spalte)->orderBy($schluessel)->select([$schluessel, $spalte])->each(function ($zeile) use ($tabelle, $schluessel, $spalte, $karte) {
                    $alt = (string) $zeile->{$spalte};
                    $neu = $alt;
                    foreach ($karte as $von => $nach) {
                        $neu = str_ireplace($von, $nach, $neu);
                    }
                    if ($neu !== $alt) {
                        DB::table($tabelle)->where($schluessel, $zeile->{$schluessel})->update([$spalte => $neu]);
                    }
                });
            }
        }
    }
};
