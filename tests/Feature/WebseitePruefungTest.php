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
}
