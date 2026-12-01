<?php

namespace Tests\Feature;

use App\Models\Dokument;
use App\Models\Einstellung;
use App\Models\Sponsor;
use App\Models\WebseiteBlock;
use App\Models\WebseiteSeite;
use App\Support\Bausteine;
use App\Support\Textformat;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Befunde aus der ausfuehrlichen Pruefung der Webseitenerstellung. */
class WebseitePruefungTest extends OkTestCase
{
    protected ?\App\Models\User $admin = null;

    protected function admin(): \App\Models\User
    {
        return $this->admin ??= $this->person('admin');
    }

    protected function block(string $seite, string $typ): WebseiteBlock
    {
        $this->actingAs($this->admin())->post(route('admin.webseite.block.neu'), ['seite' => $seite, 'typ' => $typ]);

        return WebseiteBlock::where('seite', $seite)->where('typ', $typ)->latest('id')->firstOrFail();
    }

    protected function speichern(WebseiteBlock $b, array $daten, array $extra = [])
    {
        return $this->actingAs($this->admin())->post(route('admin.webseite.block.speichern', $b), ['daten' => $daten] + $extra);
    }

    public function test_fehlermeldungen_auf_deutsch(): void
    {
        $b = $this->block('kontakt', 'kontakt');
        $this->speichern($b, ['email' => 'kein-mail'])->assertSessionHasErrors(['daten.email' => 'Bitte eine gültige E-Mail-Adresse eingeben.']);
        $k = $this->block('infos', 'karte');
        $this->speichern($k, ['quelle' => 'adresse', 'lat' => '500'])->assertSessionHasErrors('daten.lat');
        $this->assertStringNotContainsString('validation.', session('errors')->first('daten.lat'));
        $this->actingAs($this->admin())->post(route('admin.webseite.seite.speichern'), ['titel' => '!!!'])->assertSessionHasErrors(['slug' => 'Bitte einen Titel mit Buchstaben oder Zahlen eingeben.']);
        $c = $this->block('infos', 'countdown');
        $this->speichern($c, ['ziel' => 'datum', 'datum' => 'morgen'])->assertSessionHasErrors('daten.datum');
        $this->assertStringNotContainsString('validation.', session('errors')->first('daten.datum'));
    }

    public function test_halb_ausgefuellte_eintraege_werden_gemeldet(): void
    {
        $k = $this->block('infos', 'knopf');
        $this->speichern($k, ['ausrichtung' => 'links', 'knoepfe' => [['text' => 'Anmelden', 'link' => '']]])->assertSessionHasErrors('daten.knoepfe.0.link');
        $this->speichern($k, ['ausrichtung' => 'links', 'knoepfe' => [['text' => '', 'link' => '/infos']]])->assertSessionHasErrors('daten.knoepfe.0.text');
        $l = $this->block('infos', 'links');
        $this->speichern($l, ['eintraege' => [['text' => 'Verband', 'link' => '']]])->assertSessionHasErrors('daten.eintraege.0.link');
        $f = $this->block('infos', 'faq');
        $this->speichern($f, ['eintraege' => [['frage' => '', 'antwort' => 'Ja']]])->assertSessionHasErrors('daten.eintraege.0.frage');
        // Ganz leere Zeilen sind kein Fehler
        $this->speichern($f, ['eintraege' => [['frage' => '', 'antwort' => '']]])->assertSessionHasNoErrors();
    }

    public function test_links_mit_klammern_und_anker(): void
    {
        $html = (string) Textformat::html("[Futsal](https://de.wikipedia.org/wiki/Futsal_(Sport)) [Anfahrt](/infos#anfahrt) [Liste](/spielplan?kat=e) [x](//evil.ch)");
        $this->assertStringContainsString('href="https://de.wikipedia.org/wiki/Futsal_(Sport)"', $html);
        $this->assertStringContainsString('href="/infos#anfahrt"', $html);
        $this->assertStringContainsString('href="/spielplan?kat=e"', $html);
        $this->assertStringNotContainsString('href="//evil.ch"', $html);
        $b = $this->block('infos', 'knopf');
        $this->speichern($b, ['ausrichtung' => 'links', 'knoepfe' => [['text' => 'Anfahrt', 'link' => '/infos#anfahrt', 'stil' => 'rot']]])->assertSessionHasNoErrors();
        $this->speichern($b, ['ausrichtung' => 'links', 'knoepfe' => [['text' => 'Böse', 'link' => '//evil.ch', 'stil' => 'rot']]])->assertSessionHasErrors(['daten.knoepfe.0.link' => Textformat::LINK_FEHLER]);
        $this->actingAs($this->admin())->post(route('admin.webseite.ankuendigung'), ['aktiv' => 1, 'text' => 'Band', 'link' => '/infos#anfahrt'])->assertSessionHasNoErrors();
    }

    public function test_videos_von_mehr_adressen(): void
    {
        $this->assertSame('dQw4w9WgXcQ', Bausteine::video('youtu.be/dQw4w9WgXcQ')['id']);
        $this->assertSame('dQw4w9WgXcQ', Bausteine::video('https://music.youtube.com/watch?v=dQw4w9WgXcQ')['id']);
        $this->assertSame('76979871', Bausteine::video('https://vimeo.com/channels/staffpicks/76979871')['id']);
        $this->assertNull(Bausteine::video('https://example.ch/watch?v=dQw4w9WgXcQ'));
    }

    public function test_ausgeblendeter_reiter_ist_fuer_besucher_weg(): void
    {
        Einstellung::setze('webseite.reiter', ['sponsoren' => ['name' => '', 'sichtbar' => false, 'sortierung' => 40]]);
        $this->get('/sponsoren')->assertNotFound();
        $this->actingAs($this->admin())->get('/sponsoren')->assertOk();
        $this->get('/')->assertOk();
    }

    public function test_umbenannte_seite_leitet_weiter_und_umlaute(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.webseite.seite.speichern'), ['titel' => 'Über uns', 'sichtbar' => 1])->assertSessionHasNoErrors();
        $seite = WebseiteSeite::where('titel', 'Über uns')->firstOrFail();
        $this->assertSame('ueber-uns', $seite->slug);
        // Neue Seite ohne vorbefuellte Ueberzeile
        $this->assertSame('', WebseiteBlock::where('seite', 'seite-'.$seite->id)->where('typ', 'titel')->first()->wert('ueber'));
        $this->actingAs($admin)->post(route('admin.webseite.seite.speichern', $seite), ['titel' => 'Über uns', 'slug' => 'verein', 'sichtbar' => 1])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/ueber-uns')->assertStatus(301)->assertRedirect(route('webseite.seite', 'verein'));
        $this->get('/verein')->assertOk();
        // Reiternamen hoechstens 30 Zeichen
        $this->actingAs($admin)->post(route('admin.webseite.seite.speichern'), ['titel' => str_repeat('x', 31)])->assertSessionHasErrors('titel');
    }

    public function test_impressum_erst_mit_inhalt_in_der_fusszeile(): void
    {
        $this->block('impressum', 'titel');
        $text = $this->block('impressum', 'text');
        auth()->logout();
        $this->get('/')->assertDontSee(route('webseite.impressum'));
        $this->speichern($text, ['text' => 'Verein QQ']);
        auth()->logout();
        $this->get('/')->assertSee(route('webseite.impressum'));
    }

    public function test_bilder_mit_transparenz_bleiben_png(): void
    {
        Storage::fake('local');
        $bild = imagecreatetruecolor(40, 20);
        imagesavealpha($bild, true);
        imagefill($bild, 0, 0, imagecolorallocatealpha($bild, 0, 0, 0, 127));
        ob_start();
        imagewebp($bild);
        $webp = ob_get_clean();
        $b = $this->block('infos', 'bild');
        $this->speichern($b, ['breite' => 'breit'], ['bild' => UploadedFile::fake()->createWithContent('logo.webp', $webp)])->assertSessionHasNoErrors();
        $this->assertStringEndsWith('.png', $b->fresh()->wert('bild'));
        // Foto ohne Transparenz wird JPG
        $this->speichern($b, ['breite' => 'breit'], ['bild' => UploadedFile::fake()->image('foto.jpg', 50, 30)]);
        $this->assertStringEndsWith('.jpg', $b->fresh()->wert('bild'));
    }

    public function test_download_mit_eigenem_namen_und_verwendung(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('dokumente/r.pdf', '%PDF qq');
        $d = Dokument::create(['titel' => 'reglement_v3_final', 'typ' => 'datei', 'pfad' => 'dokumente/r.pdf', 'original_name' => 'r.pdf', 'mime' => 'application/pdf', 'user_id' => $this->admin()->id]);
        $b = $this->block('infos', 'downloads');
        $this->speichern($b, ['quelle' => 'auswahl', 'dokumente' => [$d->id], 'namen' => [$d->id => 'Reglement Hallencup']])->assertSessionHasNoErrors();
        $this->actingAs($this->admin())->get(route('admin.webseite'))->assertSee('Im Baustein auf: Infos');
        auth()->logout();
        $this->get('/infos')->assertSee('?name=Reglement%20Hallencup', false);
        $antwort = $this->get(route('webseite.download', $d).'?name=Reglement%20Hallencup')->assertOk();
        $this->assertStringContainsString('reglement-hallencup.pdf', (string) $antwort->headers->get('content-disposition'));
        // Fremde Namen werden nicht uebernommen
        $antwort = $this->get(route('webseite.download', $d).'?name=Boese')->assertOk();
        $this->assertStringContainsString('reglement-v3-final.pdf', (string) $antwort->headers->get('content-disposition'));
    }

    public function test_sponsor_fehler_bleiben_beim_richtigen_formular(): void
    {
        $s = Sponsor::create(['name' => 'Bank QQ']);
        $this->actingAs($this->admin())->from(route('admin.webseite'))->post(route('admin.webseite.sponsor', $s), ['_sponsor' => $s->id, 'name' => 'Bank QQ', 'url' => 'kein link'])->assertSessionHasErrors('url');
        $html = $this->actingAs($this->admin())->get(route('admin.webseite'))->getContent();
        // Das Formular dieses Sponsors ist offen, das neue nicht
        $this->assertMatchesRegularExpression('/x-data="\\{ auf: true \\}"[^>]*>\\s*<div class="flex flex-wrap items-center justify-between gap-3">\\s*<div class="flex items-center gap-3">\\s*<span[^>]*>kein Logo/', $html);
        $this->actingAs($this->admin())->from(route('admin.webseite'))->post(route('admin.webseite.sponsor'), ['_sponsor' => 'neu', 'name' => '', 'url' => 'https://neu.ch'])->assertSessionHasErrors('name');
        $this->actingAs($this->admin())->get(route('admin.webseite'))->assertSee('value="https://neu.ch"', false);
    }

    public function test_handy_vorschau_ohne_gestalten_knopf_und_grenzen_angezeigt(): void
    {
        $this->actingAs($this->admin())->get('/infos')->assertSee('Diese Seite gestalten');
        $this->actingAs($this->admin())->get('/infos?vorschau=1')->assertDontSee('Diese Seite gestalten');
        $g = $this->block('infos', 'galerie');
        $html = $this->actingAs($this->admin())->get('/infos?gestalten=1')->assertSee('data-max-anzahl', false)->getContent();
        $grenzen = Bausteine::uploadGrenzen();
        $this->assertStringContainsString('Bis '.$grenzen['anzahl'].' Bilder pro Mal', $html);
        $this->assertNotNull($g);
    }

    public function test_feste_texte_der_bausteine_lassen_sich_aendern(): void
    {
        $c = $this->block('infos', 'countdown');
        $this->speichern($c, ['titel' => 'Bald', 'ziel' => 'datum', 'datum' => now()->addDays(10)->toDateString(), 'unterzeile_art' => 'eigen', 'unterzeile' => 'Hallencup Altnau QQ',
            'texte' => ['tage' => 'Tg', 'stunden' => '', 'minuten' => 'Minuten', 'sekunden' => 'Sekunden', 'fremd' => 'x']])->assertSessionHasNoErrors();
        $this->assertSame(['tage' => 'Tg', 'minuten' => 'Minuten', 'sekunden' => 'Sekunden'], $c->fresh()->wert('texte'));
        auth()->logout();
        $this->get('/infos')->assertSee('Hallencup Altnau QQ')->assertSee('Tg')->assertSee('Minuten')->assertSee('Std');
        // Abgelaufen: eigener Text statt nichts
        $this->speichern($c, ['titel' => 'Bald', 'ziel' => 'datum', 'datum' => now()->subDay()->toDateString(), 'unterzeile_art' => 'keine', 'texte' => ['vorbei' => 'Danke fürs Mitmachen QQ']]);
        auth()->logout();
        $this->get('/infos')->assertSee('Danke fürs Mitmachen QQ')->assertDontSee('Hallencup Altnau QQ');

        $s = $this->block('infos', 'sponsoren');
        $this->speichern($s, ['anzeige' => 'gross', 'texte' => ['leer' => 'Sponsoren gesucht QQ']])->assertSessionHasNoErrors();
        $k = $this->block('infos', 'kontakt');
        $this->speichern($k, ['texte' => ['leer' => 'Kontakt bald QQ']]);
        $t = $this->block('infos', 'turniere');
        $this->speichern($t, ['anzeige' => 'kommende', 'texte' => ['leer' => 'Termine folgen QQ']]);
        $html = $this->actingAs($this->admin())->get('/infos?gestalten=1')->assertSee('Weitere Texte im Baustein')->assertSee('placeholder="Webseite besuchen"', false)->getContent();
        $this->assertStringContainsString('name="daten[texte][spielplan]"', $html);
        auth()->logout();
        $this->get('/infos')->assertSee('Sponsoren gesucht QQ')->assertSee('Kontakt bald QQ')->assertSee('Termine folgen QQ');
    }

    public function test_editor_html_wird_bereinigt_und_formatiert_angezeigt(): void
    {
        $t = $this->block('infos', 'text');
        $html = '<h2 style="text-align: center">Gross QQ</h2><p style="text-align: center"><span style="color: #B8161C; font-size: 32px; position: fixed">Rot QQ</span> <strong>fett</strong><script>alert(1)</script>'
            .'<a href="javascript:alert(1)">böse</a> <a href="/infos#anfahrt" class="knopf-nacht" onclick="x">Knopf QQ</a></p><ol><li><p>Eins</p></li></ol><img src=x onerror=alert(1)>';
        $this->speichern($t, ['titel' => '', 'text' => $html])->assertSessionHasNoErrors();
        $gespeichert = $t->fresh()->wert('text');
        $this->assertStringNotContainsString('script', $gespeichert);
        $this->assertStringNotContainsString('javascript', $gespeichert);
        $this->assertStringNotContainsString('onclick', $gespeichert);
        $this->assertStringNotContainsString('<img', $gespeichert);
        $this->assertStringNotContainsString('position', $gespeichert);
        auth()->logout();
        $seite = $this->get('/infos')->assertOk()->getContent();
        $this->assertStringContainsString('<h2 style="text-align: center">Gross QQ</h2>', $seite);
        $this->assertStringContainsString('<span style="color: #b8161c; font-size: 32px">Rot QQ</span>', $seite);
        $this->assertStringContainsString('<a href="/infos#anfahrt" class="knopf-nacht">Knopf QQ</a>', $seite);
        $this->assertStringContainsString('<ol><li><p>Eins</p></li></ol>', $seite);
        // Alte Texte mit Kurzzeichen erscheinen im Editor als HTML
        $this->assertStringContainsString('<h3>Titel</h3>', Textformat::fuerEditor("## Titel\n- Punkt"));
        $this->assertSame('Titel Punkt', Textformat::nurText('<h3>Titel</h3><ul><li>Punkt</li></ul>'));
    }

    public function test_gestaltung_je_baustein(): void
    {
        $t = $this->block('infos', 'text');
        $this->speichern($t, ['titel' => 'Gestaltet QQ', 'text' => 'Hallo'], ['hintergrund' => 'eigen', 'stil' => ['hg_farbe' => '#0a3d2c', 'titelfarbe' => '#F5D000', 'textfarbe' => '',
            'titelgroesse' => 'riesig', 'ausrichtung' => 'mitte', 'abstand_oben' => 'viel', 'innen' => 'gross']])->assertSessionHasNoErrors();
        $this->assertEquals(['hg_farbe' => '#0A3D2C', 'titelfarbe' => '#F5D000', 'titelgroesse' => 'riesig', 'ausrichtung' => 'mitte', 'abstand_oben' => 'viel', 'innen' => 'gross'], $t->fresh()->wert('stil'));
        $this->speichern($t, ['titel' => 'X', 'text' => 'Y'], ['stil' => ['hg_farbe' => 'red;background:url(x)', 'ausrichtung' => 'irgendwo']])->assertSessionHasErrors(['stil.hg_farbe', 'stil.ausrichtung']);
        auth()->logout();
        $html = $this->get('/infos')->getContent();
        // Dunkle eigene Farbe: weisse Schrift
        $this->assertMatchesRegularExpression('/id="baustein-'.$t->id.'"[^>]*class="[^"]*flaeche-nacht[^"]*gst-titelfarbe gst-titel-riesig gst-mitte[^"]*"[^>]*style="background-color: #0A3D2C; padding: 3.5rem; margin-top: 5rem; --gst-titel: #F5D000"/', $html);
    }

    public function test_team_mit_fotos(): void
    {
        Storage::fake('local');
        $b = $this->block('infos', 'team');
        $this->speichern($b, ['titel' => 'Unser OK', 'spalten' => 4, 'form' => 'quadrat', 'personen' => [['name' => 'Anna QQ', 'rolle' => 'Präsidentin', 'telefon' => '+41 71 000 00 00'], ['name' => 'Ben QQ', 'rolle' => 'Finanzen']]],
            ['personen_bild' => [0 => UploadedFile::fake()->image('a.jpg', 200, 200), 1 => UploadedFile::fake()->image('b.png', 200, 200)]])->assertSessionHasNoErrors();
        $p = $b->fresh()->wert('personen');
        $this->assertCount(2, $p);
        [$fotoA, $fotoB] = [$p[0]['bild'], $p[1]['bild']];
        Storage::disk('local')->assertExists($fotoA);
        // Umsortieren, Foto von Ben entfernen, fremden Pfad ablehnen
        $this->speichern($b, ['titel' => 'Unser OK', 'spalten' => 4, 'form' => 'quadrat', 'personen' => [
            ['name' => 'Ben QQ', 'rolle' => 'Finanzen', 'bild' => $fotoB, 'bild_entfernen' => 1],
            ['name' => 'Anna QQ', 'rolle' => 'Präsidentin', 'telefon' => '+41 71 000 00 00', 'bild' => $fotoA],
            ['name' => 'Cleo QQ', 'rolle' => 'Helfer', 'bild' => 'webseite/fremd.jpg'],
        ]])->assertSessionHasNoErrors();
        $p = $b->fresh()->wert('personen');
        $this->assertSame(['Ben QQ', 'Anna QQ', 'Cleo QQ'], array_column($p, 'name'));
        $this->assertNull($p[0]['bild']);
        $this->assertSame($fotoA, $p[1]['bild']);
        $this->assertNull($p[2]['bild']);
        Storage::disk('local')->assertMissing($fotoB);
        auth()->logout();
        $this->get('/infos')->assertSee('Unser OK')->assertSee('Anna QQ')->assertSee('Präsidentin')->assertSee('tel:+41710000000', false)->assertSee('data-team', false);
        // Loeschen raeumt die Fotos auf
        $this->actingAs($this->admin())->delete(route('admin.webseite.block.loeschen', $b));
        Storage::disk('local')->assertMissing($fotoA);
    }

    public function test_galerie_karussell_mosaik_und_team_groesse(): void
    {
        Storage::fake('local');
        $g = $this->block('infos', 'galerie');
        $bilder = ['neue_bilder' => [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.jpg', 600, 800), UploadedFile::fake()->image('c.jpg', 800, 600)]];
        $this->speichern($g, ['titel' => 'Turnier QQ', 'anzeige' => 'karussell', 'spalten' => 6, 'spalten_handy' => 1, 'auto' => 1, 'karussell_bild' => 'ganz'], $bilder)->assertSessionHasNoErrors();
        $this->assertTrue($g->fresh()->wert('auto'));
        auth()->logout();
        $html = $this->get('/infos')->getContent();
        $this->assertStringContainsString('data-karussell', $html);
        $this->assertStringContainsString('karussell(3, true)', $html);
        $this->assertStringContainsString('object-contain', $html);
        // 3 grosse Bilder und 3 Vorschaubilder
        $this->assertSame(3, substr_count($html, 'gross ansehen'));
        $this->assertSame(3, preg_match_all('/x-on:click="kGehe\(\d+\)"/', $html));
        $this->speichern($g, ['titel' => 'Turnier QQ', 'anzeige' => 'mosaik', 'spalten' => 5, 'spalten_handy' => 2]);
        auth()->logout();
        $this->get('/infos')->assertSee('galerie-mosaik', false)->assertSee('--h: 190px; --hh: 150px', false)->assertSee('--r: 0.75', false);
        $this->speichern($g, ['anzeige' => 'kreis', 'spalten' => 9])->assertSessionHasErrors(['daten.anzeige', 'daten.spalten']);

        $t = $this->block('infos', 'team');
        $this->speichern($t, ['titel' => 'OK QQ', 'spalten' => 8, 'spalten_handy' => 3, 'form' => 'hoch', 'personen' => [['name' => 'Anna QQ', 'rolle' => 'Präsidentin']]])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/infos')->assertSee('--n: 8; --nh: 3', false)->assertSee('aspect-[4/5]', false);
    }

    public function test_team_nach_bereichen_und_aus_dem_tool(): void
    {
        $r = \App\Models\Ressort::create(['name' => 'Festwirtschaft QQ', 'kuerzel' => 'FW', 'sortierung' => 10]);
        $leiterin = $this->person('mitglied');
        $r->mitglieder()->attach($leiterin->id, ['rolle' => 'leitung']);
        $t = $this->block('infos', 'team');
        $html = $this->actingAs($this->admin())->get('/infos?gestalten=1')->getContent();
        // Vorschlag aus dem Tool: Name, Ressort, Ressortleitung, keine E-Mail
        $this->assertStringContainsString('Festwirtschaft QQ', $html);
        $this->assertStringContainsString('data-team-aus-tool', $html);
        $this->assertStringContainsString('"name":"'.$leiterin->name.'","bereich":"Festwirtschaft QQ","rolle":"Leitung Festwirtschaft QQ"', str_replace('\\u0022', '"', $html));
        $this->assertStringNotContainsString($leiterin->email, $html);

        $this->speichern($t, ['titel' => 'Unser OK', 'spalten' => 4, 'form' => 'hoch', 'gruppieren' => 1, 'personen' => [
            ['name' => 'Anna QQ', 'bereich' => 'Leitung', 'rolle' => 'Präsidentin'],
            ['name' => 'Ben QQ', 'bereich' => 'Festwirtschaft QQ', 'rolle' => 'Ressortleitung'],
            ['name' => 'Cleo QQ', 'bereich' => 'Leitung', 'rolle' => 'Vize'],
        ]])->assertSessionHasNoErrors();
        auth()->logout();
        $seite = $this->get('/infos')->getContent();
        // Zwei Gruppen in der Reihenfolge der Liste, Cleo bei der Leitung
        $this->assertSame(2, substr_count($seite, 'data-bereich'));
        $this->assertTrue(strpos($seite, '>Leitung</h3>') < strpos($seite, 'Cleo QQ'));
        $this->assertTrue(strpos($seite, 'Cleo QQ') < strpos($seite, '>Festwirtschaft QQ</h3>'));
        // Ohne Gliederung: keine Zwischentitel, Bereich bei der Person
        $this->speichern($t, ['titel' => 'Unser OK', 'spalten' => 4, 'form' => 'hoch', 'gruppieren' => 0, 'personen' => [['name' => 'Dora QQ', 'bereich' => 'Spielbetrieb', 'rolle' => 'Schiedsrichter']]]);
        auth()->logout();
        $seite = $this->get('/infos')->assertSee('Dora QQ')->assertSee('Spielbetrieb')->getContent();
        $this->assertSame(0, substr_count($seite, 'data-bereich'));
        // Wer in zwei Ressorts ist, erscheint einmal
        $r2 = \App\Models\Ressort::create(['name' => 'Spielbetrieb QQ', 'kuerzel' => 'SB', 'sortierung' => 20]);
        $r2->mitglieder()->attach($leiterin->id, ['rolle' => 'mitglied']);
        $this->assertCount(1, \App\Support\Bausteine::teamAusTool()->where('name', $leiterin->name));
    }

    public function test_realistische_eingaben(): void
    {
        // Links wie getippt
        $this->assertSame('https://www.verein.ch/anmeldung', Textformat::linkNormalisieren('www.verein.ch/anmeldung'));
        $this->assertSame('https://verein.ch', Textformat::linkNormalisieren('verein.ch'));
        $this->assertSame('mailto:ok@verein.ch', Textformat::linkNormalisieren('ok@verein.ch'));
        $this->assertSame('/infos#anfahrt', Textformat::linkNormalisieren('/infos#anfahrt'));
        $this->assertSame('javascript:alert(1)', Textformat::linkNormalisieren('javascript:alert(1)'));
        $h = $this->block('infos', 'hero');
        $this->speichern($h, ['titel' => 'Hallencup', 'text' => "Zeile eins\nZeile zwei", 'knopf_text' => 'Anmelden', 'knopf_link' => 'www.verein.ch/anmeldung', 'hoehe' => 'normal'])->assertSessionHasNoErrors();
        $this->assertSame('https://www.verein.ch/anmeldung', $h->fresh()->wert('knopf_link'));
        $this->speichern($h, ['titel' => 'Hallencup', 'knopf_text' => 'X', 'knopf_link' => 'javascript:alert(1)', 'hoehe' => 'normal'])->assertSessionHasErrors('daten.knopf_link');

        // Text aus Word: pt, Farbnamen, Hintergrund, Tabelle bleiben
        $t = $this->block('infos', 'text');
        $this->speichern($t, ['text' => '<p><span style="font-size:16pt;color:red;background:yellow">Wichtig</span></p><table><tbody><tr><th><p>Kat</p></th><th><p>Anpfiff</p></th></tr><tr><td><p>F</p></td><td><p>09.00</p></td></tr></tbody></table><p></p>'])->assertSessionHasNoErrors();
        $text = $t->fresh()->wert('text');
        $this->assertStringContainsString('font-size: 21px; color: red; background-color: yellow', $text);
        $this->assertStringContainsString('<th><p>Anpfiff</p></th>', $text);
        $this->assertStringEndsWith('</table>', $text);

        // Tabelle aus Excel (Tabulatoren)
        $this->assertSame([['Kategorie', 'Anpfiff'], ['Junioren F', '09:00']], Bausteine::tabelle("Kategorie\tAnpfiff\nJunioren F\t09:00"));

        // Startseite ohne eigenen Titel, Banner mit Zeilenumbruch
        $s = $this->block('start', 'titel');
        auth()->logout();
        $this->get('/')->assertSee('Raiffeisen-Hallencup')->assertDontSee('>Turniere</h1>', false);
        $this->get('/infos')->assertSee('whitespace-pre-line', false);
    }

    public function test_karte_sucht_ort_und_countdown_am_turniertag(): void
    {
        config(['services.karte.suche' => true]);
        \Illuminate\Support\Facades\Http::fake(['nominatim.openstreetmap.org/*' => \Illuminate\Support\Facades\Http::response([['lat' => '47.6012', 'lon' => '9.2545']])]);
        $k = $this->block('infos', 'karte');
        $this->speichern($k, ['quelle' => 'adresse', 'name' => 'Turnhalle QQ', 'adresse' => 'Schulstrasse 1, 8595 Altnau'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/infos')->assertSee('marker=47.6012,9.2545', false);
        $this->get('/infos');
        \Illuminate\Support\Facades\Http::assertSentCount(1);

        // Am Turniertag: Hinweis statt leerem Baustein
        $halle = \App\Models\Halle::create(['name' => 'Halle QQ', 'ort' => 'Altnau', 'adresse' => 'Schulweg 1']);
        \App\Models\Ausgabe::create(['turnier_id' => \App\Models\Turnier::where('kurz', 'DEZ')->value('id'), 'halle_id' => $halle->id, 'saison' => '2030/31', 'titel' => 'Dez QQ',
            'datum_von' => today(), 'datum_bis' => today()->addDay(), 'status' => 'planung', 'auf_webseite' => true]);
        $c = $this->block('infos', 'countdown');
        $this->speichern($c, ['titel' => 'Bis zum Anpfiff', 'ziel' => 'naechstes']);
        auth()->logout();
        $this->get('/infos')->assertSee('Heute wird gespielt');
    }

    public function test_zu_grosse_dateien_ergeben_meldung(): void
    {
        $b = $this->block('infos', 'galerie');
        $antwort = $this->actingAs($this->admin())->call('POST', route('admin.webseite.block.speichern', $b), [], [], [], ['CONTENT_LENGTH' => 4 * 1024 * 1024 * 1024, 'HTTP_REFERER' => url('/infos?gestalten=1')]);
        $antwort->assertRedirect(url('/infos?gestalten=1&zu_gross=1'));
        $this->actingAs($this->admin())->get('/infos?gestalten=1&zu_gross=1')->assertSee(Bausteine::ZU_GROSS);
    }

    public function test_bildbeschriftung_name_und_funktion_unter_den_bildern(): void
    {
        Storage::fake('local');
        $g = $this->block('infos', 'galerie');
        $this->speichern($g, ['anzeige' => 'raster', 'spalten' => 4], ['neue_bilder' => [UploadedFile::fake()->image('a.jpg', 600, 800), UploadedFile::fake()->image('b.jpg', 600, 800)]])->assertSessionHasNoErrors();
        // Name und Funktion eintragen, Reihenfolge tauschen: Beschriftung wandert mit
        $this->speichern($g, ['anzeige' => 'raster', 'spalten' => 4, 'bilder' => [
            ['name' => 'Anna QQ', 'text' => 'Präsidentin', 'pos' => 20],
            ['name' => '<b>Ben QQ</b>', 'text' => '', 'pos' => 10],
        ]])->assertSessionHasNoErrors();
        $bilder = $g->fresh()->wert('bilder');
        $this->assertSame(['&lt;b&gt;Ben QQ&lt;/b&gt;', 'Anna QQ'], array_map(fn ($x) => e($x['name']), $bilder));
        $this->assertSame('Präsidentin', $bilder[1]['text']);
        auth()->logout();
        $html = $this->get('/infos')->getContent();
        $this->assertSame(2, substr_count($html, 'data-bild-name'));
        $this->assertSame(1, substr_count($html, 'data-bild-text'));
        $this->assertStringContainsString('&lt;b&gt;Ben QQ&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>Ben QQ</b>', $html);
        $this->assertStringContainsString('alt="Anna QQ Präsidentin"', $html);
        $this->assertStringContainsString('row-gap: 1.25rem', $html);

        // Mosaik und Karussell zeigen sie ebenfalls unter dem Bild
        foreach (['mosaik', 'karussell'] as $art) {
            $this->speichern($g, ['anzeige' => $art, 'spalten' => 4])->assertSessionHasNoErrors();
            auth()->logout();
            $this->assertSame(2, substr_count($this->get('/infos')->getContent(), 'data-bild-name'), $art);
        }
        // Nur in der Grossansicht: keine Beschriftung unter den Bildern
        $this->speichern($g, ['anzeige' => 'raster', 'spalten' => 4, 'beschriftung' => 'gross'])->assertSessionHasNoErrors();
        auth()->logout();
        $html = $this->get('/infos')->getContent();
        $this->assertStringNotContainsString('data-beschriftung', $html);
        $this->assertStringContainsString('Anna QQ', $html);
        $this->speichern($g, ['anzeige' => 'raster', 'spalten' => 4, 'beschriftung' => 'oben'])->assertSessionHasErrors('daten.beschriftung');

        // Einzelbild und Zwei Spalten (z. B. Über uns)
        $e = $this->block('infos', 'bild');
        $this->speichern($e, ['name' => 'Clara QQ', 'text' => 'Leitung Festwirtschaft', 'breite' => 'schmal'], ['bild' => UploadedFile::fake()->image('c.jpg', 600, 800)])->assertSessionHasNoErrors();
        $z = $this->block('infos', 'spalten');
        $this->speichern($z, ['titel' => 'Über uns', 'text' => 'Wir sind das OK.', 'bild_seite' => 'links', 'bild_name' => 'Das OK QQ', 'bild_text' => 'Saison 2026/27'], ['bild' => UploadedFile::fake()->image('d.jpg', 800, 600)])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/infos')->assertSeeInOrder(['Clara QQ', 'Leitung Festwirtschaft'])->assertSeeInOrder(['Das OK QQ', 'Saison 2026/27'])
            ->assertSee('alt="Das OK QQ Saison 2026/27"', false);
        // Ohne Angaben keine leere Beschriftung
        $this->speichern($e, ['name' => '', 'text' => '', 'breite' => 'schmal'])->assertSessionHasNoErrors();
        $this->speichern($z, ['titel' => 'Über uns', 'bild_seite' => 'links', 'bild_name' => '', 'bild_text' => ''])->assertSessionHasNoErrors();
        auth()->logout();
        $this->assertStringNotContainsString('data-beschriftung', $this->get('/infos')->getContent());
    }
}
