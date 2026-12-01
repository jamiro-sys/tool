<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ressort extends Model
{
    protected $fillable = ['name', 'kuerzel', 'auftrag', 'sortierung'];

    public function mitglieder(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('rolle', 'seit')->withTimestamps();
    }

    public function leitung(): ?User
    {
        return $this->mitglieder->firstWhere('pivot.rolle', 'leitung');
    }

    public function nachfolge(): ?User
    {
        return $this->mitglieder->firstWhere('pivot.rolle', 'nachfolge');
    }

    /** Frueherer Jahresplan, nur noch als alter Datenbestand. */
    public function vorlagen(): HasMany
    {
        return $this->hasMany(Vorlage::class);
    }

    protected ?\Illuminate\Support\Collection $saisonAufgabenCache = null;

    /** Aufgaben der neuesten Saison, in der das Ressort Aufgaben hat (ohne entfallene): der Jahreslauf des Ressorts. */
    public function saisonAufgaben(): \Illuminate\Support\Collection
    {
        if ($this->saisonAufgabenCache !== null) {
            return $this->saisonAufgabenCache;
        }
        $alle = $this->aufgaben()->with('ausgabe.turnier')->where('status', '!=', 'entfaellt')->get();
        $saison = $alle->pluck('ausgabe.saison')->unique()->sortByDesc(fn ($s) => \App\Support\Saison::startjahr((string) $s) ?? 0)->first();

        return $this->saisonAufgabenCache = $saison ? $alle->filter(fn ($a) => $a->ausgabe->saison === $saison)->values() : collect();
    }

    public function aufgaben(): HasMany
    {
        return $this->hasMany(Aufgabe::class);
    }

    public function kontakte(): HasMany
    {
        return $this->hasMany(Kontakt::class);
    }

    public function ordner(): HasMany
    {
        return $this->hasMany(Ordner::class)->orderBy('sortierung')->orderBy('name');
    }

    public function dokumente(): HasMany
    {
        return $this->hasMany(Dokument::class);
    }

    public function wissen(): HasMany
    {
        return $this->hasMany(Wissen::class)->orderBy('sortierung');
    }

    public function erkenntnisse(): HasMany
    {
        return $this->hasMany(Erkenntnis::class);
    }

    public function uebergaben(): HasMany
    {
        return $this->hasMany(Uebergabe::class);
    }

    /**
     * Wissens-Ampel: wie gut ist das Ressort fuer eine Uebergabe vorbereitet?
     * Liefert Punkte (0 bis 100) und eine Liste offener Hinweise.
     */
    public function wissensstand(): array
    {
        $hinweise = [];
        $punkte = 0;

        if (filled($this->auftrag)) {
            $punkte += 15;
        } else {
            $hinweise[] = 'Auftrag des Ressorts beschreiben';
        }

        if ($this->leitung()) {
            $punkte += 15;
        } else {
            $hinweise[] = 'Ressortleitung bestimmen';
        }

        if ($this->mitglieder->count() >= 2) {
            $punkte += 15;
        } else {
            $hinweise[] = 'Zweite Person oder Nachfolge einbinden';
        }

        $aufgaben = $this->saisonAufgaben();
        if ($aufgaben->count() > 0) {
            $mitAnleitung = $aufgaben->filter(fn ($a) => filled($a->anleitung))->count();
            $anteil = $mitAnleitung / $aufgaben->count();
            $punkte += (int) round(30 * $anteil);
            if ($anteil < 1) {
                $hinweise[] = ($aufgaben->count() - $mitAnleitung).' Aufgabe(n) der Saison ohne Anleitung';
            }
        } else {
            $hinweise[] = 'Aufgaben des Ressorts erfassen';
        }

        if ($this->kontakte->count() > 0) {
            $punkte += 10;
        } else {
            $hinweise[] = 'Wichtige Kontakte erfassen';
        }

        if ($this->wissen->count() > 0) {
            $punkte += 15;
        } else {
            $hinweise[] = 'Mindestens eine Wissensseite schreiben';
        }

        $stufe = $punkte >= 80 ? 'gut' : ($punkte >= 50 ? 'mittel' : 'tief');

        return ['punkte' => min(100, $punkte), 'stufe' => $stufe, 'hinweise' => $hinweise];
    }

    public function verknuepfungen(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Verknuepfung::class, 'bezug')->latest();
    }

    public function material(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Material::class)->orderBy('name');
    }
}
