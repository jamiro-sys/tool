<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Oeffentliche Turnierwebseite: was dort erscheint, pflegt der Admin im Tool. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ausgaben', function (Blueprint $t) {
            $t->boolean('auf_webseite')->default(true);
            $t->text('webseite_text')->nullable();
        });
        Schema::table('dokumente', function (Blueprint $t) {
            $t->boolean('oeffentlich')->default(false);
        });
        Schema::create('sponsoren', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('url', 300)->nullable();
            $t->string('logo_pfad')->nullable();
            $t->string('logo_mime', 60)->nullable();
            $t->boolean('hauptsponsor')->default(false);
            $t->unsignedInteger('sortierung')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsoren');
        Schema::table('dokumente', fn (Blueprint $t) => $t->dropColumn('oeffentlich'));
        Schema::table('ausgaben', fn (Blueprint $t) => $t->dropColumn(['auf_webseite', 'webseite_text']));
    }
};
