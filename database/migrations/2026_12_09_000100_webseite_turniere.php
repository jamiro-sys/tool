<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Turniere der Webseite unabhaengig vom OK-Tool: eigene Liste, im Gestalter gepflegt.
 * Bisher freigegebene Turniere werden einmal uebernommen, damit die Webseite gleich bleibt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webseite_turniere', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->date('datum_von');
            $table->date('datum_bis')->nullable();
            $table->string('halle', 120)->nullable();
            $table->string('ort', 120)->nullable();
            $table->string('adresse', 300)->nullable();
            $table->text('text')->nullable();
            $table->string('link', 300)->nullable();
            $table->boolean('sichtbar')->default(true);
            // Nur als Hinweis, woher die Angaben stammen; kein Fremdschluessel, die Webseite haengt nicht am Tool
            $table->unsignedBigInteger('ausgabe_id')->nullable()->index();
            $table->timestamps();
        });

        if (! Schema::hasTable('ausgaben') || ! Schema::hasColumn('ausgaben', 'auf_webseite')) {
            return;
        }
        $jetzt = now();
        DB::table('ausgaben')->where('auf_webseite', true)->orderBy('datum_von')->get()->each(function ($a) use ($jetzt) {
            $turnier = $a->turnier_id ? DB::table('turniere')->where('id', $a->turnier_id)->first() : null;
            $halle = $a->halle_id ? DB::table('hallen')->where('id', $a->halle_id)->first() : null;
            $link = Schema::hasTable('verknuepfungen') ? DB::table('verknuepfungen')->where('bezug_type', 'ausgabe')->where('bezug_id', $a->id)
                ->where('werkzeug', 'turnieragenda')->orderByDesc('created_at')->value('url') : null;
            DB::table('webseite_turniere')->insert([
                'name' => mb_substr($turnier->name ?? $a->titel, 0, 120),
                'datum_von' => $a->datum_von, 'datum_bis' => $a->datum_bis,
                'halle' => $halle?->name, 'ort' => $halle?->ort, 'adresse' => $halle?->adresse,
                'text' => $a->webseite_text, 'link' => $link ? mb_substr($link, 0, 300) : null,
                'sichtbar' => true, 'ausgabe_id' => $a->id, 'created_at' => $jetzt, 'updated_at' => $jetzt,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webseite_turniere');
    }
};
