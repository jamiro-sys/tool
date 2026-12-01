<?php

namespace Tests\Feature;

use App\Models\Aufgabe;
use App\Models\Ausgabe;
use App\Models\Erkenntnis;
use App\Models\Ressort;
use App\Models\SaisonUebernahme;
use App\Models\Turnier;
use App\Models\User;
use App\Models\Vorlage;
use App\Notifications\Hinweis;
use Illuminate\Support\Facades\Notification;

/** Saison-Uebernahme: jedes Ressort waehlt, welche Aufgaben der letzten Saison wieder kommen. */
class UebernahmeTest extends OkTestCase
{
    protected User $admin;

    protected User $leitung;

    protected User $mitglied;

    protected Ressort $fw;

    protected Ressort $spb;

    /** @var array<string, Aufgabe> */
    protected array $alt = [];

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->admin = $this->person('admin');
        $this->leitung = $this->person('mitglied', 'FW', 'leitung');
        $this->mitglied = $this->person('mitglied', 'FW');
        $this->fw = Ressort::where('kuerzel', 'FW')->firstOrFail();
        $this->spb = Ressort::where('kuerzel', 'SPB')->firstOrFail();
        $spbLeitung = $this->person('mitglied', 'SPB', 'leitung');
        $weg = $this->person('mitglied', 'FW');
        $weg->update(['aktiv' => false]);

        $dez = Ausgabe::create(['turnier_id' => $this->turnierart('DEZ')->id, 'saison' => '2026/27', 'titel' => 'Hallencup Dezember 2026/27', 'datum_von' => '2026-12-05', 'datum_bis' => '2026-12-06', 'status' => 'rueckblick']);
        $feb = Ausgabe::create(['turnier_id' => $this->turnierart('FEB')->id, 'saison' => '2026/27', 'titel' => 'Hallencup Februar 2026/27', 'datum_von' => '2027-02-13', 'datum_bis' => '2027-02-14', 'status' => 'planung']);
        // Bestehende Aufgabe aus der Zeit des Jahresplans (vorlage_id gesetzt)
        $vorlage = Vorlage::create(['ressort_id' => $this->fw->id, 'titel' => 'Getränke bestellen', 'tage_vorher' => 14, 'aktiv' => true]);

        $this->alt['getraenke'] = Aufgabe::create(['ausgabe_id' => $dez->id, 'vorlage_id' => $vorlage->id, 'ressort_id' => $this->fw->id, 'titel' => 'Getränke bestellen QQ',
            'beschreibung' => 'Für beide Tage', 'anleitung' => 'Mengen vom letzten Mal', 'tage_vorher' => 14, 'bezug' => 'beginn', 'faellig_am' => '2026-11-21',
            'checkliste' => [['text' => 'Offerte', 'erledigt' => true], ['text' => 'Bestellen', 'erledigt' => true]], 'prioritaet' => 'hoch',
            'aufwand_geplant' => 2, 'aufwand_effektiv' => 3, 'status' => 'erledigt', 'verantwortlich_id' => $this->mitglied->id, 'begleitung_id' => $this->leitung->id]);
        $this->alt['hygiene'] = Aufgabe::create(['ausgabe_id' => $dez->id, 'ressort_id' => $this->fw->id, 'titel' => 'Hygienekonzept QQ', 'tage_vorher' => 30, 'bezug' => 'beginn', 'status' => 'entfaellt']);
        $this->alt['abrechnung'] = Aufgabe::create(['ausgabe_id' => $feb->id, 'ressort_id' => $this->fw->id, 'titel' => 'Abrechnung Feb QQ', 'tage_vorher' => -7, 'bezug' => 'ende', 'aufwand_geplant' => 1, 'status' => 'offen', 'verantwortlich_id' => $weg->id]);
        $this->alt['sponsoren'] = Aufgabe::create(['ausgabe_id' => $dez->id, 'ressort_id' => $this->fw->id, 'titel' => 'Lieferanten anfragen QQ', 'faellig_am' => '2026-09-06', 'saison_aufgabe' => true, 'status' => 'erledigt']);
        $this->alt['spielplan'] = Aufgabe::create(['ausgabe_id' => $dez->id, 'ressort_id' => $this->spb->id, 'titel' => 'Spielplan QQ', 'tage_vorher' => 14, 'bezug' => 'beginn', 'status' => 'erledigt', 'verantwortlich_id' => $spbLeitung->id]);

        Erkenntnis::create(['ressort_id' => $this->fw->id, 'ausgabe_id' => $dez->id, 'aufgabe_id' => $this->alt['getraenke']->id, 'user_id' => $this->leitung->id, 'text' => 'Mineralwasser 20 % mehr', 'vorschlag' => 'anpassen']);
        // Alte Erkenntnis, die nur am Jahresplan-Eintrag haengt
        Erkenntnis::create(['ressort_id' => $this->fw->id, 'vorlage_id' => $vorlage->id, 'user_id' => $this->leitung->id, 'text' => 'Lieferant wechseln', 'vorschlag' => 'anpassen']);
    }

    protected function turnierart(string $kurz): Turnier
    {
        return Turnier::where('kurz', $kurz)->firstOrFail();
    }

    /** Neue Saison eroeffnen, zuerst nur mit Dezember. */
    protected function eroeffnen(): Ausgabe
    {
        $this->actingAs($this->admin)->post(route('saison.store'), ['saison' => '2027/28', 'turniere' => [
            $this->turnierart('DEZ')->id => ['mit' => 1, 'datum_von' => '2027-12-04', 'datum_bis' => '2027-12-05'],
            $this->turnierart('FEB')->id => ['mit' => 0],
        ]])->assertRedirect(route('uebernahme.index', '2027-28'));

        return Ausgabe::where('saison', '2027/28')->firstOrFail();
    }

    public function test_saison_eroeffnen_benachrichtigt_ressortleitungen(): void
    {
        $neu = $this->eroeffnen();
        $this->assertSame('Hallencup Dezember 2027/28', $neu->titel);

        $link = route('uebernahme.ressort', ['2027-28', $this->fw]);
        Notification::assertSentTo($this->leitung, Hinweis::class, fn ($n) => $n->ereignis === 'ausgabe' && $n->url === $link && str_contains($n->text, '2026/27'));
        Notification::assertNotSentTo($this->leitung, Hinweis::class, fn ($n) => str_contains($n->titel, 'geplant'));
        Notification::assertSentTo($this->mitglied, Hinweis::class, fn ($n) => $n->titel === 'Saison 2027/28 geplant' && $n->url === route('uebernahme.index', '2027-28'));
        Notification::assertNotSentTo($this->admin, Hinweis::class);

        // Uebersicht: alle Ressorts mit Stand, Leitung sieht nur den eigenen Knopf
        $seite = $this->actingAs($this->leitung)->get(route('uebernahme.index', '2027-28'))->assertOk();
        $seite->assertSee('Saison 2027/28')->assertSee('Festwirtschaft')->assertSee('Spielbetrieb')->assertSee('Noch offen')->assertSee('Nichts zu übernehmen')
            ->assertSee($link, false)->assertDontSee(route('uebernahme.ressort', ['2027-28', $this->spb]), false);
        $this->actingAs($this->admin)->get(route('uebernahme.index', '2027-28'))
            ->assertSee($link, false)->assertSee(route('uebernahme.ressort', ['2027-28', $this->spb]), false);
        // Menue und unbekannte Saison
        $this->actingAs($this->mitglied)->get(route('uebernahme.start'))->assertRedirect(route('uebernahme.index', '2027-28'));
        $this->actingAs($this->mitglied)->get(route('uebernahme.index', '2031-32'))->assertNotFound();
    }

    public function test_rechte_auf_der_auswahl(): void
    {
        $this->eroeffnen();
        $fw = route('uebernahme.ressort', ['2027-28', $this->fw]);

        $this->actingAs($this->mitglied)->get($fw)->assertForbidden();
        $this->actingAs($this->mitglied)->post($fw, ['wahl' => [$this->alt['getraenke']->id => ['nehmen' => 1]]])->assertForbidden();
        $this->actingAs($this->leitung)->get(route('uebernahme.ressort', ['2027-28', $this->spb]))->assertForbidden();
        $this->actingAs($this->leitung)->get($fw)->assertOk()->assertDontSee('Spielplan QQ');
        $this->actingAs($this->admin)->get(route('uebernahme.ressort', ['2027-28', $this->spb]))->assertOk()->assertSee('Spielplan QQ');
        $this->assertSame(0, Aufgabe::whereNotNull('herkunft_id')->count());
    }

    public function test_auswahl_zeigt_letzte_saison_mit_hinweisen(): void
    {
        $this->eroeffnen();
        $seite = $this->actingAs($this->leitung)->get(route('uebernahme.ressort', ['2027-28', $this->fw]))->assertOk();
        $html = $seite->getContent();

        $seite->assertSeeInOrder(['Hallencup Dezember', 'Getränke bestellen QQ', 'Hallencup Februar', 'Abrechnung Feb QQ', 'Für die ganze Saison', 'Lieferanten anfragen QQ'])
            ->assertSee('2 Wochen vor Turnierbeginn')->assertSee('neu am 20.11.2027')->assertSee('7 Tage nach Turnierende')
            ->assertSee('Fürs nächste Mal')->assertSee('Mineralwasser 20 % mehr')->assertSee('Lieferant wechseln')
            ->assertSee($this->mitglied->name)->assertSee('In der Saison 2027/28 gibt es dieses Turnier noch nicht');

        // Vorgewaehlt ausser "entfaellt"; Person vom letzten Mal, wenn noch aktiv
        $this->assertMatchesRegularExpression('/name="wahl\['.$this->alt['getraenke']->id.'\]\[nehmen\]" value="1"[^>]*checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/name="wahl\['.$this->alt['hygiene']->id.'\]\[nehmen\]" value="1"[^>]*checked/', $html);
        $this->assertMatchesRegularExpression('/<option value="'.$this->mitglied->id.'" selected/', $html);
        // Februar fehlt in der neuen Saison: keine Auswahl moeglich
        $this->assertStringNotContainsString('name="wahl['.$this->alt['abrechnung']->id.'][nehmen]"', $html);
    }

    public function test_uebernehmen_kopiert_ohne_doppelte(): void
    {
        $neu = $this->eroeffnen();
        $url = route('uebernahme.ressort', ['2027-28', $this->fw]);
        $wahl = [
            $this->alt['getraenke']->id => ['nehmen' => 1, 'verantwortlich_id' => $this->mitglied->id],
            $this->alt['hygiene']->id => ['nehmen' => 0],
            $this->alt['abrechnung']->id => ['nehmen' => 1],
            $this->alt['sponsoren']->id => ['nehmen' => 1, 'verantwortlich_id' => ''],
            $this->alt['spielplan']->id => ['nehmen' => 1],
        ];
        $this->actingAs($this->leitung)->post($url, ['wahl' => $wahl])
            ->assertRedirect(route('uebernahme.index', '2027-28'))->assertSessionHas('erfolg', fn ($m) => str_contains($m, '2 Aufgaben übernommen') && str_contains($m, 'weil ihr Turnier in dieser Saison fehlt'));

        $kopie = Aufgabe::where('herkunft_id', $this->alt['getraenke']->id)->firstOrFail();
        $this->assertSame($neu->id, $kopie->ausgabe_id);
        $this->assertSame(['Getränke bestellen QQ', 'Für beide Tage', 'Mengen vom letzten Mal', 'hoch'], [$kopie->titel, $kopie->beschreibung, $kopie->anleitung, $kopie->prioritaet]);
        $this->assertSame([['text' => 'Offerte', 'erledigt' => false], ['text' => 'Bestellen', 'erledigt' => false]], $kopie->checkliste);
        $this->assertSame(['2027-11-20', 14, 'beginn'], [$kopie->faellig_am->toDateString(), $kopie->tage_vorher, $kopie->bezug]);
        $this->assertSame([3.0, null, 'offen', $this->mitglied->id, null, null], [$kopie->aufwand_geplant, $kopie->aufwand_effektiv, $kopie->status, $kopie->verantwortlich_id, $kopie->begleitung_id, $kopie->vorlage_id]);
        $this->assertSame($this->fw->id, $kopie->ressort_id);

        // Fixes Datum der Saison-Aufgabe wird als Abstand zum Turnierbeginn uebernommen
        $saison = Aufgabe::where('herkunft_id', $this->alt['sponsoren']->id)->firstOrFail();
        $this->assertTrue($saison->saison_aufgabe);
        $this->assertSame([$neu->id, 90, '2027-09-05', null], [$saison->ausgabe_id, $saison->tage_vorher, $saison->faellig_am->toDateString(), $saison->verantwortlich_id]);

        // Entfallen, fehlendes Turnier und fremdes Ressort: nichts erstellt
        $this->assertSame(2, Aufgabe::whereNotNull('herkunft_id')->count());
        $abschluss = SaisonUebernahme::where('saison', '2027/28')->where('ressort_id', $this->fw->id)->firstOrFail();
        $this->assertSame([2, $this->leitung->id], [$abschluss->anzahl, $abschluss->user_id]);
        Notification::assertSentTo($this->mitglied, Hinweis::class, fn ($n) => $n->ereignis === 'zugewiesen' && $n->titel === 'Neue Aufgabe: Getränke bestellen QQ');

        // Zweites Absenden: keine Doppelten, Seite zeigt "uebernommen"
        $this->actingAs($this->leitung)->post($url, ['wahl' => $wahl])->assertSessionHas('erfolg', fn ($m) => str_contains($m, 'keine neuen Aufgaben'));
        $this->assertSame(2, Aufgabe::whereNotNull('herkunft_id')->count());
        $this->actingAs($this->leitung)->get($url)->assertSee('übernommen')->assertSee('Abgeschlossen am');
        $this->actingAs($this->leitung)->get(route('uebernahme.index', '2027-28'))->assertSee('Abgeschlossen')->assertSee('Ergänzen');
        $this->actingAs($this->leitung)->get(route('aufgaben.show', $kopie))->assertSee('übernommen aus')->assertSee('Hallencup Dezember 2026/27');

        // Februar spaeter anlegen: jetzt laesst sich die Februar-Aufgabe nachtraeglich uebernehmen
        $this->actingAs($this->admin)->post(route('ausgaben.store'), ['turnier_id' => $this->turnierart('FEB')->id, 'datum_von' => '2028-02-12', 'datum_bis' => '2028-02-13'])
            ->assertRedirect(route('uebernahme.index', '2027-28'));
        $this->actingAs($this->leitung)->post($url, ['wahl' => $wahl]);
        $feb = Aufgabe::where('herkunft_id', $this->alt['abrechnung']->id)->firstOrFail();
        $this->assertSame(['Hallencup Februar 2027/28', '2028-02-20', -7, 'ende', null], [$feb->ausgabe->titel, $feb->faellig_am->toDateString(), $feb->tage_vorher, $feb->bezug, $feb->verantwortlich_id]);
        $this->assertSame(3, $abschluss->fresh()->anzahl);
    }

    public function test_admin_uebernimmt_fuer_jedes_ressort(): void
    {
        $neu = $this->eroeffnen();
        $this->actingAs($this->admin)->post(route('uebernahme.ressort', ['2027-28', $this->spb]), ['wahl' => [$this->alt['spielplan']->id => ['nehmen' => 1]]])->assertRedirect();
        $this->assertSame($neu->id, Aufgabe::where('herkunft_id', $this->alt['spielplan']->id)->value('ausgabe_id'));
        // Nichts gewaehlt: trotzdem abgeschlossen
        $this->actingAs($this->admin)->post(route('uebernahme.ressort', ['2027-28', $this->fw]), [])->assertRedirect();
        $this->assertSame(0, SaisonUebernahme::where('ressort_id', $this->fw->id)->value('anzahl'));
        $this->assertNotNull(SaisonUebernahme::where('ressort_id', $this->fw->id)->value('abgeschlossen_am'));
    }

    public function test_alte_jahresplan_adressen_leiten_weiter(): void
    {
        $this->actingAs($this->mitglied)->get('/admin/vorlagen')->assertRedirect(route('uebernahme.start'));
        $this->actingAs($this->mitglied)->get('/admin/vorlagen/3/bearbeiten')->assertRedirect(route('uebernahme.start'));
        $this->get('/vorlagen/neu')->assertRedirect('/admin/vorlagen/neu');
        // Ohne neue Saison fuehrt das Menue zur neuesten Saison, dort gibt es nichts zu uebernehmen
        $this->actingAs($this->mitglied)->get(route('uebernahme.start'))->assertRedirect(route('uebernahme.index', '2026-27'));
        $this->actingAs($this->mitglied)->get(route('uebernahme.index', '2026-27'))->assertOk()->assertSee('Nichts zu übernehmen');
    }
}
