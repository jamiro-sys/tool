<?php

namespace Tests\Feature;

use App\Models\Einstellung;
use App\Models\Sponsor;
use App\Models\WebseiteBlock;
use App\Support\Bausteine;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Webseite im Grundgeruest wie fcmuensterlingen.ch: Kopf, Fuss, Banner rot getoent, Kacheln, Sponsorengruppen, Grundgeruest. */
class WebseiteGrundgeruestTest extends OkTestCase
{
    protected ?\App\Models\User $admin = null;

    protected function admin(): \App\Models\User
    {
        return $this->admin ??= $this->person('admin');
    }

    public function test_grundgeruest_kommt_zuoberst_und_nicht_doppelt(): void
    {
        $vorher = WebseiteBlock::vonSeite('start')->pluck('typ')->all();
        $this->assertContains('turniere', $vorher);
        $this->actingAs($this->admin())->get(route('webseite.start').'?gestalten=1')->assertOk()->assertSee('data-grundgeruest', false)->assertSee('Aufbau wie fcmuensterlingen.ch');

        $this->post(route('admin.webseite.block.grundgeruest'), ['seite' => 'start'])->assertRedirect()->assertSessionHas('erfolg');
        $typen = WebseiteBlock::vonSeite('start')->pluck('typ')->all();
        // Banner und Kacheln oben, Sponsoren unten; die vorhandene Turnierliste kommt nicht doppelt
        $this->assertSame(array_merge(['hero', 'kacheln'], $vorher, ['sponsoren']), $typen);
        $this->assertSame(1, collect($typen)->filter(fn ($t) => $t === 'turniere')->count());
        $this->assertSame('rot', WebseiteBlock::where('seite', 'start')->where('typ', 'hero')->first()->hintergrund);
        $this->assertSame('gruppen', WebseiteBlock::where('seite', 'start')->where('typ', 'sponsoren')->first()->wert('anzeige'));
        $this->assertSame('rot', WebseiteBlock::where('seite', 'start')->where('typ', 'hero')->first()->wert('bildstil'));

        // Zweites Mal: nichts mehr zu tun
        $this->post(route('admin.webseite.block.grundgeruest'), ['seite' => 'start'])->assertSessionHas('warnung');
        $this->assertCount(count($typen), WebseiteBlock::vonSeite('start')->get());
        $this->get(route('webseite.start').'?gestalten=1')->assertDontSee('data-grundgeruest', false);

        // Leere Bausteine sehen Besucher nicht
        auth()->logout();
        $this->get(route('webseite.start'))->assertOk()->assertDontSee('data-banner', false)->assertDontSee('data-kacheln', false);
    }

    public function test_grundgeruest_nur_fuer_admin_und_echte_seiten(): void
    {
        $this->actingAs($this->person('mitglied'))->post(route('admin.webseite.block.grundgeruest'), ['seite' => 'start'])->assertForbidden();
        $this->actingAs($this->admin())->post(route('admin.webseite.block.grundgeruest'), ['seite' => 'gibtsnicht'])->assertSessionHasErrors('seite');
    }

    public function test_kopf_und_fuss_wie_fcmuensterlingen(): void
    {
        $start = $this->get(route('webseite.start'))->assertOk();
        $start->assertSee('data-kopf="verein"', false)->assertSee('data-fuss', false)->assertSee('fcm-logo-negativ.svg')->assertSee('© '.now()->year);
        // Ohne eigene Angaben steht im Fuss nur der Link zur Kontaktseite, keine Adresse und keine E-Mail
        $start->assertSee('data-fuss-kontakt', false)->assertDontSee('mailto:', false);

        $this->actingAs($this->admin())->post(route('admin.webseite.kopf'), ['email' => 'keine-mail'])->assertSessionHasErrors('email');
        $this->post(route('admin.webseite.kopf'), ['stil' => 'quer'])->assertSessionHasErrors('stil');
        $this->post(route('admin.webseite.kopf'), ['kontakt' => "Verein QQ\nPostfach <b>QQ</b>", 'email' => 'info@example.ch'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get(route('webseite.start'))->assertSee('data-fuss-kontakt', false)->assertSee('Verein QQ')->assertSee('Postfach &lt;b&gt;QQ&lt;/b&gt;', false)
            ->assertSee('mailto:info@example.ch')->assertSee(route('webseite.kontakt'));

        // Wahlweise Kopfzeile «Anstoss»
        $this->actingAs($this->admin())->post(route('admin.webseite.kopf'), ['stil' => 'anstoss'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get(route('webseite.start'))->assertDontSee('data-kopf="verein"', false)->assertSee('fcm-logo-negativ.svg')->assertSee('FC MÜNSTERLINGEN');
        $this->assertSame('anstoss', Einstellung::wert('webseite.kopf')['stil']);
    }

    public function test_banner_rot_getoent_und_alte_banner_bleiben_dunkel(): void
    {
        Storage::fake('local');
        $this->actingAs($this->admin())->post(route('admin.webseite.block.neu'), ['seite' => 'infos', 'typ' => 'hero']);
        $b = WebseiteBlock::where('seite', 'infos')->where('typ', 'hero')->latest('id')->first();
        $this->post(route('admin.webseite.block.speichern', $b), ['daten' => ['titel' => 'Banner QQ', 'hoehe' => 'gross', 'bildstil' => 'rot'], 'bild' => UploadedFile::fake()->image('b.jpg', 1600, 900)])->assertSessionHasNoErrors();
        $this->post(route('admin.webseite.block.speichern', $b), ['daten' => ['bildstil' => 'bunt', 'hoehe' => 'gross']])->assertSessionHasErrors('daten.bildstil');
        auth()->logout();
        $this->get(route('webseite.infos'))->assertSee('data-bildstil="rot"', false)->assertSee('mix-blend-screen')->assertSee('Banner QQ');

        // Ein Banner von frueher ohne Bildstil bleibt dunkel abgedeckt
        $daten = $b->fresh()->daten;
        unset($daten['bildstil']);
        $b->update(['daten' => $daten]);
        $this->get(route('webseite.infos'))->assertDontSee('data-bildstil="rot"', false)->assertSee('bg-nacht/60');
    }

    public function test_kacheln_pruefen_und_sicher(): void
    {
        $this->actingAs($this->admin())->post(route('admin.webseite.block.neu'), ['seite' => 'infos', 'typ' => 'kacheln']);
        $b = WebseiteBlock::where('seite', 'infos')->where('typ', 'kacheln')->latest('id')->first();
        $k = fn ($t, $l = '') => ['symbol' => 'team', 'titel' => $t, 'link' => $l, 'linktext' => ''];
        $this->post(route('admin.webseite.block.speichern', $b), ['daten' => ['kacheln' => [$k('A'), $k('B'), $k('C'), $k('D'), $k('E')]]])->assertSessionHasErrors('daten.kacheln');
        $this->post(route('admin.webseite.block.speichern', $b), ['daten' => ['kacheln' => [$k('', '/infos')]]])->assertSessionHasErrors('daten.kacheln.0.titel');
        $this->post(route('admin.webseite.block.speichern', $b), ['daten' => ['kacheln' => [$k('X', 'javascript:alert(1)')]]])->assertSessionHasErrors('daten.kacheln.0.link');
        $this->post(route('admin.webseite.block.speichern', $b), ['daten' => ['kacheln' => [['symbol' => 'boese', 'titel' => 'X']]]])->assertSessionHasErrors('daten.kacheln.0.symbol');
        $this->post(route('admin.webseite.block.speichern', $b), ['daten' => ['kacheln' => [['symbol' => 'pokal', 'titel' => '<script>x</script>', 'link' => '/kontakt', 'linktext' => 'Zum Kontakt'], $k('Ohne Link')]]])->assertSessionHasNoErrors();
        $this->assertSame('pokal', $b->fresh()->wert('kacheln.0.symbol'));
        auth()->logout();
        $this->get(route('webseite.infos'))->assertSee('&lt;script&gt;x&lt;/script&gt;', false)->assertDontSee('<script>x</script>', false)
            ->assertSee('Zum Kontakt')->assertSee('Ohne Link')->assertSee('sm:grid-cols-2', false);
    }

    public function test_sponsoren_nach_gruppen(): void
    {
        $this->actingAs($this->admin())->post(route('admin.webseite.sponsor'), ['name' => 'Ausruester QQ', 'gruppe' => 'Ausrüster', 'sortierung' => 5])->assertSessionHasNoErrors();
        $this->post(route('admin.webseite.sponsor'), ['name' => 'Co QQ', 'gruppe' => 'Co-Sponsoren', 'sortierung' => 2]);
        $this->post(route('admin.webseite.sponsor'), ['name' => 'Bank QQ', 'hauptsponsor' => 1]);
        $this->post(route('admin.webseite.sponsor'), ['name' => 'Ohne QQ']);
        $this->assertSame('Ausrüster', Sponsor::where('name', 'Ausruester QQ')->value('gruppe'));
        $this->get(route('webseite.sponsoren').'?gestalten=1&panel=sponsoren')->assertSee('sponsor-gruppen', false)->assertSee('<option value="Co-Sponsoren">', false);

        $b = WebseiteBlock::where('seite', 'sponsoren')->where('typ', 'sponsoren')->first();
        $this->post(route('admin.webseite.block.speichern', $b), ['daten' => ['anzeige' => 'gruppen']])->assertSessionHasNoErrors();
        auth()->logout();
        $html = $this->get(route('webseite.sponsoren'))->assertSee('data-sponsorengruppen', false)->getContent();
        $pos = fn ($s) => strpos($html, $s);
        // Hauptsponsor zuerst, dann die Gruppen nach Reihenfolge, ohne Gruppe am Schluss
        $this->assertTrue($pos('Bank QQ') < $pos('Co QQ') && $pos('Co QQ') < $pos('Ausruester QQ') && $pos('Ausruester QQ') < $pos('Ohne QQ'));
        $this->assertStringContainsString('Weitere Sponsoren', $html);
        // Zeigt die Seite die Sponsoren schon, steht der Hauptsponsor nicht noch einmal ueber dem Fuss
        $this->assertStringNotContainsString('data-fuss-sponsor', $html);
        $this->get(route('webseite.infos'))->assertSee('data-fuss-sponsor', false);
        $this->assertSame('Nach Gruppen wie fcmuensterlingen.ch', Bausteine::zusammenfassung($b->fresh()));
    }

    public function test_styleguide_beschreibt_das_grundgeruest(): void
    {
        $this->actingAs($this->person('mitglied'))->get(route('styleguide'))->assertOk()
            ->assertSee('Grundgerüst wie fcmuensterlingen.ch')->assertSee('Kacheln (wie auf fcmuensterlingen.ch)')->assertSee('Nach Gruppen wie fcmuensterlingen.ch')->assertSee('Rot getönt');
    }

    public function test_viele_reiter_bleiben_einzeilig(): void
    {
        $this->get(route('webseite.start'))->assertSee('lg:block', false)->assertSee('flex-nowrap', false);
        foreach (range(1, 3) as $n) {
            \App\Models\WebseiteSeite::create(['titel' => 'Lange Seite '.$n, 'slug' => 'lange-seite-'.$n, 'sichtbar' => true, 'sortierung' => 90 + $n]);
        }
        // Mehr als fuenf Reiter: Leiste erst ab breiten Bildschirmen, sonst Menuesymbol
        $this->get(route('webseite.start'))->assertSee('xl:block', false)->assertSee('xl:hidden', false)->assertSee('Lange Seite 3');
    }
}
