<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Abschluss der Uebernahme eines Ressorts fuer eine Saison (wer, wann, wie viele Aufgaben). */
class SaisonUebernahme extends Model
{
    protected $table = 'saison_uebernahmen';

    protected $fillable = ['saison', 'ressort_id', 'user_id', 'abgeschlossen_am', 'anzahl'];

    protected function casts(): array
    {
        return ['abgeschlossen_am' => 'datetime', 'anzahl' => 'integer'];
    }

    public function ressort(): BelongsTo
    {
        return $this->belongsTo(Ressort::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
