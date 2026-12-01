<?php

namespace Tests\Feature;

use App\Models\Ausgabe;
use App\Models\Dokument;
use App\Models\Halle;
use App\Models\Sponsor;
use App\Models\Turnier;
use App\Models\Verknuepfung;
use App\Models\WebseiteBlock;
use App\Models\WebseiteSeite;
use App\Support\Textformat;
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

        // Texte stehen in Bausteinen
        $titel = WebseiteBlock::where('seite', 'start')->where('typ', 'titel')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.webseite.block.speichern', $titel), ['daten' => ['ueber' => 'FC Münsterlingen', 'titel' => 'Raiffeisen-Hallencup', 'text' => 'Willkommen QQ', 'gross' => 1]])->assertRedirect();
        $kontakt = WebseiteBlock::where('seite', 'kontakt')->where('typ', 'kontakt')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.webseite.block.speichern', $kontakt), ['daten' => ['text' => 'Grill ab 9 Uhr', 'email' => 'ok@example.ch']])->assertSessionHasNoErrors();
        $this->get(route('webseite.start'))->assertSee('Willkommen QQ');
        $this->get(route('webseite.kontakt'))->assertSee('mailto:ok@example.ch', false)->assertSee('Grill ab 9 Uhr');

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
        $block = WebseiteBlock::where('seite', 'start')->firstOrFail();
        $this->actingAs($m)->post(route('admin.webseite.block.neu'), ['seite' => 'start', 'typ' => 'text'])->assertForbidden();
        $this->actingAs($m)->post(route('admin.webseite.block.speichern', $block), ['daten' => ['titel' => 'Hack']])->assertForbidden();
        $this->actingAs($m)->delete(route('admin.webseite.block.loeschen', $block))->assertForbidden();
        $this->actingAs($m)->get(route('admin.webseite.editor', 'start'))->assertForbidden();
        $this->actingAs($m)->post(route('admin.webseite.kopf'), ['zeile2' => 'Hack'])->assertForbidden();
        $this->assertNotNull($block->fresh());
        $this->actingAs($m)->post(route('admin.webseite.turnier', $a), ['auf_webseite' => 0])->assertForbidden();
        $this->actingAs($m)->post(route('admin.webseite.sponsor'), ['name' => 'X'])->assertForbidden();
        $this->assertTrue($a->fresh()->auf_webseite);
    }

    public function test_datum_mit_drei_tagen(): void
    {
        $a = new Ausgabe(['datum_von' => '2026-12-04', 'datum_bis' => '2026-12-06']);
        $this->assertSame('Fr bis So, 4. bis 6. Dezember 2026', $a->webseiteDatum());
        $b = new Ausgabe(['datum_von' => '2026-12-05', 'datum_bis' => '2026-12-06']);
        $this->assertSame('Sa/So, 5./6. Dezember 2026', $b->webseiteDatum());
        $c = new Ausgabe(['datum_von' => '2027-01-30', 'datum_bis' => '2027-02-01']);
        $this->assertSame('Sa bis Mo, 30. Januar bis 1. Februar 2027', $c->webseiteDatum());
    }

    public function test_textformat_sicher(): void
    {
        $html = (string) Textformat::html("## Titel\nZeile mit [Link](https://example.ch) und <script>alert(1)</script>\n\n- eins\n- zwei\n> [Anmelden](https://example.ch/a)\n[Boese](javascript:alert(1))");
        $this->assertStringContainsString('<h3>Titel</h3>', $html);
        $this->assertStringContainsString('<a href="https://example.ch" target="_blank" rel="noopener">Link</a>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('<li>eins</li><li>zwei</li>', $html);
        $this->assertStringContainsString('class="knopf-rot"', $html);
        $this->assertStringNotContainsString('href="javascript', $html);
    }

    public function test_eigene_seite_internes_hallenturnier(): void
    {
        Storage::fake('local');
        $admin = $this->person('admin');
        // Seite ist angelegt, aber versteckt und leer
        $seite = WebseiteSeite::where('slug', 'internes-hallenturnier')->firstOrFail();
        $this->assertFalse($seite->sichtbar);
        $this->get('/internes-hallenturnier')->assertNotFound();
        $this->get(route('webseite.start'))->assertDontSee('Internes Hallenturnier');
        $this->actingAs($admin)->get('/internes-hallenturnier')->assertOk()->assertSee('Vorschau');
        auth()->logout();

        // Einschalten, dann Text, Bild und Download als Bausteine
        Storage::disk('local')->put('dokumente/plan.pdf', '%PDF-1.4 qq');
        $d = Dokument::create(['titel' => 'Spielplan intern', 'typ' => 'datei', 'pfad' => 'dokumente/plan.pdf', 'mime' => 'application/pdf', 'user_id' => $admin->id]);
        $this->get(route('webseite.download', $d))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.webseite.seite.speichern', $seite), [
            'titel' => 'Internes Hallenturnier', 'slug' => 'internes-hallenturnier', 'sichtbar' => 1, 'sortierung' => 25,
        ])->assertSessionHasNoErrors();
        $seite->refresh();
        $this->assertTrue($seite->sichtbar);
        $k = 'seite-'.$seite->id;
        foreach (['text', 'bild', 'downloads'] as $typ) {
            $this->actingAs($admin)->post(route('admin.webseite.block.neu'), ['seite' => $k, 'typ' => $typ])->assertRedirect();
        }
        $this->actingAs($admin)->post(route('admin.webseite.block.speichern', WebseiteBlock::where('seite', $k)->where('typ', 'text')->first()), ['daten' => ['text' => "## Wann\nSamstag"]])->assertSessionHasNoErrors();
        $bild = WebseiteBlock::where('seite', $k)->where('typ', 'bild')->first();
        $this->actingAs($admin)->post(route('admin.webseite.block.speichern', $bild), ['daten' => ['breite' => 'breit'], 'bild' => UploadedFile::fake()->image('foto.jpg', 3000, 1500)])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.webseite.block.speichern', WebseiteBlock::where('seite', $k)->where('typ', 'downloads')->first()), ['daten' => ['titel' => 'Downloads', 'quelle' => 'auswahl', 'dokumente' => [$d->id]]])->assertSessionHasNoErrors();
        $pfad = $bild->fresh()->wert('bild');
        $this->assertStringEndsWith('.jpg', $pfad);
        // Bild wurde auf hoechstens 2000 px verkleinert
        $this->assertSame(2000, getimagesizefromstring(Storage::disk('local')->get($pfad))[0]);
        auth()->logout();

        $this->get('/internes-hallenturnier')->assertOk()->assertSee('<h3>Wann</h3>', false)->assertSee('Spielplan intern')->assertSee(route('webseite.bild', basename($pfad)));
        $this->get(route('webseite.bild', basename($pfad)))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('webseite.download', $d))->assertOk();
        // Reiter steht zwischen Spielplan (20) und Infos (30)
        $this->get(route('webseite.start'))->assertSeeInOrder(['Spielplan', 'Internes Hallenturnier', 'Infos']);

        // Reservierte Adressen gehen nicht
        $this->actingAs($admin)->post(route('admin.webseite.seite.speichern'), ['titel' => 'Infos', 'slug' => 'infos'])->assertSessionHasErrors('slug');
        $this->actingAs($admin)->post(route('admin.webseite.seite.speichern'), ['titel' => 'Admin'])->assertSessionHasErrors('slug');
        $this->actingAs($this->person('mitglied'))->post(route('admin.webseite.seite.speichern', $seite), ['titel' => 'X'])->assertForbidden();

        // Loeschen: Bausteine und Bilder gehen mit, die Datei in der Dateiablage bleibt
        $this->actingAs($admin)->delete(route('admin.webseite.seite.loeschen', $seite));
        $this->assertNull(WebseiteSeite::find($seite->id));
        $this->assertSame(0, WebseiteBlock::where('seite', $k)->count());
        Storage::disk('local')->assertMissing($pfad);
        $this->assertNotNull(Dokument::find($d->id));
        $this->get(route('webseite.download', $d))->assertNotFound();
    }

    public function test_reiter_ankuendigung_titelbild(): void
    {
        Storage::fake('local');
        $admin = $this->person('admin');
        $this->actingAs($admin)->post(route('admin.webseite.reiter'), ['reiter' => [
            'start' => ['name' => 'Hallencup', 'sortierung' => 10], 'spielplan' => ['name' => '', 'sichtbar' => 1, 'sortierung' => 20],
            'infos' => ['name' => 'Infos & Anfahrt', 'sichtbar' => 1, 'sortierung' => 30], 'sponsoren' => ['sortierung' => 40], 'kontakt' => ['sichtbar' => 1, 'sortierung' => 5],
        ]])->assertRedirect();
        auth()->logout();
        $start = $this->get(route('webseite.start'));
        $start->assertSeeInOrder(['Kontakt', 'Hallencup', 'Spielplan', 'Infos &amp; Anfahrt'], false);
        $start->assertDontSee('href="'.route('webseite.sponsoren').'"', false);
        $this->get(route('webseite.infos'))->assertSee('Infos &amp; Anfahrt', false);

        // Ankuendigung
        $this->actingAs($admin)->post(route('admin.webseite.ankuendigung'), ['aktiv' => 1, 'text' => ''])->assertSessionHasErrors('text');
        $this->actingAs($admin)->post(route('admin.webseite.ankuendigung'), ['aktiv' => 1, 'text' => 'Anmeldung offen QQ', 'link' => 'javascript:alert(1)'])->assertSessionHasErrors('link');
        $this->actingAs($admin)->post(route('admin.webseite.ankuendigung'), ['aktiv' => 1, 'text' => 'Anmeldung offen QQ', 'link' => '/kontakt', 'linktext' => 'Melden'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get(route('webseite.spielplan'))->assertSee('data-ankuendigung', false)->assertSee('Anmeldung offen QQ')->assertSee('Melden');
        $this->actingAs($admin)->post(route('admin.webseite.ankuendigung'), ['aktiv' => 0, 'text' => 'Anmeldung offen QQ']);
        auth()->logout();
        $this->get(route('webseite.spielplan'))->assertDontSee('data-ankuendigung', false);

        // Titelbild ist ein Bild-Baustein ueber die ganze Breite
        $this->actingAs($admin)->post(route('admin.webseite.block.neu'), ['seite' => 'start', 'typ' => 'bild']);
        $bild = WebseiteBlock::where('seite', 'start')->where('typ', 'bild')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.webseite.block.speichern', $bild), ['daten' => ['breite' => 'voll'], 'bild' => UploadedFile::fake()->image('halle.png', 800, 400)])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get(route('webseite.start'))->assertSee('data-bild="voll"', false);
        $this->actingAs($admin)->post(route('admin.webseite.block.speichern', $bild), ['daten' => ['breite' => 'voll'], 'bild_entfernen' => 1]);
        auth()->logout();
        $this->get(route('webseite.start'))->assertDontSee('data-bild="voll"', false);
    }

    public function test_favicon_und_gesundheitscheck(): void
    {
        $this->assertGreaterThan(1000, filesize(public_path('favicon.ico')));
        $this->get(route('webseite.start'))->assertSee('/favicon.ico?v=2', false)->assertSee('/apple-touch-icon.png?v=2', false)->assertSee('/img/favicon-16.png?v=2', false);
        // Safari fragt diese Dateien direkt im Hauptordner ab
        foreach (['apple-touch-icon.png', 'apple-touch-icon-precomposed.png', 'img/favicon-16.png', 'img/favicon-32.png'] as $datei) {
            $this->assertFileExists(public_path($datei));
        }
        $this->get('/up')->assertOk();
    }
}
