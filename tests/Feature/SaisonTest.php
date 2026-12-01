<?php

namespace Tests\Feature;

use App\Models\Aufgabe;
use App\Models\Ausgabe;
use App\Models\Ressort;
use App\Models\Turnier;
use App\Support\Saison;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;

/** Dezember und Februar gehoeren zu einer Saison; neue Saison eroeffnen; Aufgaben fuer die ganze Saison. */
class SaisonTest extends OkTestCase
{
    protected function dez(): Turnier
    {
        return Turnier::where('kurz', 'DEZ')->firstOrFail();
    }

    protected function feb(): Turnier
    {
        return Turnier::where('kurz', 'FEB')->firstOrFail();
    }

    public function test_saison_rechnung(): void
    {
        $this->assertSame('2027/28', Saison::fuer(Carbon::parse('2027-12-04')));
        $this->assertSame('2027/28', Saison::fuer(Carbon::parse('2028-02-12')));
        $this->assertSame('2027/28', Saison::fuer(Carbon::parse('2027-07-01')));
        $this->assertSame('2026/27', Saison::fuer(Carbon::parse('2027-06-30')));
        $this->assertSame('2028/29', Saison::naechste('2027/28'));
        $this->assertSame('2099/00', Saison::naechste('2098/99'));
        $this->assertSame('2027-28', Saison::slug('2027/28'));
        $this->assertSame('2027/28', Saison::ausSlug('2027-28'));
        $this->assertNull(Saison::ausSlug('2027'));

        // Vorherige Saison: die letzte mit Turnieren, auch wenn eine Saison dazwischen fehlt
        $this->assertNull(Saison::vorherige('2027/28'));
        Ausgabe::create(['turnier_id' => $this->dez()->id, 'saison' => '2024/25', 'titel' => 'Alt', 'datum_von' => '2024-12-07']);
        Ausgabe::create(['turnier_id' => $this->dez()->id, 'saison' => '2027/28', 'titel' => 'Neu', 'datum_von' => '2027-12-04']);
        $this->assertSame('2024/25', Saison::vorherige('2027/28'));
        $this->assertNull(Saison::vorherige('2024/25'));
        $this->assertSame('2027/28', Saison::neueste());
    }

    public function test_neue_saison_in_einem_ablauf(): void
    {
        Notification::fake();
        $admin = $this->person('admin');
        Ausgabe::create(['turnier_id' => $this->dez()->id, 'saison' => '2026/27', 'titel' => 'Dez 26', 'datum_von' => '2026-12-05', 'datum_bis' => '2026-12-06', 'status' => 'planung']);
        Ausgabe::create(['turnier_id' => $this->feb()->id, 'saison' => '2026/27', 'titel' => 'Feb 27', 'datum_von' => '2027-02-13', 'datum_bis' => '2027-02-14', 'status' => 'planung']);

        // Nur Admin, Vorschlag: naechste Saison, gleicher Wochentag ein Jahr spaeter
        $this->actingAs($this->person('mitglied'))->get(route('saison.create'))->assertForbidden();
        $this->actingAs($admin)->get(route('saison.create'))->assertOk()
            ->assertSee('value="2027/28"', false)->assertSee('value="2027-12-04"', false)->assertSee('value="2028-02-12"', false);

        // Datum ausserhalb der Saison wird abgelehnt
        $this->actingAs($admin)->post(route('saison.store'), ['saison' => '2027/28', 'turniere' => [
            $this->dez()->id => ['mit' => 1, 'datum_von' => '2028-12-02'],
        ]])->assertSessionHasErrors('turniere.'.$this->dez()->id.'.datum_von');

        // Februar zuerst eingegeben: beide Turniere entstehen sofort, danach geht es zur Uebernahme
        $this->actingAs($admin)->post(route('saison.store'), ['saison' => '2027/28', 'turniere' => [
            $this->feb()->id => ['mit' => 1, 'datum_von' => '2028-02-12', 'datum_bis' => '2028-02-13'],
            $this->dez()->id => ['mit' => 1, 'datum_von' => '2027-12-04', 'datum_bis' => '2027-12-05'],
        ]])->assertRedirect(route('uebernahme.index', '2027-28'))->assertSessionHas('erfolg');

        $neu = Ausgabe::where('saison', '2027/28')->orderBy('datum_von')->get();
        $this->assertSame(['Hallencup Dezember 2027/28', 'Hallencup Februar 2027/28'], $neu->pluck('titel')->all());
        $this->assertSame([$this->dez()->halle_id, 'planung'], [$neu->first()->halle_id, $neu->first()->status]);
        $this->assertSame(0, Aufgabe::count());

        // Nochmals dieselbe Turnierart in derselben Saison geht nicht
        $this->actingAs($admin)->post(route('saison.store'), ['saison' => '2027/28', 'turniere' => [
            $this->dez()->id => ['mit' => 1, 'datum_von' => '2027-12-11'],
        ]])->assertSessionHasErrors('turniere.'.$this->dez()->id.'.datum_von');

        $this->actingAs($admin)->get(route('ausgaben.index'))->assertOk()->assertSeeInOrder(['2027/28', 'Übernahme', '2026/27']);
    }

    public function test_aufgabe_fuer_die_ganze_saison_erscheint_in_beiden_turnieren(): void
    {
        $admin = $this->person('admin');
        $r = Ressort::first();
        $feb = Ausgabe::create(['turnier_id' => $this->feb()->id, 'saison' => '2027/28', 'titel' => 'Feb 28', 'datum_von' => '2028-02-12', 'status' => 'planung']);
        $dez = Ausgabe::create(['turnier_id' => $this->dez()->id, 'saison' => '2027/28', 'titel' => 'Dez 27', 'datum_von' => today()->addDays(30), 'status' => 'planung']);
        $aufgabe = Aufgabe::create(['ausgabe_id' => $feb->id, 'ressort_id' => $r->id, 'titel' => 'Sponsoren anfragen QQ', 'status' => 'offen', 'saison_aufgabe' => true]);

        // Im Dezember erscheint sie im Block "Fuer die ganze Saison"
        $this->actingAs($admin)->get(route('aufgaben.index', $dez))->assertOk()->assertSee('Für die ganze Saison 2027/28')->assertSee('Sponsoren anfragen QQ');
        $this->actingAs($admin)->get(route('ausgaben.show', $dez))->assertOk()->assertSee('1 Aufgabe für die ganze Saison offen');
        $this->actingAs($admin)->get(route('aufgaben.show', $aufgabe))->assertSee('Ganze Saison 2027/28');
    }

    public function test_erinnerung_fuer_saison_aufgabe_solange_saison_laeuft(): void
    {
        Notification::fake();
        $r = Ressort::first();
        $m = $this->person('mitglied', $r->kuerzel);
        $dez = Ausgabe::create(['turnier_id' => $this->dez()->id, 'saison' => '2030/31', 'titel' => 'Dez lange vorbei', 'datum_von' => today()->subDays(80), 'status' => 'rueckblick']);
        Ausgabe::create(['turnier_id' => $this->feb()->id, 'saison' => '2030/31', 'titel' => 'Feb bald', 'datum_von' => today()->addDays(10), 'status' => 'planung']);
        Aufgabe::create(['ausgabe_id' => $dez->id, 'ressort_id' => $r->id, 'titel' => 'Saison QQ', 'status' => 'offen', 'saison_aufgabe' => true, 'verantwortlich_id' => $m->id, 'faellig_am' => today()->subDay()]);
        Aufgabe::create(['ausgabe_id' => $dez->id, 'ressort_id' => $r->id, 'titel' => 'Nur Dez QQ', 'status' => 'offen', 'verantwortlich_id' => $m->id, 'faellig_am' => today()->subDay()]);

        $this->artisan('ok:erinnerungen')->assertSuccessful();
        $this->assertNotNull(Aufgabe::where('titel', 'Saison QQ')->value('erinnert_am'));
        $this->assertNull(Aufgabe::where('titel', 'Nur Dez QQ')->value('erinnert_am'));
    }

    public function test_turnierart_name_und_kuerzel_eindeutig(): void
    {
        $admin = $this->person('admin');
        $this->actingAs($admin)->post(route('admin.turniere.speichern'), ['name' => 'Hallencup Februar', 'kurz' => 'XYZ'])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post(route('admin.turniere.speichern'), ['name' => 'Hallencup Ostern', 'kurz' => 'FEB'])->assertSessionHasErrors('kurz');
        $this->actingAs($admin)->post(route('admin.turniere.speichern'), ['name' => 'Hallencup Ostern', 'kurz' => 'OST'])->assertSessionHasNoErrors();
    }
}
