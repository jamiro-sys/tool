<?php

namespace Tests\Feature;

use App\Models\Aufgabe;
use App\Models\Ausgabe;
use App\Models\Ressort;
use App\Models\Turnier;
use App\Support\Aufwand;
use App\Support\Dateiname;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Aufgaben erfassen: eine Aufgabe gehoert zu einem Turnier, ohne Frage "Wie oft?". */
class AufgabenErfassenTest extends OkTestCase
{
    private function turnier(): Ausgabe
    {
        return Ausgabe::create(['turnier_id' => Turnier::first()->id, 'saison' => '2026/27', 'titel' => 'Hallencup Test', 'datum_von' => today()->addDays(40), 'status' => 'planung']);
    }

    public function test_aufwand_text_in_stunden_und_minuten(): void
    {
        $this->assertSame('', Aufwand::text(null));
        $this->assertSame('0 Min.', Aufwand::text(0));
        $this->assertSame('15 Min.', Aufwand::text(0.25));
        $this->assertSame('2 Std.', Aufwand::text(2));
        $this->assertSame('1 Std. 30 Min.', Aufwand::text(1.5));
    }

    public function test_aufwand_mit_minuten_wird_gespeichert(): void
    {
        $a = $this->turnier();
        $r = Ressort::first();
        $aufgabe = Aufgabe::create(['ausgabe_id' => $a->id, 'ressort_id' => $r->id, 'titel' => 'Hallenwart anrufen', 'status' => 'offen', 'aufwand_geplant' => 0.25]);
        $this->assertSame(0.25, (float) $aufgabe->fresh()->aufwand_geplant);
        $this->actingAs($this->person('admin'))->get(route('aufgaben.show', $aufgabe))->assertOk()->assertSee('15 Min.');
    }

    public function test_titel_aus_dateiname(): void
    {
        $this->assertSame('Spielplan hallencup 2026', Dateiname::titel('spielplan_hallencup_2026.pdf'));
        $this->assertSame('Raiffeisen-Hallencup Plakat', Dateiname::titel('Raiffeisen-Hallencup Plakat (1).PNG'));
        $this->assertSame('Budget', Dateiname::titel('budget Kopie.xlsx'));

        Storage::fake('local');
        $this->actingAs($this->person('admin'))->post(route('dateien.speichern'), [
            'dateien' => [UploadedFile::fake()->create('helfer_liste_dez.pdf', 10), UploadedFile::fake()->create('preise-festzelt.pdf', 10)],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('dokumente', ['titel' => 'Helfer liste dez']);
        $this->assertDatabaseHas('dokumente', ['titel' => 'Preise-festzelt']);
    }

    public function test_wann_feld_zeigt_abstand(): void
    {
        $this->blade('<x-wann :tage="60" />')->assertSee('value="2"', false)->assertSee('value="60"', false)->assertSee('Monate')->assertSee('vor Turnierbeginn');
        $this->blade('<x-wann :tage="21" />')->assertSee('value="3"', false);
        $this->blade('<x-wann :tage="-3" bezug="ende" />')->assertSee('value="-3"', false)->assertSee('value="ende"', false);
        $this->blade('<x-wann :tage="null" aufgabe datum="2026-12-01" />')->assertSee('fixes Datum')->assertSee('value="2026-12-01"', false);
    }

    public function test_formular_ohne_wie_oft_mit_ganzer_saison(): void
    {
        $a = $this->turnier();
        $r = Ressort::first();
        $leitung = $this->person('mitglied', $r->kuerzel, 'leitung');

        $seite = $this->actingAs($leitung)->get(route('ressorts.show', [$r, 'tab' => 'aufgaben']))->assertOk();
        $seite->assertSee('modal-neue-aufgabe', false)->assertSee(route('aufgaben.store', $a), false)
            ->assertSee('Für die ganze Saison')->assertDontSee('Wie oft?')->assertDontSee('data-wie-oft', false)->assertDontSee('Jahresplan');

        $zurueck = route('ressorts.show', [$r, 'tab' => 'aufgaben'], false);
        $this->actingAs($leitung)->post(route('aufgaben.store', $a), ['titel' => 'Sponsoren QQQ', 'ressort_id' => $r->id, 'saison_aufgabe' => 1, 'zurueck' => $zurueck])
            ->assertRedirect($zurueck)->assertSessionHas('erfolg', 'Aufgabe erstellt.');
        $aufgabe = Aufgabe::where('titel', 'Sponsoren QQQ')->first();
        $this->assertTrue($aufgabe->saison_aufgabe);
        $this->assertNull($aufgabe->vorlage_id);

        // Alte Felder werden ignoriert, es entsteht kein Jahresplan-Eintrag
        $this->actingAs($leitung)->post(route('aufgaben.store', $a), ['titel' => 'Alt QQQ', 'ressort_id' => $r->id, 'wiederkehrend' => 'jedes_jahr', 'haeufigkeit' => 'saison'])->assertSessionHasNoErrors();
        $this->assertFalse(Aufgabe::where('titel', 'Alt QQQ')->first()->saison_aufgabe);
        $this->assertSame(0, \App\Models\Vorlage::count());

        // Bearbeiten: Haekchen weg, ganze Saison wieder aus
        $this->actingAs($leitung)->patch(route('aufgaben.update', $aufgabe), ['titel' => 'Sponsoren QQQ', 'saison_aufgabe' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($aufgabe->fresh()->saison_aufgabe);
        // Statuswechsel aus der Liste aendert das Haekchen nicht
        $aufgabe->refresh()->update(['saison_aufgabe' => true]);
        $this->actingAs($leitung)->patch(route('aufgaben.update', $aufgabe), ['status' => 'in_arbeit'])->assertSessionHasNoErrors();
        $this->assertTrue($aufgabe->fresh()->saison_aufgabe);

        // Fremde Ruecksprung-Adressen werden ignoriert
        $this->actingAs($leitung)->post(route('aufgaben.store', $a), ['titel' => 'Weg QQQ', 'ressort_id' => $r->id, 'zurueck' => '//boese.example'])
            ->assertRedirect(route('aufgaben.show', Aufgabe::where('titel', 'Weg QQQ')->first()));

        // Lesende sehen keinen Knopf
        $this->actingAs($this->person('lesend'))->get(route('ressorts.show', [$r, 'tab' => 'aufgaben']))->assertDontSee('modal-neue-aufgabe', false);
    }

    public function test_detail_ohne_jahresplan(): void
    {
        $a = $this->turnier();
        $r = Ressort::first();
        $aufgabe = Aufgabe::create(['ausgabe_id' => $a->id, 'ressort_id' => $r->id, 'titel' => 'Detail QQQ', 'status' => 'offen', 'saison_aufgabe' => true]);
        $this->actingAs($this->person('admin'))->get(route('aufgaben.show', $aufgabe))->assertOk()
            ->assertSee('Gilt für')->assertSee('Ganze Saison 2026/27')
            ->assertDontSee('Jahresplan')->assertDontSee('Wie oft')->assertDontSee('aus_jahresplan', false);
    }
}
