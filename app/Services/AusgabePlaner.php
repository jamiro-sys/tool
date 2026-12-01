<?php

namespace App\Services;

use App\Models\Ausgabe;

/**
 * Hilft beim Ablauf der Turniere. Aufgaben neuer Turniere entstehen ueber die Saison-Uebernahme (siehe Uebernahme).
 */
class AusgabePlaner
{
    /** Aendert den Status der Ausgaben automatisch anhand des Datums. */
    public function statusAktualisieren(): array
    {
        $geaendert = [];
        foreach (Ausgabe::whereIn('status', ['planung', 'laufend'])->get() as $ausgabe) {
            $ende = ($ausgabe->datum_bis ?? $ausgabe->datum_von)->copy()->endOfDay();
            $neu = null;
            if ($ausgabe->status === 'planung' && $ausgabe->tageBisTurnier() <= 7 && now()->lte($ende)) {
                $neu = 'laufend';
            }
            if (now()->gt($ende)) {
                $neu = 'rueckblick';
            }
            if ($neu && $neu !== $ausgabe->status) {
                $ausgabe->update(['status' => $neu]);
                $geaendert[] = [$ausgabe, $neu];
            }
        }

        return $geaendert;
    }
}
