<?php

namespace Tests\Feature;

use App\Models\Einstellung;
use App\Models\WebseiteBlock;
use App\Models\WebseiteSeite;
use App\Support\Bausteine;

/** Neuer Auftritt (abgestimmt auf fcmuensterlingen.ch): Rubik und Barlow Condensed, Anthrazit, Hellgrau, Rosé. */
class NeuerStyleguideTest extends OkTestCase
{
    public function test_gespeicherte_alte_farben_werden_umgestellt(): void
    {
        $b = WebseiteBlock::create(['seite' => 'start', 'typ' => 'text', 'daten' => ['titel' => 'A', 'text' => '<p><span style="color: #14213d">Blau</span> und <mark style="background-color: #F5D000">Gelb</mark></p>', 'stil' => ['hg_farbe' => '#F6F5F0', 'titelfarbe' => '#5B6472']], 'sortierung' => 1]);
        $s = WebseiteSeite::create(['titel' => 'Infos', 'slug' => 'infos-test', 'inhalt' => '<p style="color: #14213D">X</p>', 'sortierung' => 1]);
        Einstellung::setze('webseite.test', '<span style="color:#F5D000">Y</span>');

        $migration = require database_path('migrations/2026_12_08_000100_neue_styleguide_farben.php');
        $migration->up();

        $daten = $b->fresh()->daten;
        $this->assertStringContainsString('#141617', $daten['text']);
        $this->assertStringContainsString('#DAB5BB', $daten['text']);
        $this->assertSame(['hg_farbe' => '#F2F3F5', 'titelfarbe' => '#4A4E57'], $daten['stil']);
        $this->assertSame('<p style="color: #141617">X</p>', $s->fresh()->inhalt);
        $this->assertSame('<span style="color:#DAB5BB">Y</span>', Einstellung::wert('webseite.test'));
        $this->assertStringNotContainsStringIgnoringCase('#14213D', json_encode([$daten, $s->fresh()->inhalt]));
    }

    public function test_farbwahl_und_hintergruende_zeigen_neue_namen(): void
    {
        $this->assertSame(['#B8161C', '#141617', '#DAB5BB', '#4A4E57', '#F2F3F5', '#FFFFFF'], array_keys(Bausteine::FCM_FARBEN));
        $this->assertSame('Anthrazit', Bausteine::HINTERGRUENDE['nacht']);
        $this->assertSame('Hellgrau', Bausteine::HINTERGRUENDE['weiss']);
        $this->assertNotContains('Nachtblau', Bausteine::FCM_FARBEN);
    }

    public function test_webseite_hat_weissen_grund_und_keine_alten_farben(): void
    {
        $this->get('/')->assertOk()->assertSee('bg-white" data-webseite', false)->assertDontSee('#14213D')->assertDontSee('Plus Jakarta');
    }
}
