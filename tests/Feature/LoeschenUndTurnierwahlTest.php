<?php

namespace Tests\Feature;

use App\Models\Aufgabe;
use App\Models\Ausgabe;
use App\Models\Ressort;
use App\Models\Turnier;
use App\Models\Vorlage;

/** Aufgaben loeschen, klare Begriffe, Turnierwahl in der Kopfzeile. */
class LoeschenUndTurnierwahlTest extends OkTestCase
{
    protected function turnier(string $kurz, string $saison, string $datum): Ausgabe
    {
        return Ausgabe::create(['turnier_id' => Turnier::where('kurz', $kurz)->value('id'), 'saison' => $saison, 'titel' => $kurz.' '.$saison, 'datum_von' => $datum, 'status' => 'planung']);
    }

    public function test_aufgabe_loeschen_ohne_jahresplan(): void
    {
        $r = Ressort::first();
        $leitung = $this->person('mitglied', $r->kuerzel, 'leitung');
        $mitglied = $this->person('mitglied', $r->kuerzel);
        $a = $this->turnier('DEZ', '2030/31', '2030-12-07');
        // Alte Aufgabe aus der Zeit des Jahresplans: der Eintrag bleibt als alter Datenbestand unberuehrt
        $v = Vorlage::create(['ressort_id' => $r->id, 'titel' => 'Halle QQ', 'tage_vorher' => 30, 'aktiv' => true]);
        $eins = Aufgabe::create(['ausgabe_id' => $a->id, 'vorlage_id' => $v->id, 'ressort_id' => $r->id, 'titel' => 'Halle QQ', 'status' => 'offen']);

        // Loeschen ist fuer die Leitung sichtbar, fuer Mitglieder nicht; keine Jahresplan-Frage mehr
        $this->actingAs($leitung)->get(route('aufgaben.show', $eins))->assertOk()->assertSee('data-loeschen', false)
            ->assertDontSee('Jahresplan')->assertDontSee('aus_jahresplan', false);
        $this->actingAs($mitglied)->get(route('aufgaben.show', $eins))->assertOk()->assertDontSee('data-loeschen', false);
        $this->actingAs($mitglied)->delete(route('aufgaben.destroy', $eins))->assertForbidden();

        $this->actingAs($leitung)->delete(route('aufgaben.destroy', $eins), ['aus_jahresplan' => 1])
            ->assertRedirect(route('aufgaben.index', $a))->assertSessionHas('erfolg', 'Aufgabe gelöscht.');
        $this->assertNull(Aufgabe::find($eins->id));
        $this->assertTrue($v->fresh()->aktiv);
    }

    public function test_mitglied_loescht_eigene_aufgabe(): void
    {
        $r = Ressort::first();
        $ich = $this->person('mitglied', $r->kuerzel);
        $andere = $this->person('mitglied', $r->kuerzel);
        $a = $this->turnier('DEZ', '2030/31', '2030-12-07');
        $meine = Aufgabe::create(['ausgabe_id' => $a->id, 'ressort_id' => $r->id, 'titel' => 'Eigen QQ', 'status' => 'offen', 'verantwortlich_id' => $ich->id]);
        $fremde = Aufgabe::create(['ausgabe_id' => $a->id, 'ressort_id' => $r->id, 'titel' => 'Fremd QQ', 'status' => 'offen', 'verantwortlich_id' => $andere->id]);

        $this->actingAs($ich)->get(route('aufgaben.show', $meine))->assertOk()->assertSee('data-loeschen', false);
        // Fremde Aufgabe: kein Loeschen
        $this->actingAs($ich)->get(route('aufgaben.show', $fremde))->assertOk()->assertDontSee('data-loeschen', false);
        $this->actingAs($ich)->delete(route('aufgaben.destroy', $fremde))->assertForbidden();

        // Lesende Person darf auch eigene nicht loeschen
        $lesend = $this->person('lesend');
        $fremde->update(['verantwortlich_id' => $lesend->id]);
        $this->actingAs($lesend)->delete(route('aufgaben.destroy', $fremde))->assertForbidden();

        $this->actingAs($ich)->delete(route('aufgaben.destroy', $meine))->assertRedirect(route('aufgaben.index', $a));
        $this->assertNull(Aufgabe::find($meine->id));
    }

    public function test_bearbeiten_aendert_alten_jahresplan_nicht(): void
    {
        $r = Ressort::first();
        $ich = $this->person('mitglied', $r->kuerzel);
        $a = $this->turnier('DEZ', '2030/31', '2030-12-07');
        $v = Vorlage::create(['ressort_id' => $r->id, 'titel' => 'Plakat QQ', 'tage_vorher' => 30, 'aktiv' => true]);
        $meine = Aufgabe::create(['ausgabe_id' => $a->id, 'vorlage_id' => $v->id, 'ressort_id' => $r->id, 'titel' => 'Plakat QQ', 'status' => 'offen', 'verantwortlich_id' => $ich->id]);
        $basis = ['ressort_id' => $r->id, 'wann_gesendet' => 1, 'tage_vorher' => 30, 'bezug' => 'beginn'];

        $this->actingAs($ich)->get(route('aufgaben.show', $meine))->assertOk()->assertDontSee('data-wie-oft', false)->assertDontSee('Auch im Jahresplan übernehmen');
        $this->actingAs($ich)->patch(route('aufgaben.update', $meine), $basis + ['titel' => 'Plakat neu QQ', 'jahresplan_mit' => 1, 'wiederkehrend' => 'einmalig'])
            ->assertSessionHasNoErrors()->assertSessionHas('erfolg', 'Gespeichert.');
        $this->assertSame('Plakat neu QQ', $meine->fresh()->titel);
        $this->assertSame(['Plakat QQ', true], [$v->fresh()->titel, $v->fresh()->aktiv]);
        $this->assertSame(0, $v->versionen()->count());
    }

    public function test_begriffe_erklaeren_die_uebernahme(): void
    {
        $leitung = $this->person('mitglied', Ressort::first()->kuerzel, 'leitung');
        $this->turnier('DEZ', '2030/31', '2030-12-07');
        $this->actingAs($leitung)->get(route('ausgaben.index'))->assertOk()
            ->assertSee('So hängt alles zusammen')->assertSee('Neue Saison: Übernahme')->assertSee('Nicht übernehmen')
            ->assertDontSee('Wie oft kommt eine Aufgabe?')->assertDontSee('Jahresplan');
    }

    public function test_kopfzeile_turnierwahl(): void
    {
        $admin = $this->person('admin');
        $dez = $this->turnier('DEZ', '2030/31', today()->addDays(20)->toDateString());
        $feb = $this->turnier('FEB', '2030/31', today()->addDays(90)->toDateString());

        // Kein festes Datum mehr im Titel, dafuer die Turnierwahl mit dem naechsten Turnier
        $start = $this->actingAs($admin)->get(route('start'))->assertOk()->assertSee('data-turnierwahl', false)->assertSee('OK-TOOL');
        $start->assertSee('DEZ '.$dez->datum_von->format('Y'));

        // Wechsel auf der Aufgabenliste: gleiche Ansicht fuer das andere Turnier
        $this->actingAs($admin)->get(route('ausgaben.waehlen', ['ausgabe' => $feb, 'ansicht' => 'aufgaben.index']))->assertRedirect(route('aufgaben.index', $feb));
        $this->assertSame($feb->id, session(Ausgabe::WAHL));
        // Ohne turnierbezogene Ansicht zeigt danach auch die Startseite das gewaehlte Turnier
        $this->actingAs($admin)->get(route('start'))->assertSee('FEB '.$feb->datum_von->format('Y'));

        // Turnierseite oeffnen setzt die Wahl ebenfalls
        $this->actingAs($admin)->get(route('ausgaben.show', $dez))->assertOk();
        $this->assertSame($dez->id, session(Ausgabe::WAHL));

        // Fremde Ruecksprung-Adresse wird nicht verwendet
        $this->actingAs($admin)->withHeader('referer', 'https://example.org/x')->get(route('ausgaben.waehlen', $feb))->assertRedirect(route('start'));
    }
}
