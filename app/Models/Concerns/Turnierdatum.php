<?php

namespace App\Models\Concerns;

/** Datumstexte fuer Turniere mit datum_von und datum_bis (OK-Tool und Webseite). */
trait Turnierdatum
{
    public function datumText(): string
    {
        $von = $this->datum_von;
        $bis = $this->datum_bis;
        if ($bis && ! $bis->isSameDay($von)) {
            if ($von->month === $bis->month) {
                return $von->format('j.').'/'.$bis->locale('de_CH')->isoFormat('D. MMMM YYYY');
            }

            return $von->locale('de_CH')->isoFormat('D. MMMM').' bis '.$bis->locale('de_CH')->isoFormat('D. MMMM YYYY');
        }

        return $von->locale('de_CH')->isoFormat('D. MMMM YYYY');
    }

    /** Fuer die Webseite, z. B. "Sa/So, 5./6. Dezember 2026" oder "Sa, 5. Dezember 2026". */
    public function webseiteDatum(): string
    {
        $tage = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];
        $von = $this->datum_von;
        $bis = $this->datum_bis;
        if ($bis && ! $bis->isSameDay($von)) {
            // Zwei Tage: "Sa/So, 5./6. Dezember 2026"; drei und mehr: "Fr bis So, 4. bis 6. Dezember 2026"
            if ($von->copy()->addDay()->isSameDay($bis)) {
                return $tage[$von->dayOfWeek].'/'.$tage[$bis->dayOfWeek].', '.$this->datumText();
            }
            $ende = $bis->locale('de_CH')->isoFormat('D. MMMM YYYY');
            $anfang = $von->month === $bis->month ? $von->format('j.') : ($von->year === $bis->year ? $von->locale('de_CH')->isoFormat('D. MMMM') : $von->locale('de_CH')->isoFormat('D. MMMM YYYY'));

            return $tage[$von->dayOfWeek].' bis '.$tage[$bis->dayOfWeek].', '.$anfang.' bis '.$ende;
        }

        return $tage[$von->dayOfWeek].', '.$this->datumText();
    }

    /** Vorbei, wenn der letzte Turniertag vor heute liegt. */
    public function istVorbei(): bool
    {
        return ($this->datum_bis ?? $this->datum_von)->lt(today());
    }
}
