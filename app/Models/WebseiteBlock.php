<?php

namespace App\Models;

use App\Support\WebseiteBild;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Baustein einer Seite der Webseite (Text, Bild, Galerie, Video, ...). */
class WebseiteBlock extends Model
{
    protected $table = 'webseite_bloecke';

    protected $fillable = ['seite', 'typ', 'daten', 'hintergrund', 'breite', 'sichtbar', 'sortierung'];

    protected $attributes = ['hintergrund' => 'kreide', 'breite' => 'voll', 'sichtbar' => true];

    protected function casts(): array
    {
        return ['daten' => 'array', 'sichtbar' => 'boolean'];
    }

    public function scopeVonSeite(Builder $q, string $seite): Builder
    {
        return $q->where('seite', $seite)->orderBy('sortierung')->orderBy('id');
    }

    public function wert(string $schluessel, mixed $standard = ''): mixed
    {
        return data_get($this->daten ?? [], $schluessel, $standard) ?? $standard;
    }

    /** Alle Bilddateien, die dieser Baustein verwendet. */
    public function bilder(): array
    {
        $d = $this->daten ?? [];
        $pfade = [$d['bild'] ?? null];
        foreach ((array) ($d['bilder'] ?? []) as $b) {
            $pfade[] = $b['pfad'] ?? null;
        }
        foreach ((array) ($d['personen'] ?? []) as $p) {
            $pfade[] = $p['bild'] ?? null;
        }

        return array_values(array_filter($pfade, fn ($p) => is_string($p) && str_starts_with($p, WebseiteBild::ORDNER.'/')));
    }

    /** Kopie mit eigenen Bilddateien, damit Loeschen der einen die andere nicht trifft. */
    public function duplizieren(): self
    {
        $daten = $this->daten ?? [];
        $kopie = function (?string $pfad) {
            if (! $pfad || ! str_starts_with($pfad, WebseiteBild::ORDNER.'/') || ! Storage::disk('local')->exists($pfad)) {
                return $pfad;
            }
            $neu = WebseiteBild::ORDNER.'/'.Str::random(24).'.'.pathinfo($pfad, PATHINFO_EXTENSION);
            Storage::disk('local')->copy($pfad, $neu);

            return $neu;
        };
        if (! empty($daten['bild'])) {
            $daten['bild'] = $kopie($daten['bild']);
        }
        foreach ((array) ($daten['bilder'] ?? []) as $i => $b) {
            $daten['bilder'][$i]['pfad'] = $kopie($b['pfad'] ?? null);
        }
        foreach ((array) ($daten['personen'] ?? []) as $i => $p) {
            $daten['personen'][$i]['bild'] = $kopie($p['bild'] ?? null);
        }
        // Direkt nach dem Original einreihen
        static::where('seite', $this->seite)->where('sortierung', '>', $this->sortierung)->increment('sortierung', 10);

        return static::create(['seite' => $this->seite, 'typ' => $this->typ, 'daten' => $daten, 'hintergrund' => $this->hintergrund, 'breite' => $this->breite,
            'sichtbar' => $this->sichtbar, 'sortierung' => $this->sortierung + 5]);
    }

    protected static function booted(): void
    {
        static::deleted(function (self $b) {
            foreach ($b->bilder() as $pfad) {
                // Nur loeschen, wenn kein anderer Baustein dasselbe Bild nutzt
                $andere = static::where('id', '!=', $b->id)->where('daten', 'like', '%'.basename($pfad).'%')->exists();
                if (! $andere) {
                    WebseiteBild::loeschen($pfad);
                }
            }
            if ($b->typ === 'downloads') {
                WebseiteDatei::aufraeumen();
            }
        });
        // Aus einem Downloads-Baustein entfernte Dateien loeschen, wenn sie sonst nirgends stehen
        static::saved(function (self $b) {
            if ($b->typ === 'downloads' && $b->wasChanged('daten')) {
                WebseiteDatei::aufraeumen();
            }
        });
    }
}
