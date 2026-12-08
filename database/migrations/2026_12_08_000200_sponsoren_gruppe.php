<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sponsoren in Gruppen wie auf fcmuensterlingen.ch (z. B. Co-Sponsoren, Ausrüster). Leer = ohne Gruppe. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sponsoren', function (Blueprint $t) {
            $t->string('gruppe', 60)->nullable()->after('url');
        });
    }

    public function down(): void
    {
        Schema::table('sponsoren', function (Blueprint $t) {
            $t->dropColumn('gruppe');
        });
    }
};
