<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Saison-Uebernahme statt Jahresplan: jede Ressortleitung waehlt bei einer neuen Saison,
 * welche Aufgaben der letzten Saison wieder kommen. Der Jahresplan (vorlagen) bleibt als alter Datenbestand.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aufgaben', function (Blueprint $table) {
            // Aus welcher Aufgabe der letzten Saison diese Aufgabe uebernommen wurde
            $table->foreignId('herkunft_id')->nullable()->after('vorlage_id')->constrained('aufgaben')->nullOnDelete();
        });

        Schema::create('saison_uebernahmen', function (Blueprint $table) {
            $table->id();
            $table->string('saison', 16);
            $table->foreignId('ressort_id')->constrained('ressorts')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('abgeschlossen_am')->nullable();
            $table->unsignedInteger('anzahl')->default(0);
            $table->timestamps();
            $table->unique(['saison', 'ressort_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saison_uebernahmen');
        Schema::table('aufgaben', function (Blueprint $table) {
            $table->dropConstrainedForeignId('herkunft_id');
        });
    }
};
