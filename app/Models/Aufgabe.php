<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aufgabe extends Model
{
    protected $table = 'aufgaben';

    public const STATUS = [
        'offen' => 'Offen',
        'in_arbeit' => 'In Arbeit',
        'erledigt' => 'Erledigt',
        'entfaellt' => 'Entfällt',
    ];

    public const PRIORITAETEN = ['tief' => 'Tief', 'normal' => 'Normal', 'hoch' => 'Hoch'];

    protected $fillable = [
        'ausgabe_id', 'vorlage_id', 'herkunft_id', 'ressort_id', 'verantwortlich_id', 'begleitung_id', 'titel',
        'beschreibung', 'anleitung', 'faellig_am', 'tage_vorher', 'bezug', 'saison_aufgabe', 'status', 'prioritaet', 'aufwand_geplant',
        'aufwand_effektiv', 'checkliste', 'erledigt_am', 'erledigt_von', 'erinnert_am',
    ];

    protected function casts(): array
    {
        return [
            'faellig_am' => 'date',
            'tage_vorher' => 'integer',
            'saison_aufgabe' => 'boolean',
            'erledigt_am' => 'datetime',
            'erinnert_am' => 'datetime',
            'checkliste' => 'array',
            'aufwand_geplant' => 'float',
            'aufwand_effektiv' => 'float',
        ];
    }

    public function ausgabe(): BelongsTo
    {
        return $this->belongsTo(Ausgabe::class);
    }

    public function vorlage(): BelongsTo
    {
        return $this->belongsTo(Vorlage::class);
    }

    /** Aufgabe der letzten Saison, aus der diese uebernommen wurde. */
    public function herkunft(): BelongsTo
    {
        return $this->belongsTo(self::class, 'herkunft_id');
    }

    /** Uebernahmen dieser Aufgabe in spaetere Saisons. */
    public function uebernahmen(): HasMany
    {
        return $this->hasMany(self::class, 'herkunft_id');
    }

    /**
     * Fruehere Durchfuehrungen derselben Aufgabe: zuerst die Kette der Uebernahmen,
     * bei alten Daten ergaenzt um Aufgaben aus demselben frueheren Jahresplan-Eintrag.
     */
    public function frueher(int $anzahl = 5): \Illuminate\Support\Collection
    {
        $liste = collect();
        $gesehen = [$this->id];
        $a = $this;
        while ($a->herkunft_id && $liste->count() < $anzahl && ! in_array($a->herkunft_id, $gesehen, true)) {
            $a = self::with('ausgabe', 'verantwortlich')->find($a->herkunft_id);
            if (! $a) {
                break;
            }
            $gesehen[] = $a->id;
            $liste->push($a);
        }
        $vorlageId = $liste->last()?->vorlage_id ?? $this->vorlage_id;
        $bis = ($liste->last() ?? $this)->ausgabe?->datum_von;
        if ($vorlageId && $bis && $liste->count() < $anzahl) {
            $liste = $liste->merge(self::with('ausgabe', 'verantwortlich')->where('vorlage_id', $vorlageId)->whereNotIn('id', $gesehen)
                ->whereHas('ausgabe', fn ($q) => $q->where('datum_von', '<', $bis))
                ->latest('faellig_am')->limit($anzahl - $liste->count())->get());
        }

        return $liste->values();
    }

    public function ressort(): BelongsTo
    {
        return $this->belongsTo(Ressort::class);
    }

    public function verantwortlich(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verantwortlich_id');
    }

    public function begleitung(): BelongsTo
    {
        return $this->belongsTo(User::class, 'begleitung_id');
    }

    public function kommentare(): HasMany
    {
        return $this->hasMany(Kommentar::class)->oldest();
    }

    public function erkenntnisse(): HasMany
    {
        return $this->hasMany(Erkenntnis::class);
    }

    public function dokumente(): HasMany
    {
        return $this->hasMany(Dokument::class);
    }

    public function scopeOffen(Builder $q): Builder
    {
        return $q->whereIn('status', ['offen', 'in_arbeit']);
    }

    public function istOffen(): bool
    {
        return in_array($this->status, ['offen', 'in_arbeit'], true);
    }

    public function istUeberfaellig(): bool
    {
        return $this->istOffen() && $this->faellig_am && $this->faellig_am->lt(today());
    }

    public function istHeuteFaellig(): bool
    {
        return $this->istOffen() && $this->faellig_am && $this->faellig_am->isToday();
    }

    public function checklisteFortschritt(): ?array
    {
        $liste = $this->checkliste ?? [];
        if (! count($liste)) {
            return null;
        }
        $erledigt = collect($liste)->where('erledigt', true)->count();

        return ['erledigt' => $erledigt, 'total' => count($liste)];
    }

    /** Kurz und einheitlich: "seit 3 Tagen", "heute", "morgen", "in 4 Tagen", sonst "Sa, 8. Feb." (Jahr nur wenn anders). */
    public function faelligText(): string
    {
        if (! $this->faellig_am) {
            return 'ohne Termin';
        }
        $tage = (int) today()->diffInDays($this->faellig_am, false);
        if ($this->istOffen()) {
            $relativ = match (true) {
                $tage === 0 => 'heute',
                $tage === 1 => 'morgen',
                $tage === -1 => 'seit gestern',
                $tage < 0 => 'seit '.abs($tage).' Tagen',
                $tage <= 14 => 'in '.$tage.' Tagen',
                default => null,
            };
            if ($relativ) {
                return $relativ;
            }
        }

        return $this->datumKurz();
    }

    /** Fuer Meldungen: "Fällig heute", "Fällig in 4 Tagen", "Fällig am Sa, 8. Feb", "Ohne Termin". */
    public function faelligSatz(): string
    {
        if (! $this->faellig_am) {
            return 'Ohne Termin';
        }
        $text = $this->faelligText();

        return preg_match('/^(heute|morgen|seit|in )/', $text) ? 'Fällig '.$text : 'Fällig am '.$text;
    }

    /** "Sa, 8. Feb." bzw. "Sa, 8. Feb. 2027", wenn nicht im laufenden Jahr. */
    public function datumKurz(): string
    {
        if (! $this->faellig_am) {
            return 'ohne Termin';
        }
        $d = $this->faellig_am->copy()->locale('de_CH');

        return $d->isoFormat($d->year === today()->year ? 'dd, D. MMM' : 'dd, D. MMM YYYY');
    }

    public function verknuepfungen(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Verknuepfung::class, 'bezug')->latest();
    }

    /** "14 Tage vor Turnierbeginn" bzw. leer bei fixem Datum. */
    public function wannText(): string
    {
        return \App\Support\Wann::text($this->tage_vorher, $this->bezug);
    }

    /** Datum aus dem Abstand neu berechnen (nach Aenderung des Turnierdatums). */
    public function rechneFaelligkeit(): void
    {
        if ($this->tage_vorher !== null) {
            $this->faellig_am = \App\Support\Wann::fuer($this->ausgabe, $this->tage_vorher, $this->bezug ?? 'beginn');
        }
    }
}
