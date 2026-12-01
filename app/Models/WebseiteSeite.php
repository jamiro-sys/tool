<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Eigene Seite der Webseite mit Reiter, Text, Bild und Downloads. */
class WebseiteSeite extends Model
{
    protected $table = 'webseite_seiten';

    protected $fillable = ['titel', 'slug', 'inhalt', 'bild_pfad', 'sichtbar', 'sortierung', 'frueher'];

    protected function casts(): array
    {
        return ['sichtbar' => 'boolean', 'frueher' => 'array'];
    }

    public function dokumente(): BelongsToMany
    {
        return $this->belongsToMany(Dokument::class, 'webseite_seite_dokument', 'seite_id', 'dokument_id')->orderBy('titel');
    }
}
