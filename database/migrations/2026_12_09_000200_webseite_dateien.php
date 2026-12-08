<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Downloads der Webseite unabhaengig von der Dateiablage des OK-Tools: eigene Dateien, direkt im Baustein hochgeladen.
 * Bisher gewaehlte Dateien werden kopiert, damit Loeschen in der Dateiablage die Webseite nicht mehr trifft.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webseite_dateien', function (Blueprint $table) {
            $table->id();
            $table->string('titel', 200);
            $table->string('pfad');
            $table->string('original_name')->nullable();
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('groesse')->nullable();
            // Herkunft aus der Dateiablage, nur fuer alte Links /downloads/{id}
            $table->unsignedBigInteger('dokument_id')->nullable()->index();
            $table->timestamps();
        });
        $this->uebernehmen();
    }

    /** Bisherige Auswahl der Downloads-Bausteine aus der Dateiablage kopieren. */
    public function uebernehmen(): void
    {
        if (! Schema::hasTable('webseite_bloecke') || ! Schema::hasTable('dokumente')) {
            return;
        }
        $neu = [];
        $kopie = function (int $id) use (&$neu): ?int {
            if (array_key_exists($id, $neu)) {
                return $neu[$id];
            }
            $d = DB::table('dokumente')->where('id', $id)->where('typ', 'datei')->first();
            if (! $d || ! $d->pfad || ! Storage::disk('local')->exists($d->pfad)) {
                return $neu[$id] = null;
            }
            $ziel = 'webseite/dateien/'.Str::random(24).'.'.(pathinfo((string) ($d->original_name ?: $d->pfad), PATHINFO_EXTENSION) ?: 'bin');
            Storage::disk('local')->copy($d->pfad, $ziel);

            return $neu[$id] = DB::table('webseite_dateien')->insertGetId(['titel' => mb_substr($d->titel, 0, 200), 'pfad' => $ziel, 'original_name' => $d->original_name,
                'mime' => $d->mime, 'groesse' => $d->groesse, 'dokument_id' => $d->id, 'created_at' => now(), 'updated_at' => now()]);
        };
        foreach (DB::table('webseite_bloecke')->where('typ', 'downloads')->get() as $b) {
            $daten = json_decode((string) $b->daten, true) ?: [];
            $ids = ($daten['quelle'] ?? 'auswahl') === 'freigegeben'
                ? DB::table('dokumente')->where('typ', 'datei')->where('oeffentlich', true)->orderBy('titel')->pluck('id')->all()
                : array_map('intval', (array) ($daten['dokumente'] ?? []));
            $namen = (array) ($daten['namen'] ?? []);
            $dateien = [];
            $neueNamen = [];
            foreach ($ids as $id) {
                if ($nid = $kopie((int) $id)) {
                    $dateien[] = $nid;
                    if (filled($namen[(string) $id] ?? null)) {
                        $neueNamen[(string) $nid] = $namen[(string) $id];
                    }
                }
            }
            unset($daten['quelle'], $daten['dokumente']);
            $daten['dateien'] = $dateien;
            $daten['namen'] = $neueNamen;
            DB::table('webseite_bloecke')->where('id', $b->id)->update(['daten' => json_encode($daten, JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('webseite_dateien');
    }
};
