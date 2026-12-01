<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Erkenntnis extends Model
{
    protected $table = 'erkenntnisse';

    /** Fuers naechste Mal: erscheint bei der Saison-Uebernahme neben der Aufgabe. "neu" nur noch bei alten Eintraegen. */
    public const VORSCHLAEGE = [
        'beibehalten' => 'So beibehalten',
        'anpassen' => 'Nächstes Mal anders',
        'streichen' => 'Braucht es nicht mehr',
        'neu' => 'Neue Aufgabe nötig',
    ];

    /** Zur Wahl beim Festhalten. */
    public const AUSWAHL = ['beibehalten', 'anpassen', 'streichen'];

    protected $fillable = ['ressort_id', 'ausgabe_id', 'aufgabe_id', 'vorlage_id', 'user_id', 'text', 'vorschlag', 'umgesetzt_am', 'umgesetzt_von'];

    protected function casts(): array
    {
        return ['umgesetzt_am' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ressort(): BelongsTo
    {
        return $this->belongsTo(Ressort::class);
    }

    public function ausgabe(): BelongsTo
    {
        return $this->belongsTo(Ausgabe::class);
    }

    public function aufgabe(): BelongsTo
    {
        return $this->belongsTo(Aufgabe::class);
    }

    public function vorlage(): BelongsTo
    {
        return $this->belongsTo(Vorlage::class);
    }
}
