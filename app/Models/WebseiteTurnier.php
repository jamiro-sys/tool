<?php

namespace App\Models;

use App\Models\Concerns\Turnierdatum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Turnier auf der oeffentlichen Webseite. Eigene Angaben, unabhaengig von den Turnieren im OK-Tool. */
class WebseiteTurnier extends Model
{
    use Turnierdatum;

    protected $table = 'webseite_turniere';

    protected $fillable = ['name', 'datum_von', 'datum_bis', 'halle', 'ort', 'adresse', 'text', 'link', 'sichtbar', 'ausgabe_id'];

    protected $attributes = ['sichtbar' => true];

    protected function casts(): array
    {
        return ['datum_von' => 'date', 'datum_bis' => 'date', 'sichtbar' => 'boolean'];
    }

    public function scopeReihenfolge(Builder $q): Builder
    {
        return $q->orderBy('datum_von')->orderBy('id');
    }

    /** Halle mit Ort, z. B. "Schwärzi Halle, Altnau". */
    public function halleText(): string
    {
        return collect([$this->halle, $this->ort])->filter()->implode(', ');
    }

    /** Angaben aus einem Turnier des OK-Tools (nur als Vorschlag beim Erfassen). */
    public static function ausAusgabe(Ausgabe $a): array
    {
        $a->loadMissing(['turnier', 'halle', 'verknuepfungen']);

        return [
            'name' => $a->turnier?->name ?? $a->titel,
            'datum_von' => $a->datum_von->toDateString(), 'datum_bis' => $a->datum_bis?->toDateString(),
            'halle' => $a->halle?->name, 'ort' => $a->halle?->ort, 'adresse' => $a->halle?->adresse,
            'text' => $a->webseite_text, 'link' => $a->spielplanLink()?->url, 'ausgabe_id' => $a->id,
        ];
    }
}
