<?php

namespace Tests\Feature;

use App\Models\Ausgabe;
use App\Models\Dokument;
use App\Models\Halle;
use App\Models\Sponsor;
use App\Models\Turnier;
use App\Models\Verknuepfung;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Oeffentliche Turnierwebseite unter der Hauptadresse, OK-Tool unter /admin. */
class WebseiteTest extends OkTestCase
{
    protected function turnier(array $werte = []): Ausgabe
    {
        $halle = Halle::create(['name' => 'Halle QQ', 'ort' => 'Altnau', 'adresse' => 'Schulweg 1', 'hallenwart' => 'Geheim Hallenwart', 'notizen' => 'Interne Hallennotiz']);

        return Ausgabe::create($werte + ['turnier_id' => Turnier::where('kurz', 'DEZ')->value('id'), 'halle_id' => $halle->id, 'saison' => '2030/31', 'titel' => 'Dez QQ',
            'datum_von' => today()->addDays(20), 'datum_bis' => today()->addDays(21), 'status' => 'planung', 'notizen' => 'Interne Turniernotiz']);
    }

    public function test_leere_webseite_ohne_anmeldung(): void
    {
        foreach (['webseite.start', 'webseite.spielplan', 'webseite.infos', 'webseite.sponsoren', 'webseite.kontakt'] as $r) {
            $this->get(route($r))->assertOk()->assertSee('data-webseite', false)->assertSee('Login');
        }
        $this->get(route('webseite.start'))->assertSee('Die nächsten Turnierdaten folgen');
        $this->get(route('webseite.kontakt'))->assertSee('Die Kontaktangaben folgen');
    }

    public function test_tool_liegt_unter_admin_und_alte_links_leiten_weiter(): void
    {
        $this->assertSame(url('/admin'), route('start'));
        $this->assertSame(url('/admin/anmelden'), route('anmelden'));
        $this->assertSame(url('/admin/verwaltung/personen'), route('admin.personen'));
        $this->get('/admin')->assertRedirect(route('anmelden'));

        // Alte Adressen aus Mails
        $this->get('/aufgaben/5')->assertStatus(301)->assertRedirect('/admin/aufgaben/5');
        $this->get('/anmelden')->assertStatus(301)->assertRedirect('/admin/anmelden');
        $this->get('/ausgaben/3/aufgaben?ansicht=board')->assertRedirect('/admin/ausgaben/3/aufgaben?ansicht=board');
        $this->get('/admin/personen')->assertStatus(301)->assertRedirect('/admin/verwaltung/personen');
        $this->get('/gibtsnicht')->assertNotFound();

        // Login-Reiter fuehrt ins Tool
        $this->get(route('webseite.start'))->assertSee('href="'.route('start').'"', false);
        $this->actingAs($this->person('mitglied'))->get(route('webseite.start'))->assertSee('Zum OK-Tool');
    }

    public function test_turniere_nur_freigegeben_und_ohne_interne_daten(): void
    {
        $a = $this->turnier(['webseite_text' => 'Junioren E und F']);
        $a->verknuepfungen()->create(['titel' => 'Spielplan', 'url' => 'https://www.turnieragenda.ch/qq', 'werkzeug' => 'turnieragenda']);
        $versteckt = $this->turnier(['titel' => 'Feb QQ', 'turnier_id' => Turnier::where('kurz', 'FEB')->value('id'), 'auf_webseite' => false, 'datum_von' => today()->addDays(80), 'datum_bis' => null]);

        $seite = $this->get(route('webseite.start'))->assertOk();
        $seite->assertSee('Halle QQ')->assertSee('Altnau')->assertSee('Junioren E und F')->assertSee('https://www.turnieragenda.ch/qq')->assertSee('Nächstes Turnier');
        $seite->assertSee($a->webseiteDatum());
        $seite->assertDontSee('Interne Turniernotiz')->assertDontSee('Geheim Hallenwart')->assertDontSee('Interne Hallennotiz');
        $seite->assertDontSee($versteckt->webseiteDatum());

        $this->get(route('webseite.spielplan'))->assertSee('https://www.turnieragenda.ch/qq');
        $this->get(route('webseite.infos'))->assertSee('Schulweg 1')->assertDontSee('Geheim Hallenwart');
    }

    public function test_admin_pflegt_texte_sponsoren_downloads(): void
    {
        Storage::fake('local');
        $admin = $this->person('admin');
        $this->actingAs($this->person('mitglied'))->get(route('admin.webseite'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.webseite'))->assertOk()->assertSee('Webseite ansehen');

        // Texte
        $this->actingAs($admin)->post(route('admin.webseite.texte'), ['begruessung' => 'Willkommen QQ', 'festwirtschaft' => 'Grill ab 9 Uhr', 'email' => 'ok@example.ch'])->assertRedirect();
        $this->get(route('webseite.start'))->assertSee('Willkommen QQ');
        $this->get(route('webseite.infos'))->assertSee('Grill ab 9 Uhr');
        $this->get(route('webseite.kontakt'))->assertSee('mailto:ok@example.ch', false);

        // Turnier verstecken
        $a = $this->turnier();
        $this->actingAs($admin)->post(route('admin.webseite.turnier', $a), ['auf_webseite' => 0, 'webseite_text' => 'Text QQ']);
        $this->assertFalse($a->fresh()->auf_webseite);
        $this->assertSame('Text QQ', $a->fresh()->webseite_text);

        // Sponsor mit Logo; SVG wird abgelehnt
        $this->actingAs($admin)->post(route('admin.webseite.sponsor'), ['name' => 'Bank QQ', 'hauptsponsor' => 1, 'logo' => UploadedFile::fake()->createWithContent('x.svg', '<svg onload="alert(1)"/>')])->assertSessionHasErrors('logo');
        $this->actingAs($admin)->post(route('admin.webseite.sponsor'), ['name' => 'Bank QQ', 'url' => 'https://bank.example.ch', 'hauptsponsor' => 1, 'logo' => UploadedFile::fake()->image('logo.png')])->assertSessionHasNoErrors();
        $sponsor = Sponsor::where('name', 'Bank QQ')->firstOrFail();
        $this->get(route('webseite.sponsoren'))->assertSee('Bank QQ')->assertSee('Hauptsponsor')->assertSee(route('webseite.logo', $sponsor));
        $this->get(route('webseite.logo', $sponsor))->assertOk()->assertHeader('Content-Type', 'image/png');
        // Hauptsponsor steht auch in der Fusszeile
        $this->get(route('webseite.start'))->assertSee(route('webseite.logo', $sponsor));
        $this->actingAs($admin)->delete(route('admin.webseite.sponsor.loeschen', $sponsor));
        $this->assertNull(Sponsor::find($sponsor->id));

        // Downloads nur nach Freigabe
        Storage::disk('local')->put('dokumente/reglement.pdf', '%PDF-1.4 qq');
        $d = Dokument::create(['titel' => 'Reglement QQ', 'typ' => 'datei', 'pfad' => 'dokumente/reglement.pdf', 'mime' => 'application/pdf', 'user_id' => $admin->id]);
        $this->get(route('webseite.download', $d))->assertNotFound();
        $this->get(route('webseite.infos'))->assertDontSee('Reglement QQ');
        $this->actingAs($admin)->post(route('admin.webseite.download', $d), ['oeffentlich' => 1]);
        $this->assertTrue($d->fresh()->oeffentlich);
        $this->get(route('webseite.infos'))->assertSee('Reglement QQ');
        $this->get(route('webseite.download', $d))->assertOk();
        $this->actingAs($admin)->get(route('dateien.index'))->assertSee('Auf der Webseite');
    }

    public function test_pflege_nur_fuer_admin(): void
    {
        $m = $this->person('mitglied');
        $a = $this->turnier();
        $this->actingAs($m)->post(route('admin.webseite.texte'), ['begruessung' => 'Hack'])->assertForbidden();
        $this->actingAs($m)->post(route('admin.webseite.turnier', $a), ['auf_webseite' => 0])->assertForbidden();
        $this->actingAs($m)->post(route('admin.webseite.sponsor'), ['name' => 'X'])->assertForbidden();
        $this->assertTrue($a->fresh()->auf_webseite);
    }
}
