<?php

namespace Tests\Feature;

use App\Models\Aufgabe;
use App\Models\Ausgabe;
use App\Services\Sicherung;
use Illuminate\Support\Facades\Storage;

class SicherungTest extends OkTestCase
{
    public function test_sicherung_und_wiederherstellung(): void
    {
        Storage::fake('local');
        $s = app(Sicherung::class);
        $alt = Aufgabe::create(['ausgabe_id' => Ausgabe::create(['turnier_id' => \App\Models\Turnier::first()->id, 'saison' => '2026/27', 'titel' => 'S', 'datum_von' => '2026-12-05'])->id, 'ressort_id' => \App\Models\Ressort::first()->id, 'titel' => 'Alt QQ', 'status' => 'erledigt']);
        Aufgabe::create(['ausgabe_id' => $alt->ausgabe_id, 'herkunft_id' => $alt->id, 'ressort_id' => $alt->ressort_id, 'titel' => 'Neu QQ', 'status' => 'offen']);
        $anzahl = \App\Models\Ressort::count();
        $name = $s->erstelle('test');
        Aufgabe::query()->delete();
        \App\Models\Ressort::query()->delete();
        $s->wiederherstellen($name);
        $this->assertSame($anzahl, \App\Models\Ressort::count());
        $this->assertSame($alt->id, Aufgabe::where('titel', 'Neu QQ')->value('herkunft_id'));
    }

    public function test_sicherung_liest_nur_eigene_datenbank(): void
    {
        $fremd = tempnam(sys_get_temp_dir(), 'fremd');
        \Illuminate\Support\Facades\DB::statement("ATTACH DATABASE '{$fremd}' AS fremd");
        \Illuminate\Support\Facades\DB::statement('CREATE TABLE fremd.wp_options (id integer)');

        $tabellen = app(Sicherung::class)->tabellen();

        $this->assertContains('vorlagen', $tabellen);
        $this->assertContains('saison_uebernahmen', $tabellen);
        $this->assertNotContains('wp_options', $tabellen);
    }
}
