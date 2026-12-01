<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fruehere Adressen einer eigenen Seite, damit alte Links nach einer Umbenennung weiterleiten. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('webseite_seiten', fn (Blueprint $t) => $t->json('frueher')->nullable());
    }

    public function down(): void
    {
        Schema::table('webseite_seiten', fn (Blueprint $t) => $t->dropColumn('frueher'));
    }
};
