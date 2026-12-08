<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Sponsor auf der oeffentlichen Turnierwebseite. */
class Sponsor extends Model
{
    protected $table = 'sponsoren';

    protected $fillable = ['name', 'url', 'gruppe', 'logo_pfad', 'logo_mime', 'hauptsponsor', 'sortierung'];

    protected function casts(): array
    {
        return ['hauptsponsor' => 'boolean'];
    }

    public function scopeReihenfolge(Builder $q): Builder
    {
        return $q->orderByDesc('hauptsponsor')->orderBy('sortierung')->orderBy('name');
    }
}
