<?php

namespace Tests\Feature;

class StyleguideTest extends OkTestCase
{
    public function test_styleguide_fuer_alle_und_in_dateien_verlinkt(): void
    {
        $m = $this->person('lesend');
        $this->actingAs($m)->get(route('styleguide'))->assertOk()->assertSee('#B8161C')->assertSee('Rubik')->assertSee('Barlow Condensed')->assertSee('#141617')->assertDontSee('Plus Jakarta Sans')->assertDontSee('Nachtblau')->assertDontSee('#F5D000')->assertSee('Bausteine im OK-Tool')->assertSee('Übernahme in die neue Saison')->assertDontSee('«Wie oft?»: immer')->assertSee('Als PDF herunterladen');
        $this->actingAs($m)->get(route('dateien.index'))->assertSee(route('styleguide'))->assertSee('FCM-Styleguide');
        auth()->logout();
        $this->get(route('styleguide'))->assertRedirect(route('anmelden'));
    }
}
