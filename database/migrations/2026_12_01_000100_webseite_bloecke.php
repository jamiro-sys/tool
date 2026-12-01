<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bausteine der Webseite: jede Seite besteht aus einer geordneten Liste von Bausteinen.
 * Die bisherigen Inhalte (Begruessung, Infos-Texte, Titelbild, eigene Seiten) werden in
 * gleichwertige Bausteine uebernommen, damit nichts verloren geht.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webseite_bloecke', function (Blueprint $t) {
            $t->id();
            // Feste Seite (start, spielplan, ...) oder eigene Seite als "seite-{id}"
            $t->string('seite', 40)->index();
            $t->string('typ', 30);
            $t->json('daten')->nullable();
            $t->string('hintergrund', 10)->default('kreide');
            $t->string('breite', 10)->default('voll');
            $t->boolean('sichtbar')->default(true);
            $t->unsignedInteger('sortierung')->default(0);
            $t->timestamps();
        });

        $this->uebernehmen();
    }

    public function down(): void
    {
        Schema::dropIfExists('webseite_bloecke');
    }

    protected function einstellung(string $schluessel): mixed
    {
        $wert = DB::table('einstellungen')->where('schluessel', $schluessel)->value('wert');

        return $wert === null ? null : json_decode($wert, true);
    }

    protected function text(string $schluessel): string
    {
        return trim((string) $this->einstellung('webseite.'.$schluessel));
    }

    protected function block(string $seite, array &$pos, string $typ, array $daten, array $extra = []): void
    {
        $pos[$seite] = ($pos[$seite] ?? 0) + 10;
        DB::table('webseite_bloecke')->insert($extra + [
            'seite' => $seite, 'typ' => $typ, 'daten' => json_encode($daten, JSON_UNESCAPED_UNICODE), 'hintergrund' => 'kreide', 'breite' => 'voll',
            'sichtbar' => true, 'sortierung' => $pos[$seite], 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Bisheriger Aufbau der Seiten als Bausteine, mit den gespeicherten Texten. */
    protected function uebernehmen(): void
    {
        $pos = [];
        $reiter = (array) ($this->einstellung('webseite.reiter') ?? []);
        $startName = trim((string) ($reiter['start']['name'] ?? '')) ?: 'Turniere';

        // Startseite: Titelbild, Titel mit Begruessung, naechstes Turnier und Turnierkarten
        if ($bild = $this->einstellung('webseite.titelbild')) {
            $this->block('start', $pos, 'bild', ['bild' => $bild, 'breite' => 'voll', 'text' => '', 'alt' => '']);
        }
        $this->block('start', $pos, 'titel', ['ueber' => 'FC Münsterlingen', 'titel' => "Raiffeisen-\nHallencup", 'text' => $this->text('begruessung'), 'gross' => true]);
        $this->block('start', $pos, 'turniere', ['titel' => $startName, 'anzeige' => 'kommende', 'band' => true]);

        // Spielplan
        $this->block('spielplan', $pos, 'titel', ['ueber' => 'Spielplan und Resultate', 'titel' => '', 'text' => 'Spielplan, Live-Resultate und Ranglisten findest du für jedes Turnier auf turnieragenda.ch.', 'gross' => false]);
        $this->block('spielplan', $pos, 'turniere', ['titel' => 'Kommende Turniere', 'anzeige' => 'beide', 'band' => false]);

        // Infos: Hallen, Texte, freigegebene Downloads
        $this->block('infos', $pos, 'titel', ['ueber' => 'Infos und Downloads', 'titel' => '', 'text' => '', 'gross' => false]);
        $this->block('infos', $pos, 'karte', ['titel' => '', 'quelle' => 'turniere', 'name' => '', 'adresse' => '', 'lat' => '', 'lon' => ''], ['breite' => 'halb']);
        foreach (['anfahrt' => 'Anfahrt und Parkieren', 'festwirtschaft' => 'Festwirtschaft', 'allgemein' => 'Gut zu wissen'] as $k => $titel) {
            if ($this->text($k) !== '') {
                $this->block('infos', $pos, 'text', ['titel' => $titel, 'text' => $this->text($k), 'akzent' => false], ['hintergrund' => 'weiss', 'breite' => 'halb']);
            }
        }
        $this->block('infos', $pos, 'downloads', ['titel' => 'Downloads', 'quelle' => 'freigegeben', 'dokumente' => []]);

        // Sponsoren
        $this->block('sponsoren', $pos, 'titel', ['ueber' => 'Danke für die Unterstützung', 'titel' => '', 'text' => '', 'gross' => false]);
        $this->block('sponsoren', $pos, 'sponsoren', ['titel' => '', 'anzeige' => 'gross']);

        // Kontakt
        $this->block('kontakt', $pos, 'titel', ['ueber' => 'OK Raiffeisen-Hallencup', 'titel' => '', 'text' => '', 'gross' => false]);
        $this->block('kontakt', $pos, 'kontakt', ['titel' => '', 'text' => $this->text('kontakt'), 'email' => $this->text('email'), 'telefon' => '']);

        // Eigene Seiten: Bild, Text, Downloads
        foreach (DB::table('webseite_seiten')->orderBy('id')->get() as $s) {
            $k = 'seite-'.$s->id;
            $this->block($k, $pos, 'titel', ['ueber' => 'FC Münsterlingen', 'titel' => '', 'text' => '', 'gross' => false]);
            if ($s->bild_pfad) {
                $this->block($k, $pos, 'bild', ['bild' => $s->bild_pfad, 'breite' => 'breit', 'text' => '', 'alt' => '']);
            }
            if (trim((string) $s->inhalt) !== '') {
                $this->block($k, $pos, 'text', ['titel' => '', 'text' => $s->inhalt, 'akzent' => true], ['hintergrund' => 'weiss']);
            }
            $ids = DB::table('webseite_seite_dokument')->where('seite_id', $s->id)->pluck('dokument_id')->map(fn ($i) => (int) $i)->all();
            if ($ids) {
                $this->block($k, $pos, 'downloads', ['titel' => 'Downloads', 'quelle' => 'auswahl', 'dokumente' => $ids]);
            }
        }
    }
};
