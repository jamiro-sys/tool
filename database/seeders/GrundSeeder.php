<?php

namespace Database\Seeders;

use App\Models\Halle;
use App\Models\Ressort;
use App\Models\Turnier;
use Illuminate\Database\Seeder;

/**
 * Startstruktur fuer Tests und lokale Entwicklung: Hallen, die zwei Turnierarten und Ressorts.
 * Alles ist danach im Tool frei anpassbar.
 */
class GrundSeeder extends Seeder
{
    public function run(): void
    {
        if (Ressort::exists()) {
            return;
        }

        $hA = Halle::create(['name' => 'Halle Dezember', 'ort' => '[Ort]', 'notizen' => 'Name, Adresse und Hallenwart unter Admin > Einstellungen erfassen.']);
        $hB = Halle::create(['name' => 'Halle Februar', 'ort' => '[Ort]', 'notizen' => 'Name, Adresse und Hallenwart unter Admin > Einstellungen erfassen.']);
        Turnier::create(['name' => 'Hallencup Dezember', 'kurz' => 'DEZ', 'halle_id' => $hA->id, 'beschreibung' => 'Erstes Turnierwochenende der Saison.']);
        Turnier::create(['name' => 'Hallencup Februar', 'kurz' => 'FEB', 'halle_id' => $hB->id, 'beschreibung' => 'Zweites Turnierwochenende der Saison.']);

        $ressorts = [
            ['Gesamtleitung', 'GL', 'Führt das OK, setzt Termine, hält die Fäden zusammen und vertritt das Turnier gegen aussen.'],
            ['Finanzen', 'FIN', 'Budget, Zahlungen, Kasse am Turnier und Schlussabrechnung.'],
            ['Sponsoring', 'SPO', 'Pflegt Hauptsponsor und Partner, verkauft Werbeflächen und bedankt sich nach dem Turnier.'],
            ['Spielbetrieb', 'SPB', 'Ausschreibung, Anmeldungen, Spielplan, Schiedsrichter, Reglement und Siegerehrung.'],
            ['Festwirtschaft', 'FW', 'Verpflegung von Teams, Gästen und Helfern. Einkauf, Preise, Kasse und Hygiene.'],
            ['Helfer', 'HLF', 'Bedarf planen, Helfer gewinnen, einteilen, betreuen und danken.'],
            ['Kommunikation', 'KOM', 'Plakat, Flyer, Social Media, Live-Resultate, Medien und Fotos im Styleguide.'],
            ['Infrastruktur', 'INF', 'Halle, Material, Aufbau, Abbau, Sanität und Sicherheit.'],
        ];
        foreach ($ressorts as $i => [$name, $kurz, $auftrag]) {
            Ressort::create(['name' => $name, 'kuerzel' => $kurz, 'auftrag' => $auftrag, 'sortierung' => $i]);
        }
    }
}
