<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Eigene Seiten (Reiter) der Webseite, z. B. fuer das interne Hallenturnier. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webseite_seiten', function (Blueprint $t) {
            $t->id();
            $t->string('titel', 60);
            $t->string('slug', 60)->unique();
            $t->text('inhalt')->nullable();
            $t->string('bild_pfad')->nullable();
            $t->boolean('sichtbar')->default(false);
            $t->unsignedInteger('sortierung')->default(100);
            $t->timestamps();
        });
        Schema::create('webseite_seite_dokument', function (Blueprint $t) {
            $t->foreignId('seite_id')->constrained('webseite_seiten')->cascadeOnDelete();
            $t->foreignId('dokument_id')->constrained('dokumente')->cascadeOnDelete();
            $t->unique(['seite_id', 'dokument_id']);
        });

        // Gewuenscht vom OK: Reiter fuer das interne Hallenturnier. Leer und versteckt, bis er im Tool gefuellt und eingeschaltet wird.
        DB::table('webseite_seiten')->insert(['titel' => 'Internes Hallenturnier', 'slug' => 'internes-hallenturnier', 'sichtbar' => false, 'sortierung' => 60, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('webseite_seite_dokument');
        Schema::dropIfExists('webseite_seiten');
    }
};
