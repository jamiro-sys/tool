<?php

namespace Tests\Feature;

use App\Models\Ausgabe;
use App\Models\Dokument;
use App\Models\Einstellung;
use App\Models\Halle;
use App\Models\Sponsor;
use App\Models\Turnier;
use App\Models\WebseiteBlock;
use App\Models\WebseiteDatei;
use App\Models\WebseiteSeite;
use App\Models\WebseiteTurnier;
use App\Support\Bausteine;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** Bausteine der Webseite: anlegen, ordnen, verstecken, kopieren, loeschen, jeder Typ, Sicherheit. */
class WebseiteBausteineTest extends OkTestCase
{
    protected function neu(string $seite, string $typ): WebseiteBlock
    {
        $this->actingAs($this->admin())->post(route('admin.webseite.block.neu'), ['seite' => $seite, 'typ' => $typ])->assertRedirect()->assertSessionHasNoErrors();

        return WebseiteBlock::where('seite', $seite)->where('typ', $typ)->latest('id')->firstOrFail();
    }

    protected function speichern(WebseiteBlock $b, array $daten, array $extra = [])
    {
        return $this->actingAs($this->admin())->post(route('admin.webseite.block.speichern', $b), ['daten' => $daten] + $extra);
    }

    protected ?\App\Models\User $admin = null;

    protected function admin(): \App\Models\User
    {
        return $this->admin ??= $this->person('admin');
    }

    protected function turnier(): Ausgabe
    {
        $halle = Halle::create(['name' => 'Halle QQ', 'ort' => 'Altnau', 'adresse' => 'Schulweg 1']);

        return Ausgabe::create(['turnier_id' => Turnier::where('kurz', 'DEZ')->value('id'), 'halle_id' => $halle->id, 'saison' => '2030/31', 'titel' => 'Dez QQ',
            'datum_von' => today()->addDays(20), 'datum_bis' => today()->addDays(21), 'status' => 'planung']);
    }

    public function test_feste_seiten_haben_bausteine_und_editor(): void
    {
        foreach (['start' => ['titel', 'turniere'], 'spielplan' => ['titel', 'turniere'], 'infos' => ['titel', 'karte', 'downloads'], 'sponsoren' => ['titel', 'sponsoren'], 'kontakt' => ['titel', 'kontakt']] as $seite => $typen) {
            $this->assertSame($typen, WebseiteBlock::vonSeite($seite)->pluck('typ')->all(), $seite);
        }
        $this->actingAs($this->admin())->get(route('webseite.start').'?gestalten=1&panel=seiten')->assertOk()->assertSee('Seiten und Reiter')->assertSee('Impressum')->assertSee('Kopf und Fuss');
        foreach (['start', 'spielplan', 'infos', 'sponsoren', 'kontakt', 'impressum', 'datenschutz'] as $s) {
            // Alte Editor-Adresse fuehrt in den Gestalter der Seite
            $ziel = \App\Support\Webseite::seitenUrl($s).'?gestalten=1&panel=seite';
            $this->actingAs($this->admin())->get(route('admin.webseite.editor', $s))->assertRedirect($ziel);
            $this->actingAs($this->admin())->get($ziel)->assertOk()->assertSee('Baustein hinzufügen')->assertSee('Bildergalerie')->assertSee('data-panel="seite"', false);
        }
        $this->actingAs($this->admin())->get('/admin/verwaltung/webseite/editor/gibtsnicht')->assertNotFound();
        // Ohne Inhalt: "Die Infos folgen"
        $this->get(route('webseite.infos'))->assertOk()->assertSee('Die Infos folgen');
        $this->get(route('webseite.impressum'))->assertOk()->assertSee('Die Infos folgen');
    }

    public function test_bausteine_anlegen_ordnen_verstecken_kopieren_loeschen(): void
    {
        Storage::fake('local');
        $a = $this->neu('start', 'text');
        $this->speichern($a, ['titel' => 'Erster QQ', 'text' => 'Text A'])->assertSessionHasNoErrors();
        $b = $this->neu('start', 'text');
        $this->speichern($b, ['titel' => 'Zweiter QQ', 'text' => 'Text B']);
        $this->get(route('webseite.start'))->assertSeeInOrder(['Erster QQ', 'Zweiter QQ']);

        // Pfeile
        $this->actingAs($this->admin())->post(route('admin.webseite.block.verschieben', $b), ['richtung' => 'hoch'])->assertRedirect();
        $this->get(route('webseite.start'))->assertSeeInOrder(['Zweiter QQ', 'Erster QQ']);

        // Ziehen (JSON): fremde IDs werden ignoriert
        $ids = WebseiteBlock::vonSeite('start')->pluck('id')->all();
        $fremd = WebseiteBlock::where('seite', 'kontakt')->value('id');
        $this->actingAs($this->admin())->postJson(route('admin.webseite.block.reihenfolge'), ['seite' => 'start', 'ids' => array_merge([$a->id, $fremd], array_reverse($ids))])->assertOk();
        $this->assertSame($a->id, WebseiteBlock::vonSeite('start')->value('id'));
        $this->assertSame('kontakt', WebseiteBlock::find($fremd)->seite);
        $this->get(route('webseite.start'))->assertSeeInOrder(['Erster QQ', 'Zweiter QQ']);

        // Einfuegen direkt nach einem Baustein
        $this->actingAs($this->admin())->post(route('admin.webseite.block.neu'), ['seite' => 'start', 'typ' => 'abstand', 'nach' => $a->id]);
        $reihe = WebseiteBlock::vonSeite('start')->pluck('typ', 'id')->keys()->all();
        $this->assertSame($a->id, $reihe[0]);
        $this->assertSame('abstand', WebseiteBlock::find($reihe[1])->typ);

        // Verstecken
        $this->actingAs($this->admin())->post(route('admin.webseite.block.sichtbar', $a));
        $this->assertFalse($a->fresh()->sichtbar);
        auth()->logout();
        $this->get(route('webseite.start'))->assertDontSee('Erster QQ')->assertSee('Zweiter QQ');
        $this->actingAs($this->admin())->post(route('admin.webseite.block.sichtbar', $a));
        $this->assertTrue($a->fresh()->sichtbar);

        // Kopieren mit eigenem Bild
        $bild = $this->neu('start', 'bild');
        $this->speichern($bild, ['breite' => 'breit', 'text' => 'Foto QQ'], ['bild' => UploadedFile::fake()->image('a.jpg', 400, 300)])->assertSessionHasNoErrors();
        $this->actingAs($this->admin())->post(route('admin.webseite.block.duplizieren', $bild))->assertRedirect();
        $kopie = WebseiteBlock::where('typ', 'bild')->where('id', '!=', $bild->id)->firstOrFail();
        $this->assertNotSame($bild->fresh()->wert('bild'), $kopie->wert('bild'));
        Storage::disk('local')->assertExists($kopie->wert('bild'));
        $this->assertSame($kopie->sortierung, $bild->fresh()->sortierung + 10);

        // Loeschen entfernt das Bild
        $pfad = $bild->fresh()->wert('bild');
        $this->actingAs($this->admin())->delete(route('admin.webseite.block.loeschen', $bild))->assertRedirect();
        $this->assertNull($bild->fresh());
        Storage::disk('local')->assertMissing($pfad);
        Storage::disk('local')->assertExists($kopie->wert('bild'));

        // Unbekannte Seite oder Typ
        $this->actingAs($this->admin())->post(route('admin.webseite.block.neu'), ['seite' => 'seite-999', 'typ' => 'text'])->assertSessionHasErrors('seite');
        $this->actingAs($this->admin())->post(route('admin.webseite.block.neu'), ['seite' => 'start', 'typ' => 'html'])->assertSessionHasErrors('typ');
    }

    public function test_jeder_baustein_erscheint(): void
    {
        Storage::fake('local');
        WebseiteTurnier::create(['name' => 'Dez QQ', 'datum_von' => today()->addDays(20), 'datum_bis' => today()->addDays(21), 'halle' => 'Halle QQ', 'link' => 'https://www.turnieragenda.ch/qq']);
        Sponsor::create(['name' => 'Bank QQ', 'hauptsponsor' => false]);
        Storage::disk('local')->put('webseite/dateien/r.pdf', '%PDF qq');
        $d = WebseiteDatei::create(['titel' => 'Reglement QQ', 'pfad' => 'webseite/dateien/r.pdf', 'original_name' => 'r.pdf', 'mime' => 'application/pdf']);
        $seite = WebseiteSeite::create(['titel' => 'Alles QQ', 'slug' => 'alles-qq', 'sichtbar' => true, 'sortierung' => 70]);
        $k = 'seite-'.$seite->id;

        $faelle = [
            'titel' => [['ueber' => 'Ueber QQ', 'titel' => "Titel\nQQ", 'text' => 'Einleitung QQ'], [], ['Ueber QQ', 'Titel<br />', 'Einleitung QQ']],
            'text' => [['titel' => 'Text QQ', 'text' => "- Punkt QQ\n> [Anmelden QQ](https://example.ch)"], [], ['Text QQ', '<li>Punkt QQ</li>', 'Anmelden QQ']],
            'bild' => [['breite' => 'schmal', 'text' => 'Unterschrift QQ'], ['bild' => UploadedFile::fake()->image('b.png', 300, 200)], ['Unterschrift QQ', 'data-bild="schmal"']],
            'galerie' => [['titel' => 'Galerie QQ', 'spalten' => 4], ['neue_bilder' => [UploadedFile::fake()->image('g1.jpg'), UploadedFile::fake()->image('g2.jpg')]], ['Galerie QQ', 'data-galerie="raster"', '--n: 4']],
            'video' => [['titel' => 'Video QQ', 'url' => 'https://youtu.be/dQw4w9WgXcQ'], [], ['Video QQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ']],
            'knopf' => [['knoepfe' => [['text' => 'Knopf QQ', 'link' => '/spielplan', 'stil' => 'nacht'], ['text' => '', 'link' => '']], 'ausrichtung' => 'mitte'], [], ['Knopf QQ', 'knopf-nacht', 'justify-center']],
            'links' => [['titel' => 'Links QQ', 'eintraege' => [['text' => 'Link QQ', 'link' => 'https://example.ch', 'info' => 'Info QQ']]], [], ['Links QQ', 'Link QQ', 'Info QQ', 'data-links']],
            'downloads' => [['titel' => 'Dateien QQ', 'dateien' => [$d->id]], [], ['Dateien QQ', 'Reglement QQ', route('webseite.download', $d)]],
            'tabelle' => [['titel' => 'Zeiten QQ', 'inhalt' => "Zeit | Kategorie\n09.00 | Junioren F", 'kopfzeile' => 1], [], ['Zeiten QQ', '<th', 'Junioren F']],
            'karte' => [['titel' => 'Parkplatz QQ', 'quelle' => 'adresse', 'name' => 'Turnhalle QQ', 'adresse' => 'Dorfstrasse 1', 'lat' => '47.6', 'lon' => '9.25'], [], ['Parkplatz QQ', 'Turnhalle QQ', 'openstreetmap.org/export/embed.html']],
            'turniere' => [['titel' => 'Turniere QQ', 'anzeige' => 'kommende', 'band' => 1], [], ['Turniere QQ', 'Nächstes Turnier', 'https://www.turnieragenda.ch/qq']],
            'countdown' => [['titel' => 'Countdown QQ', 'ziel' => 'naechstes', 'zeit' => '09:00'], [], ['Countdown QQ', 'data-countdown', 'Tage']],
            'sponsoren' => [['titel' => 'Partner QQ', 'anzeige' => 'band'], [], ['Partner QQ', 'Bank QQ', 'data-sponsorenband']],
            'kontakt' => [['titel' => 'Kontakt QQ', 'text' => 'Ruf an', 'email' => 'ok@example.ch', 'telefon' => '+41 71 000 00 00'], [], ['Kontakt QQ', 'mailto:ok@example.ch', 'tel:+41710000000']],
            'spalten' => [['titel' => 'Spalten QQ', 'text' => 'Links QQ', 'bild_seite' => 'links', 'knopf_text' => 'Mehr QQ', 'knopf_link' => 'https://example.ch'], ['bild' => UploadedFile::fake()->image('s.jpg')], ['Spalten QQ', 'Mehr QQ', 'data-spalten']],
            'hero' => [['ueber' => 'Banner Ueber', 'titel' => 'Banner QQ', 'text' => 'Kurz QQ', 'knopf_text' => 'Los QQ', 'knopf_link' => '/kontakt', 'hoehe' => 'gross'], [], ['Banner QQ', 'Los QQ', 'data-banner']],
            'kacheln' => [['titel' => 'Kacheln QQ', 'kacheln' => [['symbol' => 'team', 'titel' => 'Teams QQ', 'link' => 'www.example.ch', 'linktext' => ''], ['symbol' => 'pokal', 'titel' => '', 'link' => '', 'linktext' => '']]], [], ['Kacheln QQ', 'Teams QQ', 'Mehr lesen', 'href="https://www.example.ch"', 'data-kachel']],
            'team' => [['titel' => 'Team QQ', 'spalten' => 3, 'form' => 'rund', 'personen' => [['name' => 'Anna QQ', 'rolle' => 'Präsidentin QQ', 'email' => 'anna@example.ch'], ['name' => '', 'rolle' => '']]],
                ['personen_bild' => [0 => UploadedFile::fake()->image('anna.jpg', 300, 300)]], ['Team QQ', 'Anna QQ', 'Präsidentin QQ', 'data-person', 'rounded-full']],
            'faq' => [['titel' => 'Fragen QQ', 'eintraege' => [['frage' => 'Wann QQ?', 'antwort' => 'Am Samstag QQ'], ['frage' => '', 'antwort' => '']]], [], ['Fragen QQ', '<details', 'Am Samstag QQ']],
            'abstand' => [['groesse' => 'gross', 'linie' => 1], [], ['data-abstand', 'h-20']],
        ];
        $this->assertSame(array_keys(Bausteine::TYPEN), array_keys($faelle));
        foreach ($faelle as $typ => [$daten, $extra]) {
            $b = $this->neu($k, $typ);
            $this->speichern($b, $daten, $extra + ['hintergrund' => 'weiss'])->assertSessionHasNoErrors();
        }
        $this->assertCount(2, WebseiteBlock::where('seite', $k)->where('typ', 'galerie')->first()->wert('bilder'));
        $this->assertCount(1, WebseiteBlock::where('seite', $k)->where('typ', 'knopf')->first()->wert('knoepfe'));
        $this->assertCount(1, WebseiteBlock::where('seite', $k)->where('typ', 'faq')->first()->wert('eintraege'));

        auth()->logout();
        $antwort = $this->get('/alles-qq')->assertOk();
        foreach ($faelle as $typ => [, , $erwartet]) {
            $antwort->assertSee('data-baustein="'.$typ.'"', false);
            foreach ($erwartet as $text) {
                $antwort->assertSee($text, false);
            }
        }
        // Datei aus dem Download-Baustein ist herunterladbar
        $this->get(route('webseite.download', $d))->assertOk();

        // Gestalter zeigt alle Bausteine mit Formular
        $editor = $this->actingAs($this->admin())->get('/alles-qq?gestalten=1')->assertOk();
        foreach (array_keys($faelle) as $typ) {
            $editor->assertSee('data-baustein-formular="'.$typ.'"', false);
        }
    }

    public function test_links_einfuegen(): void
    {
        Storage::fake('local');
        $seite = WebseiteSeite::create(['titel' => 'Links QQ', 'slug' => 'links-qq', 'sichtbar' => true, 'sortierung' => 70]);
        $k = 'seite-'.$seite->id;

        // Linkliste: interne und externe Links, Beschreibung, leere Zeilen fallen weg
        $b = $this->neu($k, 'links');
        $this->speichern($b, ['titel' => 'Nützliche Links QQ', 'eintraege' => [
            ['text' => 'Verband QQ', 'link' => 'https://www.football.ch', 'info' => 'Regeln und Kategorien'],
            ['text' => 'Spielplan QQ', 'link' => '/spielplan', 'info' => ''],
            ['text' => '', 'link' => '', 'info' => ''],
        ]])->assertSessionHasNoErrors();
        $this->assertCount(2, $b->fresh()->daten['eintraege']);
        $this->speichern($b, ['eintraege' => [['text' => 'Böse', 'link' => 'javascript:alert(1)']]])->assertSessionHasErrors('daten.eintraege.0.link');

        // Bild mit Link
        $bild = $this->neu($k, 'bild');
        $this->speichern($bild, ['breite' => 'breit', 'link' => 'https://example.ch/fotos'], ['bild' => UploadedFile::fake()->image('b.png', 300, 200)])->assertSessionHasNoErrors();
        $this->speichern($bild, ['breite' => 'breit', 'link' => 'data:text/html,x'])->assertSessionHasErrors('daten.link');

        auth()->logout();
        $html = $this->get('/links-qq')->assertOk()->assertSee('data-links', false)->assertSee('Nützliche Links QQ')->assertSee('Regeln und Kategorien')->getContent();
        $this->assertStringContainsString('href="https://www.football.ch" class="flex', $html);
        $this->assertStringContainsString('href="/spielplan"', $html);
        $this->assertMatchesRegularExpression('#<a href="https://example.ch/fotos" class="block"\s+target="_blank" rel="noopener"\s*>#', $html);

        // Editor: Werkzeugleiste ueber formatierten Texten und Liste der eigenen Seiten als Linkziele
        $this->neu($k, 'text');
        $this->actingAs($this->admin())->get('/links-qq?gestalten=1')->assertOk()
            ->assertSee('data-texteditor', false)->assertSee('<datalist id="webseite-links">', false)->assertSee('value="/links-qq"', false)->assertSee('value="/spielplan"', false);
    }

    public function test_gestalten_direkt_auf_der_seite(): void
    {
        $admin = $this->admin();
        // Besucher und Mitglieder sehen nie den Gestalten-Modus
        $this->get('/infos?gestalten=1')->assertOk()->assertDontSee('data-gestalten-leiste', false);
        $this->actingAs($this->person('mitglied'))->get('/infos?gestalten=1')->assertOk()->assertDontSee('data-gestalten-leiste', false);
        auth()->logout();

        // Admin: Leiste, Seitenwahl, Hinzufuegen, Bearbeitungsfeld je Baustein, auch versteckte und leere Bausteine
        $text = $this->neu('infos', 'text');
        $this->speichern($text, ['text' => 'Sichtbar QQ']);
        $leer = $this->neu('infos', 'links');
        $weg = $this->neu('infos', 'text');
        $this->speichern($weg, ['text' => 'Versteckt QQ']);
        $this->actingAs($admin)->post(route('admin.webseite.block.sichtbar', $weg), ['gestalten' => 1]);
        $html = $this->actingAs($admin)->get('/infos?gestalten=1')->assertOk()
            ->assertSee('data-gestalten-leiste', false)->assertSee('data-baustein-hinzufuegen', false)->assertSee('data-handy-ansicht', false)
            ->assertSee('Sichtbar QQ')->assertSee('Versteckt QQ')->assertSee('Links: noch leer')
            ->assertSee('data-gestalten="'.$text->id.'"', false)->assertSee('data-baustein-formular="text"', false)->assertSee('<datalist id="webseite-links">', false)->getContent();
        $this->assertMatchesRegularExpression('/data-gestalten="'.$weg->id.'"\s+data-versteckt/', $html);
        // Ohne ?gestalten nur ein Knopf zum Gestalten, versteckte Bausteine bleiben weg
        $this->actingAs($admin)->get('/infos')->assertSee('Diese Seite gestalten')->assertDontSee('Versteckt QQ')->assertDontSee('data-gestalten-leiste', false);

        // Aus dem Gestalten-Modus geht es nach jeder Aktion zurueck auf die Seite
        $this->actingAs($admin)->post(route('admin.webseite.block.neu'), ['seite' => 'infos', 'typ' => 'bild', 'nach' => $text->id, 'gestalten' => 1])
            ->assertRedirectContains('/infos?gestalten=1&offen=');
        $this->speichern($text, ['text' => 'Neu QQ'], ['gestalten' => 1])->assertRedirectContains('/infos?gestalten=1#baustein-'.$text->id);
        $this->actingAs($admin)->post(route('admin.webseite.block.verschieben', $text), ['richtung' => 'runter', 'gestalten' => 1])->assertRedirectContains('/infos?gestalten=1');
        $this->actingAs($admin)->delete(route('admin.webseite.block.loeschen', $leer), ['gestalten' => 1])->assertRedirect(url('/infos').'?gestalten=1');
        // Bearbeitet wird nur noch im Gestalter, auch ohne Angabe
        $this->speichern($text, ['text' => 'Neu QQ'])->assertRedirectContains('/infos?gestalten=1#baustein-'.$text->id);

        // Leiste: Einstellungen der Webseite, diese Seite, Fertig fuehrt auf die Seite
        $this->actingAs($admin)->get('/infos?gestalten=1')->assertSee('data-webseite-einstellungen', false)->assertSee('data-diese-seite', false)
            ->assertSee('data-panel="kopf"', false)->assertSee('data-panel="turniere"', false)->assertSee('data-panel="sponsoren"', false)->assertSee('href="'.url('/infos').'" class="ml-auto', false);
    }

    public function test_downloads_verwalten_und_hochladen(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $seite = WebseiteSeite::create(['titel' => 'Dl QQ', 'slug' => 'dl-qq', 'sichtbar' => true, 'sortierung' => 70]);
        // Dateien in der Dateiablage des OK-Tools stehen hier nicht zur Wahl
        Storage::disk('local')->put('dokumente/intern.pdf', '%PDF qq');
        Dokument::create(['titel' => 'Intern QQ', 'typ' => 'datei', 'pfad' => 'dokumente/intern.pdf', 'mime' => 'application/pdf', 'user_id' => $admin->id]);
        $b = $this->neu('seite-'.$seite->id, 'downloads');

        // Direkt hochladen, Reihenfolge wie gewaehlt
        $this->speichern($b, ['titel' => 'Unterlagen'], ['neue_dateien' => [UploadedFile::fake()->create('Reglement QQ.pdf', 30, 'application/pdf'), UploadedFile::fake()->create('Anfahrt QQ.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->create('Liste QQ.xlsx', 10)]])->assertSessionHasNoErrors();
        [$reglement, $anfahrt, $liste] = WebseiteDatei::orderBy('id')->get()->all();
        $this->assertSame([$reglement->id, $anfahrt->id, $liste->id], $b->fresh()->daten['dateien']);
        $this->assertSame('Reglement QQ', $reglement->titel);
        $this->assertSame(1, Dokument::count());

        // Neu ordnen, Anzeigename, doppelte fallen weg, eine entfernen
        $this->speichern($b, ['titel' => 'Unterlagen', 'dateien' => [$anfahrt->id, $reglement->id, $anfahrt->id], 'namen' => [$reglement->id => 'Reglement 2027']])->assertSessionHasNoErrors();
        $this->assertSame([$anfahrt->id, $reglement->id], $b->fresh()->daten['dateien']);
        // Nicht mehr verwendet: geloescht
        $this->assertNull(WebseiteDatei::find($liste->id));
        Storage::disk('local')->assertMissing($liste->pfad);

        $html = $this->actingAs($admin)->get('/dl-qq?gestalten=1')->assertOk()->assertSee('data-downloads-editor', false)->getContent();
        $this->assertStringNotContainsString('Intern QQ', $html);
        auth()->logout();
        $this->get('/dl-qq')->assertSeeInOrder(['Anfahrt QQ', 'Reglement 2027'])->assertDontSee('Liste QQ');
        $this->get(route('webseite.download', $reglement))->assertOk();
        $this->get(route('webseite.download', $liste->id))->assertNotFound();

        // Dieselbe Datei in einem zweiten Baustein: bleibt, wenn sie aus dem ersten entfernt wird
        $zwei = $this->neu('seite-'.$seite->id, 'downloads');
        $this->speichern($zwei, ['titel' => 'Auch', 'dateien' => [$reglement->id]])->assertSessionHasNoErrors();
        $this->speichern($b, ['titel' => 'Unterlagen', 'dateien' => [$anfahrt->id]])->assertSessionHasNoErrors();
        $this->assertNotNull($reglement->fresh());
        // Versteckte Seite: nicht herunterladbar
        $seite->update(['sichtbar' => false]);
        auth()->logout();
        $this->get(route('webseite.download', $anfahrt))->assertNotFound();

        // Unerlaubte Dateitypen und fremde IDs
        $this->speichern($b, [], ['neue_dateien' => [UploadedFile::fake()->createWithContent('x.svg', '<svg onload="alert(1)"/>')]])->assertSessionHasErrors('neue_dateien.0');
        $this->speichern($b, ['dateien' => [99999]])->assertSessionHasErrors('daten.dateien.0');
    }

    public function test_hintergrund_nur_aus_palette(): void
    {
        $b = $this->neu('start', 'text');
        $this->speichern($b, ['text' => 'Farbe QQ'], ['hintergrund' => 'gelb'])->assertSessionHasErrors('hintergrund');
        $this->speichern($b, ['text' => 'Farbe QQ'], ['hintergrund' => 'nacht', 'breite' => 'halb'])->assertSessionHasNoErrors();
        $this->get(route('webseite.start'))->assertSee('flaeche-nacht', false);
        $this->assertSame('halb', $b->fresh()->breite);
    }

    public function test_galerie_mehrere_bilder_ordnen_beschriften_loeschen(): void
    {
        Storage::fake('local');
        $g = $this->neu('start', 'galerie');
        $this->speichern($g, ['spalten' => 3], ['neue_bilder' => [UploadedFile::fake()->image('1.jpg', 2500, 1000), UploadedFile::fake()->image('2.png'), UploadedFile::fake()->image('3.webp')]])->assertSessionHasNoErrors();
        $bilder = $g->fresh()->wert('bilder');
        $this->assertCount(3, $bilder);
        $this->assertSame(2000, getimagesizefromstring(Storage::disk('local')->get($bilder[0]['pfad']))[0]);
        $this->assertStringEndsWith('.png', $bilder[1]['pfad']);

        // Drittes nach vorne, erstes loeschen, Unterschrift setzen
        $this->speichern($g, ['spalten' => 3, 'bilder' => [
            0 => ['text' => '', 'pos' => 10, 'entfernen' => 1],
            1 => ['text' => 'Zwei QQ', 'pos' => 30, 'entfernen' => 0],
            2 => ['text' => 'Drei QQ', 'pos' => 20, 'entfernen' => 0],
        ]])->assertSessionHasNoErrors();
        $neu = $g->fresh()->wert('bilder');
        $this->assertSame(['Drei QQ', 'Zwei QQ'], array_column($neu, 'text'));
        Storage::disk('local')->assertMissing($bilder[0]['pfad']);
        $this->get(route('webseite.start'))->assertSeeInOrder(['Drei QQ', 'Zwei QQ']);

        // SVG und andere Dateien gehen nicht
        $this->speichern($g, ['spalten' => 3], ['neue_bilder' => [UploadedFile::fake()->createWithContent('x.svg', '<svg onload="alert(1)"/>')]])->assertSessionHasErrors('neue_bilder.0');
        $this->assertCount(2, $g->fresh()->wert('bilder'));
    }

    public function test_video_nur_youtube_und_vimeo(): void
    {
        foreach ([
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0',
            'https://youtu.be/dQw4w9WgXcQ?t=3' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0',
            'https://www.youtube.com/shorts/dQw4w9WgXcQ' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0',
            'https://vimeo.com/76979871' => 'https://player.vimeo.com/video/76979871?dnt=1',
            'https://player.vimeo.com/video/76979871' => 'https://player.vimeo.com/video/76979871?dnt=1',
        ] as $url => $embed) {
            $this->assertSame($embed, Bausteine::video($url)['embed'] ?? null, $url);
        }
        foreach (['javascript:alert(1)', 'https://evil.example/watch?v=dQw4w9WgXcQ', 'https://www.youtube.com.evil.ch/watch?v=dQw4w9WgXcQ', 'https://www.youtube.com/watch?v="><script>',
            'https://vimeo.com/abc', 'ftp://youtu.be/dQw4w9WgXcQ', 'https://youtu.be/kurz'] as $boese) {
            $this->assertNull(Bausteine::video($boese), $boese);
        }
        $v = $this->neu('start', 'video');
        $this->speichern($v, ['url' => 'https://evil.example/video.mp4'])->assertSessionHasErrors('daten.url');
        $this->speichern($v, ['url' => 'https://vimeo.com/76979871'])->assertSessionHasNoErrors();
        $this->get(route('webseite.start'))->assertSee('https://player.vimeo.com/video/76979871?dnt=1', false)->assertSee('Video abspielen');
    }

    public function test_kopf_fuss_social_impressum_datenschutz(): void
    {
        $admin = $this->admin();
        // Standard
        // Standard: Kopf wie fcmuensterlingen.ch, ohne Kontakt im Fuss
        $this->get(route('webseite.start'))->assertSee('RAIFFEISEN')->assertSee('HALLENCUP')->assertSee('data-kopf="verein"', false)->assertSee('fcm-logo-rot.svg')
            ->assertDontSee('data-social', false)->assertDontSee('data-recht', false)->assertDontSee('mailto:', false);

        // Falsche Links
        $this->actingAs($admin)->post(route('admin.webseite.kopf'), ['social' => ['instagram' => 'javascript:alert(1)']])->assertSessionHasErrors('social.instagram');
        $this->actingAs($admin)->post(route('admin.webseite.kopf'), ['social' => ['facebook' => 'https://evil.example/fcm']])->assertSessionHasErrors('social.facebook');

        $this->actingAs($admin)->post(route('admin.webseite.kopf'), [
            'zeile1' => 'FCM', 'zeile2' => 'HALLENTURNIER QQ', 'zeile3' => 'SEIT 1990', 'fuss' => 'Fusszeile QQ', 'stil' => 'anstoss',
            'social' => ['instagram' => 'https://www.instagram.com/fcm', 'facebook' => '', 'youtube' => 'https://youtube.com/@fcm', 'tiktok' => '', 'website' => 'https://www.fcmuensterlingen.ch'],
        ])->assertSessionHasNoErrors();
        auth()->logout();
        $start = $this->get(route('webseite.start'));
        $start->assertSee('HALLENTURNIER QQ')->assertSee('SEIT 1990')->assertSee('Fusszeile QQ')->assertSee('data-social', false)
            ->assertSee('https://www.instagram.com/fcm')->assertSee('aria-label="YouTube"', false)->assertSee('https://www.fcmuensterlingen.ch')->assertDontSee('aria-label="Facebook"', false);

        // Impressum erscheint in der Fusszeile, sobald es Inhalt hat
        $b = $this->neu('impressum', 'text');
        $this->speichern($b, ['titel' => 'Verantwortlich', 'text' => 'FC Münsterlingen QQ'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get(route('webseite.start'))->assertSee('data-recht', false)->assertSee(route('webseite.impressum'))->assertDontSee(route('webseite.datenschutz'));
        $this->get(route('webseite.impressum'))->assertOk()->assertSee('FC Münsterlingen QQ');
        // Ein leerer Baustein reicht nicht, erst mit Inhalt erscheint der Link
        $ds = $this->neu('datenschutz', 'text');
        auth()->logout();
        $this->get(route('webseite.start'))->assertDontSee(route('webseite.datenschutz'));
        $this->speichern($ds, ['text' => 'Wir speichern nichts QQ'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get(route('webseite.start'))->assertSee(route('webseite.datenschutz'));
        // Adressen sind fuer eigene Seiten gesperrt
        $this->actingAs($admin)->post(route('admin.webseite.seite.speichern'), ['titel' => 'Impressum'])->assertSessionHasErrors('slug');
    }

    public function test_seo_pro_seite(): void
    {
        $this->actingAs($this->admin())->post(route('admin.webseite.meta', 'spielplan'), ['seo_titel' => 'Spielplan Hallencup QQ', 'seo_beschreibung' => 'Alle Spiele <b>QQ</b>'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get(route('webseite.spielplan'))->assertSee('<title>Spielplan Hallencup QQ</title>', false)->assertSee('content="Alle Spiele &lt;b&gt;QQ&lt;/b&gt;"', false);
        $this->get(route('webseite.infos'))->assertSee('<title>Infos | Raiffeisen-Hallencup FC Münsterlingen</title>', false);
        $this->actingAs($this->admin())->post(route('admin.webseite.meta', 'spielplan'), ['seo_beschreibung' => str_repeat('x', 161)])->assertSessionHasErrors('seo_beschreibung');
        $this->actingAs($this->admin())->post(route('admin.webseite.meta', 'gibtsnicht'))->assertNotFound();
    }

    public function test_nicht_admin_darf_nichts(): void
    {
        $m = $this->person('mitglied');
        $b = WebseiteBlock::where('seite', 'start')->firstOrFail();
        foreach ([
            ['post', route('admin.webseite.block.neu'), ['seite' => 'start', 'typ' => 'text']],
            ['post', route('admin.webseite.block.speichern', $b), ['daten' => ['titel' => 'Hack']]],
            ['post', route('admin.webseite.block.verschieben', $b), ['richtung' => 'runter']],
            ['post', route('admin.webseite.block.sichtbar', $b), []],
            ['post', route('admin.webseite.block.duplizieren', $b), []],
            ['post', route('admin.webseite.block.reihenfolge'), ['seite' => 'start', 'ids' => [$b->id]]],
            ['delete', route('admin.webseite.block.loeschen', $b), []],
            ['post', route('admin.webseite.kopf'), ['zeile2' => 'Hack']],
            ['post', route('admin.webseite.meta', 'start'), ['seo_titel' => 'Hack']],
            ['get', route('admin.webseite.editor', 'start'), []],
        ] as [$methode, $url, $daten]) {
            $this->actingAs($m)->{$methode}($url, $daten)->assertForbidden();
        }
        auth()->logout();
        $this->post(route('admin.webseite.block.neu'), ['seite' => 'start', 'typ' => 'text'])->assertRedirect(route('anmelden'));
        $this->assertSame(2, WebseiteBlock::where('seite', 'start')->count());
        $this->assertTrue($b->fresh()->sichtbar);
    }

    public function test_kein_xss_in_bausteinen(): void
    {
        Storage::fake('local');
        $x = '<script>alert(1)</script>';
        $k = 'seite-'.WebseiteSeite::create(['titel' => 'XSS QQ', 'slug' => 'xss-qq', 'sichtbar' => true])->id;
        $faelle = [
            'titel' => ['ueber' => $x, 'titel' => $x, 'text' => $x],
            'text' => ['titel' => $x, 'text' => $x."\n[Klick](javascript:alert(1))\n> [Knopf](javascript:alert(2))"],
            'bild' => ['breite' => 'breit', 'text' => $x, 'alt' => '"><img src=x onerror=alert(1)>'],
            'galerie' => ['titel' => $x, 'spalten' => 2],
            'video' => ['titel' => $x, 'url' => 'https://youtu.be/dQw4w9WgXcQ', 'text' => $x],
            'tabelle' => ['titel' => $x, 'inhalt' => $x.' | <b>fett</b>', 'kopfzeile' => 0],
            'karte' => ['titel' => $x, 'quelle' => 'adresse', 'name' => $x, 'adresse' => $x],
            'turniere' => ['titel' => $x, 'anzeige' => 'kommende'],
            'countdown' => ['titel' => $x, 'ziel' => 'datum', 'datum' => today()->addDays(5)->toDateString()],
            'sponsoren' => ['titel' => $x, 'anzeige' => 'gross'],
            'kontakt' => ['titel' => $x, 'text' => $x, 'email' => 'ok@example.ch'],
            'spalten' => ['titel' => $x, 'text' => $x, 'bild_seite' => 'rechts'],
            'hero' => ['ueber' => $x, 'titel' => $x, 'text' => $x, 'hoehe' => 'normal'],
            'faq' => ['titel' => $x, 'eintraege' => [['frage' => $x, 'antwort' => $x]]],
        ];
        foreach ($faelle as $typ => $daten) {
            $b = $this->neu($k, $typ);
            $extra = $typ === 'galerie' ? ['neue_bilder' => [UploadedFile::fake()->image('a.jpg')]] : ($typ === 'bild' ? ['bild' => UploadedFile::fake()->image('a.jpg')] : []);
            $this->speichern($b, $daten, $extra)->assertSessionHasNoErrors();
        }
        // Galerie-Unterschrift mit Skript
        $g = WebseiteBlock::where('seite', $k)->where('typ', 'galerie')->first();
        $this->speichern($g, ['spalten' => 2, 'bilder' => [0 => ['text' => '</script><script>alert(3)</script>', 'pos' => 10]]])->assertSessionHasNoErrors();
        // Gefaehrliche Knopf-Links werden abgelehnt
        $kn = $this->neu($k, 'knopf');
        $this->speichern($kn, ['knoepfe' => [['text' => 'X', 'link' => 'javascript:alert(1)', 'stil' => 'rot']], 'ausrichtung' => 'links'])->assertSessionHasErrors('daten.knoepfe.0.link');
        $this->speichern($kn, ['knoepfe' => [['text' => $x, 'link' => 'https://example.ch/"onmouseover="alert(1)', 'stil' => 'rot']], 'ausrichtung' => 'links'])->assertSessionHasErrors();
        $h = WebseiteBlock::where('seite', $k)->where('typ', 'hero')->first();
        $this->speichern($h, ['titel' => 'X', 'knopf_text' => 'X', 'knopf_link' => 'data:text/html,hi', 'hoehe' => 'normal'])->assertSessionHasErrors('daten.knopf_link');

        auth()->logout();
        $html = $this->get('/xss-qq')->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringNotContainsString('</script><script>alert(3)', $html);
        $this->assertStringNotContainsString('href="javascript', $html);
        $this->assertStringNotContainsString('onerror=alert', str_replace('onerror=alert(1)&gt;', '', $html));
        $this->assertStringNotContainsString('<b>fett</b>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);

        // Editor zeigt die Werte ebenfalls maskiert
        $editor = $this->actingAs($this->admin())->get(\App\Support\Webseite::seitenUrl($k).'?gestalten=1')->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert', $editor);
    }

    public function test_bisherige_inhalte_werden_uebernommen(): void
    {
        Storage::fake('local');
        // Zustand vor der Umstellung nachbauen
        foreach (['begruessung' => 'Hallo QQ', 'anfahrt' => 'Bus QQ', 'festwirtschaft' => 'Grill QQ', 'allgemein' => '', 'kontakt' => 'Ruf an QQ', 'email' => 'alt@example.ch', 'titelbild' => 'webseite/bilder/'.str_repeat('a', 24).'.jpg'] as $k => $w) {
            Einstellung::setze('webseite.'.$k, $w);
        }
        Einstellung::setze('webseite.reiter', ['start' => ['name' => 'Hallencup QQ', 'sichtbar' => true, 'sortierung' => 10]]);
        Storage::disk('local')->put('webseite/bilder/'.str_repeat('a', 24).'.jpg', 'x');
        Storage::disk('local')->put('dokumente/p.pdf', '%PDF');
        $d = Dokument::create(['titel' => 'Plan QQ', 'typ' => 'datei', 'pfad' => 'dokumente/p.pdf', 'mime' => 'application/pdf', 'user_id' => $this->admin()->id]);
        $seite = WebseiteSeite::where('slug', 'internes-hallenturnier')->first();
        $seite->update(['inhalt' => "## Alt QQ\nInhalt", 'bild_pfad' => 'webseite/bilder/'.str_repeat('b', 24).'.jpg', 'sichtbar' => true]);
        $seite->dokumente()->attach($d->id);

        Schema::dropIfExists('webseite_bloecke');
        (include database_path('migrations/2026_12_01_000100_webseite_bloecke.php'))->up();
        // Downloads kommen danach als eigene Kopie in die Ablage der Webseite
        (include database_path('migrations/2026_12_09_000200_webseite_dateien.php'))->uebernehmen();

        $this->assertSame(['bild', 'titel', 'turniere'], WebseiteBlock::vonSeite('start')->pluck('typ')->all());
        $this->assertSame('Hallo QQ', WebseiteBlock::where('seite', 'start')->where('typ', 'titel')->first()->wert('text'));
        $this->assertSame('Hallencup QQ', WebseiteBlock::where('seite', 'start')->where('typ', 'turniere')->first()->wert('titel'));
        $this->assertSame(['titel', 'karte', 'text', 'text', 'downloads'], WebseiteBlock::vonSeite('infos')->pluck('typ')->all());
        $this->assertSame('alt@example.ch', WebseiteBlock::where('seite', 'kontakt')->where('typ', 'kontakt')->first()->wert('email'));
        $eigen = WebseiteBlock::vonSeite('seite-'.$seite->id)->get();
        $this->assertSame(['titel', 'bild', 'text', 'downloads'], $eigen->pluck('typ')->all());
        $kopie = WebseiteDatei::where('dokument_id', $d->id)->firstOrFail();
        $this->assertSame([$kopie->id], $eigen->last()->wert('dateien'));
        $this->assertNotSame($d->pfad, $kopie->pfad);
        $this->assertTrue($eigen[2]->wert('akzent'));

        $this->get(route('webseite.start'))->assertSee('Hallo QQ')->assertSee('data-bild="voll"', false)->assertSee('Hallencup QQ')->assertSee('Die nächsten Turnierdaten folgen');
        $this->get(route('webseite.infos'))->assertSee('Bus QQ')->assertSee('Grill QQ')->assertSee('Anfahrt und Parkieren');
        $this->get(route('webseite.kontakt'))->assertSee('Ruf an QQ')->assertSee('mailto:alt@example.ch', false);
        $this->get('/internes-hallenturnier')->assertSee('<h3>Alt QQ</h3>', false)->assertSee('Plan QQ');
        $this->get(route('webseite.download', $kopie))->assertOk();
        // Alter Link aus der Zeit der Dateiablage leitet weiter; die Datei im Tool zu loeschen trifft die Webseite nicht
        $this->get('/downloads/'.$d->id)->assertStatus(301)->assertRedirect(route('webseite.download', $kopie));
        $d->delete();
        Storage::disk('local')->delete('dokumente/p.pdf');
        $this->get(route('webseite.download', $kopie))->assertOk();
        $this->assertSame(DB::table('webseite_bloecke')->count(), WebseiteBlock::count());
    }

    public function test_turniere_im_spielplan_und_countdown(): void
    {
        $a = WebseiteTurnier::create(['name' => 'Dez QQ', 'datum_von' => today()->addDays(20), 'datum_bis' => today()->addDays(21), 'halle' => 'Halle QQ', 'ort' => 'Altnau', 'adresse' => 'Schulweg 1']);
        $this->get(route('webseite.spielplan'))->assertSee('Kommende Turniere')->assertSee($a->webseiteDatum());
        $this->get(route('webseite.infos'))->assertSee('Schulweg 1')->assertDontSee('Die Infos folgen');
        $c = $this->neu('start', 'countdown');
        $this->speichern($c, ['titel' => 'Noch QQ', 'ziel' => 'naechstes', 'zeit' => '09:00'])->assertSessionHasNoErrors();
        $this->get(route('webseite.start'))->assertSee('Noch QQ')->assertSee($a->datum_von->format('Y-m-d').'T09:00:00', false);
        // Eigenes Datum in der Vergangenheit: kein Countdown
        $this->speichern($c, ['titel' => 'Vorbei QQ', 'ziel' => 'datum', 'datum' => today()->subDay()->toDateString()])->assertSessionHasNoErrors();
        $this->get(route('webseite.start'))->assertDontSee('Vorbei QQ');
        $this->speichern($c, ['titel' => 'X', 'ziel' => 'datum', 'datum' => ''])->assertSessionHasErrors('daten.datum');
    }
}
