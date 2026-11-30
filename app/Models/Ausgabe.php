<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ausgabe extends Model
{
    protected $table = 'ausgaben';

    public const STATUS = [
        'planung' => 'In Planung',
        'laufend' => 'Turnierwoche',
        'rueckblick' => 'Rückblick',
        'abgeschlossen' => 'Abgeschlossen',
    ];

    protected $fillable = ['turnier_id', 'halle_id', 'saison', 'titel', 'datum_von', 'datum_bis', 'status', 'notizen', 'auf_webseite', 'webseite_text'];

    protected function casts(): array
    {
        return ['datum_von' => 'date', 'datum_bis' => 'date', 'auf_webseite' => 'boolean'];
    }

    /** Die anderen Turniere derselben Saison (z. B. Februar zum Dezember). */
    public function geschwister(): \Illuminate\Support\Collection
    {
        return static::with('turnier')->where('saison', $this->saison)->where('id', '!=', $this->id)->orderBy('datum_von')->get();
    }

    /** Aufgaben "einmal pro Saison" aus den anderen Turnieren dieser Saison. */
    public function saisonAufgabenAnderer(): \Illuminate\Database\Eloquent\Collection
    {
        return Aufgabe::with(['ressort', 'verantwortlich', 'ausgabe.turnier'])
            ->where('saison_aufgabe', true)
            ->whereHas('ausgabe', fn ($q) => $q->where('saison', $this->saison)->where('id', '!=', $this->id))
            ->orderByRaw('faellig_am is null')->orderBy('faellig_am')->get();
    }

    public function turnier(): BelongsTo
    {
        return $this->belongsTo(Turnier::class);
    }

    public function halle(): BelongsTo
    {
        return $this->belongsTo(Halle::class);
    }

    public function aufgaben(): HasMany
    {
        return $this->hasMany(Aufgabe::class);
    }

    public function erkenntnisse(): HasMany
    {
        return $this->hasMany(Erkenntnis::class);
    }

    public function istAktiv(): bool
    {
        return in_array($this->status, ['planung', 'laufend', 'rueckblick'], true);
    }

    public function tageBisTurnier(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->datum_von->copy()->startOfDay(), false);
    }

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

    /** Link zu Spielplan und Resultaten (turnieragenda.ch), falls am Turnier hinterlegt. */
    public function spielplanLink(): ?Verknuepfung
    {
        return $this->verknuepfungen->firstWhere('werkzeug', 'turnieragenda');
    }

    /** Turniere, die auf der oeffentlichen Webseite erscheinen. */
    public function scopeAufWebseite(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        return $q->where('auf_webseite', true);
    }

    /** Noch nicht vorbei (letzter Turniertag heute oder spaeter). */
    public function istVorbei(): bool
    {
        return ($this->datum_bis ?? $this->datum_von)->lt(today());
    }

    /** Fortschritt ohne entfallene Aufgaben. */
    public function fortschritt(): array
    {
        $aufgaben = $this->relationLoaded('aufgaben') ? $this->aufgaben : $this->aufgaben()->get(['id', 'status']);
        $relevant = $aufgaben->where('status', '!=', 'entfaellt');
        $total = $relevant->count();
        $erledigt = $relevant->where('status', 'erledigt')->count();

        return [
            'total' => $total,
            'erledigt' => $erledigt,
            'prozent' => $total ? (int) round($erledigt / $total * 100) : 0,
        ];
    }

    /** Das Turnier, um das es gerade geht: das laufende oder naechste; sonst das zuletzt vergangene, das noch nicht abgeschlossen ist. */
    public static function naechste(): ?self
    {
        $offen = static::whereIn('status', ['planung', 'laufend', 'rueckblick'])->orderBy('datum_von')->get();

        return $offen->first(fn (self $a) => ($a->datum_bis ?? $a->datum_von)->gte(today()))
            ?? $offen->sortByDesc('datum_von')->first();
    }

    /** Session-Schluessel fuer das in der Kopfzeile gewaehlte Turnier. */
    public const WAHL = 'turnier_wahl';

    /** Das in der Kopfzeile gewaehlte Turnier, sonst das naechste. */
    public static function gewaehlt(): ?self
    {
        $id = session(self::WAHL);

        return ($id ? static::find($id) : null) ?? static::naechste();
    }

    /** Kurz fuer die Kopfzeile, z. B. "DEZ 2027". */
    public function kurzname(): string
    {
        $kurz = $this->turnier?->kurz;

        return $kurz ? mb_strtoupper($kurz).' '.$this->datum_von->format('Y') : $this->titel;
    }

    /** Erinnerungen nur bis 30 Tage nach Turnierende (danach geht es um den Rueckblick). */
    public function scopeNochAktuell(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        $grenze = today()->subDays(30)->toDateString();

        return $q->where('status', '!=', 'abgeschlossen')
            ->where(fn ($w) => $w->whereDate('datum_bis', '>=', $grenze)->orWhere(fn ($x) => $x->whereNull('datum_bis')->whereDate('datum_von', '>=', $grenze)));
    }

    public function verknuepfungen(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Verknuepfung::class, 'bezug')->latest();
    }

    public function kennzahlen(): HasMany
    {
        return $this->hasMany(Kennzahl::class);
    }

    public function material(): HasMany
    {
        return $this->hasMany(MaterialEinsatz::class);
    }

    /** Letzte fruehere Ausgabe desselben Turniers, als Vergleich und Vorlage. */
    public function vorherige(): ?self
    {
        return static::where('turnier_id', $this->turnier_id)->where('datum_von', '<', $this->datum_von)->orderByDesc('datum_von')->first();
    }
}
