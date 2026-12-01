<?php

namespace Tests\Feature;

use App\Models\Ausgabe;
use App\Models\Aufgabe;
use App\Models\Erkenntnis;
use App\Models\Halle;
use App\Models\Ressort;
use App\Models\Turnier;

class AusgabeTest extends OkTestCase
{
    public function test_einzelnes_turnier_ohne_aufgabenvorschlaege(): void
    {
        $admin = $this->person('admin');
        $dez = Turnier::where('kurz', 'DEZ')->first();

        $this->actingAs($admin)->get(route('ausgaben.create', ['turnier_id' => $dez->id]))
            ->assertOk()->assertSee('Einzelnes Turnier anlegen')->assertDontSee('Jahresplan');

        // Saison und Titel ergeben sich aus dem Datum, Halle aus der Turnierart
        $this->actingAs($admin)->post(route('ausgaben.store'), ['turnier_id' => $dez->id, 'datum_von' => '2027-12-04', 'datum_bis' => '2027-12-05', 'halle_id' => ''])
            ->assertSessionHasNoErrors();
        $ausgabe = Ausgabe::firstOrFail();
        $this->assertSame(['2027/28', 'Hallencup Dezember 2027/28', $dez->halle_id], [$ausgabe->saison, $ausgabe->titel, $ausgabe->halle_id]);
        $this->assertSame(0, $ausgabe->aufgaben()->count());

        // Eigene Angaben gehen vor
        $halle = Halle::orderByDesc('id')->first();
        $this->actingAs($admin)->post(route('ausgaben.store'), ['turnier_id' => $dez->id, 'datum_von' => '2028-12-02', 'saison' => '2028/29', 'titel' => 'Jubiläum', 'halle_id' => $halle->id])
            ->assertRedirect(route('uebernahme.index', '2028-29'));
        $this->assertSame($halle->id, Ausgabe::where('titel', 'Jubiläum')->value('halle_id'));

        $this->actingAs($admin)->post(route('ausgaben.store'), ['turnier_id' => $dez->id, 'datum_von' => '2028-12-02', 'datum_bis' => '2028-12-01'])->assertSessionHasErrors('datum_bis');
    }

    public function test_mitglied_darf_keine_ausgabe_erstellen(): void
    {
        $this->actingAs($this->person('mitglied', 'FIN'))->get(route('ausgaben.create'))->assertForbidden();
    }

    public function test_erkenntnis_fuers_naechste_mal(): void
    {
        $leitung = $this->person('mitglied', 'KOM', 'leitung');
        $ausgabe = Ausgabe::create(['turnier_id' => Turnier::first()->id, 'saison' => '2026/27', 'titel' => 'X', 'datum_von' => '2026-12-05', 'status' => 'rueckblick']);
        $aufgabe = Aufgabe::create(['ausgabe_id' => $ausgabe->id, 'ressort_id' => $leitung->ressorts->first()->id, 'titel' => 'Programmheft', 'faellig_am' => '2026-11-21', 'status' => 'erledigt']);

        $this->actingAs($leitung)->get(route('ausgaben.rueckblick', $ausgabe))->assertOk()
            ->assertSee('Nächstes Mal anders')->assertSee('Braucht es nicht mehr')->assertDontSee('Jahresplan')->assertDontSee('Kommt wieder?');
        $this->actingAs($leitung)->post(route('erkenntnisse.store'), ['aufgabe_id' => $aufgabe->id, 'text' => 'Früher drucken', 'vorschlag' => 'anpassen'])
            ->assertRedirect()->assertSessionHas('erfolg');

        $e = Erkenntnis::firstOrFail();
        $this->assertSame([$aufgabe->id, $ausgabe->id, $aufgabe->ressort_id], [$e->aufgabe_id, $e->ausgabe_id, $e->ressort_id]);
        $this->actingAs($leitung)->get(route('ausgaben.rueckblick', $ausgabe))->assertSee('Früher drucken');
        $this->actingAs($leitung)->get(route('aufgaben.show', $aufgabe))->assertSee('Früher drucken')->assertSee('Nächstes Mal anders');

        // Verwerfen: wer sie geschrieben hat oder die Leitung
        $fremd = $this->person('mitglied', Ressort::where('kuerzel', 'FIN')->value('kuerzel'));
        $this->actingAs($fremd)->delete(route('erkenntnisse.destroy', $e))->assertForbidden();
        $this->actingAs($leitung)->delete(route('erkenntnisse.destroy', $e))->assertRedirect();
        $this->assertSame(0, Erkenntnis::count());
    }
}
