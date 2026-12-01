<?php

namespace Database\Seeders;

use App\Models\Ausgabe;
use App\Models\Aufgabe;
use App\Models\Erkenntnis;
use App\Models\Kontakt;
use App\Models\Ressort;
use App\Models\Turnier;
use App\Models\User;
use App\Models\Wissen;
use App\Support\Wann;
use Illuminate\Database\Seeder;

/** Demodaten zum Ausprobieren (nur lokal). Alle Personen haben das Passwort "passwort". */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $personen = [
            ['Lena Meier', 'admin', 'experte', 'GL', 'leitung'],
            ['Noah Keller', 'mitglied', 'experte', 'FIN', 'leitung'],
            ['Mia Brunner', 'mitglied', 'einfach', 'SPO', 'leitung'],
            ['Luca Frei', 'mitglied', 'experte', 'SPB', 'leitung'],
            ['Sara Huber', 'mitglied', 'einfach', 'FW', 'leitung'],
            ['Jonas Weber', 'mitglied', 'einfach', 'HLF', 'leitung'],
            ['Elena Graf', 'mitglied', 'einfach', 'KOM', 'leitung'],
            ['Tim Baumann', 'mitglied', 'einfach', 'INF', 'leitung'],
            ['Nina Schmid', 'mitglied', 'einfach', 'KOM', 'nachfolge'],
            ['Ben Roth', 'lesend', 'einfach', 'SPB', 'nachfolge'],
        ];
        $ressorts = Ressort::all()->keyBy('kuerzel');
        $u = [];
        foreach ($personen as [$name, $rolle, $ansicht, $res, $rr]) {
            $email = strtolower(str_replace(' ', '.', $name)).'@example.ch';
            $user = User::firstOrCreate(['email' => $email], [
                'name' => $name, 'password' => 'passwort', 'rolle' => $rolle, 'ansicht' => $ansicht,
                'telefon' => '079 000 00 '.str_pad((string) count($u), 2, '0', STR_PAD_LEFT), 'email_verified_at' => now(),
            ]);
            $user->ressorts()->syncWithoutDetaching([$ressorts[$res]->id => ['rolle' => $rr, 'seit' => now()->subYears(2)]]);
            $u[$res.$rr] = $user;
        }
        $u['SPBleitung']->ressorts()->syncWithoutDetaching([$ressorts['GL']->id => ['rolle' => 'mitglied']]);
        $u['GLleitung']->ressorts()->syncWithoutDetaching([$ressorts['SPO']->id => ['rolle' => 'mitglied']]);

        $dez = Turnier::where('kurz', 'DEZ')->first();
        $feb = Turnier::where('kurz', 'FEB')->first();

        auth()->login($u['GLleitung']);

        // [Ressort, Titel, Tage vorher, Aufwand, Turnier, Anleitung, Checkliste]
        $liste = [
            ['GL', 'Turnierdaten festlegen und Halle reservieren', 300, 2, null, "Termine mit dem Regionalverband abgleichen (keine Kollision mit anderen Hallenturnieren).\nReservation bei der Gemeinde schriftlich bestätigen lassen.", ['Termin mit Verband prüfen', 'Halle reservieren', 'Bestätigung ablegen']],
            ['GL', 'OK-Startsitzung durchführen', 120, 3, null, "Traktanden: Rückblick letztes Turnier, offene Erkenntnisse, Budget, Verantwortlichkeiten. Protokoll im Ressort Gesamtleitung ablegen.", null],
            ['GL', 'Bewilligungen bei der Gemeinde einholen', 60, 1.5, null, "Gesuch für Festwirtschaft und Lautsprecher. Frist der Gemeinde beachten.", null],
            ['GL', 'Schlusssitzung und Rückblick', -14, 2, null, "Rückblick im Tool gemeinsam durchgehen. Jedes Ressort bringt seine Erkenntnisse mit.", null],
            ['FIN', 'Budget erstellen', 120, 3, null, "Vorlage: Abrechnung des letzten Turniers. Preise Festwirtschaft und Startgeld prüfen.", null],
            ['FIN', 'Startgelder einfordern', 30, 1, null, "Rechnungen an alle angemeldeten Teams, Zahlungsfrist 14 Tage vor dem Turnier.", null],
            ['FIN', 'Kasse und Wechselgeld vorbereiten', 3, 1, null, "Wechselgeld bei der Bank bestellen. Kassenblätter ausdrucken.", ['Wechselgeld bestellen', 'Kassenblätter drucken', 'Kartenterminal laden']],
            ['FIN', 'Schlussabrechnung erstellen', -21, 3, null, "Alle Belege sammeln, Abrechnung an Gesamtleitung und Vereinskasse.", null],
            ['SPO', 'Sponsorenanfragen versenden', 150, 4, null, "Bestehende Partner zuerst persönlich anfragen. Vorlage Sponsorenanfrage im FCM-Styleguide verwenden.", null],
            ['SPO', 'Werbebanner in der Halle koordinieren', 21, 2, null, "Bannerliste mit Platzierung an Infrastruktur geben. Hauptsponsor immer an bester Stelle.", null],
            ['SPO', 'Dank an Sponsoren', -10, 2, null, "Kurzer Bericht mit Fotos und Resultaten. Persönlich unterschrieben.", null],
            ['SPB', 'Turnierreglement aktualisieren', 130, 2, null, "Änderungen des Verbandes einarbeiten. Rückmeldungen der Schiedsrichter berücksichtigen.", null],
            ['SPB', 'Ausschreibung an Teams versenden', 120, 2, null, "Ausschreibung an Vereine der Region. Anmeldeschluss klar angeben.", null],
            ['SPB', 'Anmeldungen sammeln und bestätigen', 45, 3, null, "Anmeldeliste nachführen, Bestätigung an jedes Team.", null],
            ['SPB', 'Schiedsrichter aufbieten', 30, 1.5, null, "Bei der Schiedsrichtervereinigung anfragen. Einsatzzeiten mitteilen.", null],
            ['SPB', 'Pokale und Medaillen bestellen', 35, 1, null, "Lieferzeit beachten (mind. 3 Wochen). Gravur prüfen.", null],
            ['SPB', 'Spielplan erstellen', 14, 4, null, "Gruppen auslosen, Spielplan im Styleguide als PDF.", null],
            ['SPB', 'Rundschreiben an Teams', 10, 1.5, null, "Spielplan, Anfahrt, Garderoben, Reglement, Kontakt am Turniertag.", null],
            ['FW', 'Hygienekonzept prüfen', 30, 1, null, null, null],
            ['FW', 'Getränke und Lebensmittel bestellen', 14, 2, null, "Mengen des letzten Turniers als Basis nehmen (siehe Erkenntnisse).", null],
            ['FW', 'Preisliste und Kassensystem', 7, 1, null, null, null],
            ['FW', 'Einkauf Frischwaren', 2, 3, null, null, null],
            ['HLF', 'Helferbedarf festlegen', 60, 1, null, "Schichten pro Ressort abfragen.", null],
            ['HLF', 'Helferaufruf an Teams und Eltern', 45, 1, null, null, null],
            ['HLF', 'Helfereinteilung versenden', 10, 3, null, "Einteilung im Styleguide, Treffpunkt und Kontakt angeben.", null],
            ['HLF', 'Helferessen organisieren', 14, 1, null, null, null],
            ['KOM', 'Plakat und Flyer erstellen', 60, 3, null, "Immer im Raiffeisen-Hallencup Styleguide. Formatcheck vor dem Druck.", null],
            ['KOM', 'Ankündigung auf Social Media', 30, 1, null, null, null],
            ['KOM', 'Live-Resultate vorbereiten', 3, 2, null, null, null],
            ['KOM', 'Medienmitteilung nach dem Turnier', -2, 1.5, null, null, null],
            ['KOM', 'Fotos sammeln und ablegen', -7, 1, null, "Ordner 04_Fotos_Videos, nach Saison sortiert.", null],
            ['INF', 'Material und Inventar prüfen', 30, 2, null, null, null],
            ['INF', 'Sanität aufbieten', 30, 0.5, null, null, null],
            ['INF', 'Schlüsselübergabe mit Hallenwart', 7, 0.5, null, null, null],
            ['INF', 'Aufbau Halle', 1, 6, null, null, ['Banden stellen', 'Tore prüfen', 'Festwirtschaft aufbauen', 'Lautsprecher testen']],
            ['INF', 'Abbau und Reinigung', 0, 5, null, null, null],
            ['HLF', 'Weihnachtsüberraschung für Juniorenteams', 21, 1, 'DEZ', null, null],
        ];

        $wichtig = ['Turnierdaten festlegen und Halle reservieren', 'Schiedsrichter aufbieten', 'Bewilligungen bei der Gemeinde einholen'];

        $ausgaben = [
            [$dez, '2025-12-06', '2025-12-07', '2025/26', 'abgeschlossen'],
            [$feb, '2026-02-14', '2026-02-15', '2025/26', 'abgeschlossen'],
            [$dez, '2026-12-05', '2026-12-06', '2026/27', 'planung'],
        ];
        foreach ($ausgaben as [$turnier, $von, $bis, $saison, $status]) {
            $a = Ausgabe::create(['turnier_id' => $turnier->id, 'halle_id' => $turnier->halle_id, 'saison' => $saison, 'titel' => $turnier->name.' '.$saison, 'datum_von' => $von, 'datum_bis' => $bis, 'status' => $status]);
            $vorher = $a->vorherige();
            foreach ($liste as [$res, $titel, $tage, $std, $nur, $anleitung, $punkte]) {
                if ($nur && $nur !== $turnier->kurz) {
                    continue;
                }
                $leitung = $ressorts[$res]->mitglieder()->wherePivot('rolle', 'leitung')->first();
                Aufgabe::create([
                    'ausgabe_id' => $a->id,
                    'herkunft_id' => $vorher ? Aufgabe::where('ausgabe_id', $vorher->id)->where('titel', $titel)->value('id') : null,
                    'ressort_id' => $ressorts[$res]->id,
                    'verantwortlich_id' => $leitung?->id,
                    'titel' => $titel,
                    'anleitung' => $anleitung,
                    'checkliste' => $punkte ? collect($punkte)->map(fn ($p) => ['text' => $p, 'erledigt' => false])->all() : null,
                    'tage_vorher' => $tage,
                    'bezug' => $tage < 0 ? 'ende' : 'beginn',
                    'faellig_am' => Wann::fuer($a, $tage, $tage < 0 ? 'ende' : 'beginn'),
                    'aufwand_geplant' => $std,
                    'prioritaet' => in_array($titel, $wichtig, true) ? 'hoch' : 'normal',
                    'status' => 'offen',
                ]);
            }

            foreach ($a->aufgaben()->get() as $i => $aufgabe) {
                $vergangen = $aufgabe->faellig_am->lt(today());
                if ($status === 'abgeschlossen' || ($vergangen && ($i % 5 !== 0 || $aufgabe->faellig_am->lt(today()->subDays(30))))) {
                    $verspaetung = $i % 4 === 0 ? 3 : -1;
                    $aufgabe->update([
                        'status' => 'erledigt',
                        'erledigt_am' => $aufgabe->faellig_am->copy()->addDays($verspaetung)->setTime(19, 30),
                        'erledigt_von' => $aufgabe->verantwortlich_id,
                        'aufwand_effektiv' => $aufgabe->aufwand_geplant ? round($aufgabe->aufwand_geplant * (0.7 + ($i % 6) / 10), 1) : null,
                    ]);
                } elseif ($vergangen) {
                    $aufgabe->update(['status' => 'in_arbeit']);
                }
            }
        }

        $aktuell = Ausgabe::where('status', 'planung')->first();
        $erste = Ausgabe::orderBy('datum_von')->first();

        // Eine Aufgabe ohne Zuteilung und eine mit Begleitung
        $aktuell->aufgaben()->where('titel', 'Live-Resultate vorbereiten')->update(['verantwortlich_id' => null]);
        $aktuell->aufgaben()->where('titel', 'Plakat und Flyer erstellen')->update(['begleitung_id' => $u['KOMnachfolge']->id]);
        Aufgabe::create(['ausgabe_id' => $aktuell->id, 'ressort_id' => $ressorts['KOM']->id, 'titel' => 'Programmheft mit Sponsorenseite', 'faellig_am' => '2026-11-28', 'verantwortlich_id' => $u['KOMleitung']->id, 'beschreibung' => 'Neu in dieser Ausgabe.']);

        // Erkenntnisse aus dem letzten Dezember (erscheinen bei der naechsten Uebernahme)
        $hinweis = fn (string $titel) => Aufgabe::where('ausgabe_id', $erste->id)->where('titel', $titel)->first();
        foreach ([
            ['FW', 'Getränke und Lebensmittel bestellen', 'Am Sonntag war das Mineralwasser um 14 Uhr aus. 20 % mehr bestellen.', 'anpassen'],
            ['SPB', 'Pokale und Medaillen bestellen', 'Lieferung kam erst zwei Tage vor dem Turnier. Eine Woche früher bestellen.', 'anpassen'],
            ['FW', 'Hygienekonzept prüfen', 'Die Gemeinde prüft das Konzept neu selbst, Aufgabe ist überflüssig.', 'streichen'],
        ] as [$res, $titel, $text, $vorschlag]) {
            $aufgabe = $hinweis($titel);
            Erkenntnis::create(['ressort_id' => $ressorts[$res]->id, 'ausgabe_id' => $erste->id, 'aufgabe_id' => $aufgabe?->id, 'user_id' => $u[$res.'leitung']->id, 'text' => $text, 'vorschlag' => $vorschlag]);
        }

        Kontakt::create(['ressort_id' => $ressorts['INF']->id, 'name' => '[Hallenwart]', 'funktion' => 'Hallenwart', 'telefon' => '[Telefon]', 'notizen' => 'Schlüssel jeweils am Freitag vor dem Turnier abholen.']);
        Kontakt::create(['ressort_id' => $ressorts['SPO']->id, 'name' => '[Ansprechperson Raiffeisenbank]', 'firma' => 'Raiffeisenbank Regio Altnau', 'funktion' => 'Hauptsponsor']);
        Wissen::create(['ressort_id' => $ressorts['FW']->id, 'user_id' => $u['FWleitung']->id, 'titel' => 'Ablauf am Turniertag', 'inhalt' => "07.00 Uhr Aufbau Theke\n08.30 Uhr Kaffee bereit\n12.00 Uhr Mittagsservice, 4 Personen an der Theke\n17.00 Uhr Kassensturz mit Finanzen"]);
        Wissen::create(['ressort_id' => $ressorts['SPB']->id, 'user_id' => $u['SPBleitung']->id, 'titel' => 'Spielplan: so geht die Auslosung', 'inhalt' => "Gruppen mit je 5 Teams. Gesetzte Teams: Vorjahressieger und Gastgeber.\nDie Vorlage liegt in den Dokumenten."]);

        auth()->logout();
    }
}
