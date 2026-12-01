<?php

namespace Tests\Feature;

use App\Models\Aufgabe;
use App\Models\Ausgabe;
use App\Models\Ressort;
use App\Models\Turnier;
use App\Models\Vorlage;
use App\Support\Wann;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class WannTest extends OkTestCase
{
    private function turnier(string $von = '2026-12-05', ?string $bis = '2026-12-06', string $kurz = 'DEZ'): Ausgabe
    {
        return Ausgabe::create(['turnier_id' => Turnier::where('kurz', $kurz)->first()->id, 'saison' => '2026/27', 'titel' => 'Cup '.$kurz, 'datum_von' => $von, 'datum_bis' => $bis, 'status' => 'planung']);
    }

    public function test_rechnung_und_texte(): void
    {
        $a = $this->turnier();
        $this->assertSame('2026-11-21', Wann::fuer($a, 14)->toDateString());
        $this->assertSame('2026-12-05', Wann::fuer($a, 0)->toDateString());
        $this->assertSame('2026-12-06', Wann::fuer($a, 0, 'ende')->toDateString());
        $this->assertSame('2026-12-09', Wann::fuer($a, -3, 'ende')->toDateString());
        $eintaegig = $this->turnier('2027-02-13', null, 'FEB');
        $this->assertSame('2027-02-16', Wann::fuer($eintaegig, -3, 'ende')->toDateString(), 'ohne Enddatum zaehlt der erste Tag');

        $this->assertSame('2 Wochen vor Turnierbeginn', Wann::text(14));
        $this->assertSame('am ersten Turniertag', Wann::text(0));
        $this->assertSame('am letzten Turniertag', Wann::text(0, 'ende'));
        $this->assertSame('3 Tage nach Turnierende', Wann::text(-3, 'ende'));
        $this->assertSame('1 Monat vorher', Wann::kurz(30));
        $this->assertSame('1 Tag nachher', Wann::kurz(-1, 'ende'));
        $this->assertSame(14, Wann::ausDatum($a, Carbon::parse('2026-11-21')));
    }

    public function test_aufgabe_mit_abstand_fix_und_ohne(): void
    {
        $a = $this->turnier();
        $r = Ressort::first();
        $admin = $this->person('admin');
        $basis = ['ressort_id' => $r->id, 'wann_gesendet' => 1];

        $this->actingAs($admin)->get(route('aufgaben.index', $a))->assertSee('vor Turnierbeginn')->assertSee('nach Turnierende')->assertSee('fixes Datum');

        $this->actingAs($admin)->post(route('aufgaben.store', $a), $basis + ['titel' => 'Vorher QQ', 'tage_vorher' => 14, 'bezug' => 'beginn'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('aufgaben.store', $a), $basis + ['titel' => 'Nachher QQ', 'tage_vorher' => -2, 'bezug' => 'ende'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('aufgaben.store', $a), $basis + ['titel' => 'Fix QQ', 'tage_vorher' => '', 'bezug' => 'beginn', 'faellig_am' => '2026-10-01'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('aufgaben.store', $a), $basis + ['titel' => 'Ohne QQ', 'tage_vorher' => '', 'bezug' => 'beginn'])->assertSessionHasNoErrors();

        $hol = fn ($t) => Aufgabe::where('titel', $t)->first();
        $this->assertSame(['2026-11-21', 14, 'beginn'], [$hol('Vorher QQ')->faellig_am->toDateString(), $hol('Vorher QQ')->tage_vorher, $hol('Vorher QQ')->bezug]);
        $this->assertSame(['2026-12-08', -2, 'ende'], [$hol('Nachher QQ')->faellig_am->toDateString(), $hol('Nachher QQ')->tage_vorher, $hol('Nachher QQ')->bezug]);
        $this->assertSame(['2026-10-01', null], [$hol('Fix QQ')->faellig_am->toDateString(), $hol('Fix QQ')->tage_vorher]);
        $this->assertNull($hol('Ohne QQ')->faellig_am);

        $this->actingAs($admin)->get(route('aufgaben.show', $hol('Nachher QQ')))->assertSee('2 Tage nach Turnierende');
        $this->actingAs($admin)->get(route('aufgaben.show', $hol('Fix QQ')))->assertSee('fixes Datum');

        // Turnier verschiebt sich um eine Woche: relative wandern mit, fixe nur mit Schalter
        $this->actingAs($admin)->patch(route('ausgaben.update', $a), ['datum_von' => '2026-12-12', 'datum_bis' => '2026-12-13'])->assertSessionHasNoErrors();
        $this->assertSame('2026-11-28', $hol('Vorher QQ')->faellig_am->toDateString());
        $this->assertSame('2026-12-15', $hol('Nachher QQ')->faellig_am->toDateString());
        $this->assertSame('2026-10-01', $hol('Fix QQ')->faellig_am->toDateString());
        $this->actingAs($admin)->patch(route('ausgaben.update', $a), ['datum_von' => '2026-12-19', 'datum_bis' => '2026-12-20', 'faelligkeiten_verschieben' => 1]);
        $this->assertSame('2026-10-08', $hol('Fix QQ')->faellig_am->toDateString());
        $this->assertSame('2026-12-05', $hol('Vorher QQ')->faellig_am->toDateString());

        // Nur das Enddatum aendert sich: "nach Turnierende" wandert, "vor Beginn" nicht
        $this->actingAs($admin)->patch(route('ausgaben.update', $a), ['datum_bis' => '2026-12-21']);
        $this->assertSame('2026-12-23', $hol('Nachher QQ')->faellig_am->toDateString());
        $this->assertSame('2026-12-05', $hol('Vorher QQ')->faellig_am->toDateString());
    }

    public function test_abstand_aendern_und_fixes_datum(): void
    {
        $a = $this->turnier();
        $r = Ressort::first();
        $admin = $this->person('admin');
        $aufgabe = Aufgabe::create(['ausgabe_id' => $a->id, 'ressort_id' => $r->id, 'titel' => 'Stockgeld QQ', 'status' => 'offen', 'tage_vorher' => 14, 'bezug' => 'beginn', 'faellig_am' => '2026-11-21']);

        $this->actingAs($admin)->get(route('aufgaben.show', $aufgabe))->assertDontSee('Jahresplan');

        $this->actingAs($admin)->patch(route('aufgaben.update', $aufgabe), ['titel' => 'Stockgeld QQ', 'wann_gesendet' => 1, 'tage_vorher' => -1, 'bezug' => 'ende'])->assertSessionHasNoErrors();
        $this->assertSame(['2026-12-07', -1, 'ende'], [$aufgabe->fresh()->faellig_am->toDateString(), $aufgabe->fresh()->tage_vorher, $aufgabe->fresh()->bezug]);

        // Fixes Datum: kein Abstand mehr
        $this->actingAs($admin)->patch(route('aufgaben.update', $aufgabe), ['titel' => 'Stockgeld QQ', 'wann_gesendet' => 1, 'tage_vorher' => '', 'bezug' => 'beginn', 'faellig_am' => '2026-11-05']);
        $this->assertSame(['2026-11-05', null], [$aufgabe->fresh()->faellig_am->toDateString(), $aufgabe->fresh()->tage_vorher]);
    }

    public function test_wann_datum_mit_bezug_ende(): void
    {
        $this->assertSame('2026-12-13', Wann::datum(Carbon::parse('2026-12-05'), Carbon::parse('2026-12-06'), -7, 'ende')->toDateString());
        $this->assertSame('2027-02-21', Wann::datum(Carbon::parse('2027-02-13'), Carbon::parse('2027-02-14'), -7, 'ende')->toDateString());
        $this->assertSame('2027-12-04', Wann::datum(Carbon::parse('2027-12-04'), null, 0, 'ende')->toDateString());
        $this->assertSame('7 Tage nach Turnierende', Wann::text(-7, 'ende'));
    }

    public function test_migration_fuellt_bestehende_aufgaben(): void
    {
        $a = $this->turnier();
        $aufgabe = Aufgabe::create(['ausgabe_id' => $a->id, 'ressort_id' => Ressort::first()->id, 'titel' => 'Alt QQ', 'status' => 'offen', 'faellig_am' => '2026-11-28']);
        $migration = require database_path('migrations/2026_11_20_000800_faelligkeit_relativ.php');
        $migration->down();
        $migration->up();
        $row = DB::table('aufgaben')->where('id', $aufgabe->id)->first();
        $this->assertSame([7, 'beginn', '2026-11-28'], [(int) $row->tage_vorher, $row->bezug, substr($row->faellig_am, 0, 10)]);
    }

    public function test_nachher_wird_ab_turnierende_gezaehlt(): void
    {
        $a = $this->turnier('2026-12-05', '2026-12-06');
        $r = Ressort::first();
        $v = Vorlage::create(['ressort_id' => $r->id, 'titel' => 'Abrechnung QQ', 'tage_vorher' => -14, 'bezug' => 'beginn', 'aktiv' => true]);
        $nachher = Aufgabe::create(['ausgabe_id' => $a->id, 'ressort_id' => $r->id, 'vorlage_id' => $v->id, 'titel' => 'Abrechnung QQ', 'status' => 'offen', 'faellig_am' => '2026-12-19', 'tage_vorher' => -14, 'bezug' => 'beginn']);
        $amTag2 = Aufgabe::create(['ausgabe_id' => $a->id, 'ressort_id' => $r->id, 'titel' => 'Abbau QQ', 'status' => 'offen', 'faellig_am' => '2026-12-06', 'tage_vorher' => -1, 'bezug' => 'beginn']);
        $vorher = Aufgabe::create(['ausgabe_id' => $a->id, 'ressort_id' => $r->id, 'titel' => 'Vorher QQ', 'status' => 'offen', 'faellig_am' => '2026-11-21', 'tage_vorher' => 14, 'bezug' => 'beginn']);

        $migration = require database_path('migrations/2026_11_20_000900_nachher_ab_turnierende.php');
        $migration->up();

        $nachher->refresh();
        $this->assertSame([-13, 'ende', '2026-12-19'], [$nachher->tage_vorher, $nachher->bezug, $nachher->faellig_am->toDateString()]);
        $this->assertSame('13 Tage nach Turnierende', $nachher->wannText());
        $this->assertSame([0, 'ende', '2026-12-06'], [$amTag2->fresh()->tage_vorher, $amTag2->fresh()->bezug, $amTag2->fresh()->faellig_am->toDateString()]);
        $this->assertSame('am letzten Turniertag', $amTag2->fresh()->wannText());
        $this->assertSame([14, 'beginn'], [$vorher->fresh()->tage_vorher, $vorher->fresh()->bezug]);
        $this->assertSame([-13, 'ende'], [$v->fresh()->tage_vorher, $v->fresh()->bezug]);

        // Datum bleibt gleich, auch beim Neuberechnen
        $nachher->load('ausgabe')->rechneFaelligkeit();
        $this->assertSame('2026-12-19', $nachher->faellig_am->toDateString());
    }
}
