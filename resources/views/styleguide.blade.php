@php
    $farben = [
        ['FCM-Rot', '#B8161C', '184 22 28', '0 95 90 20', 'Hauptfarbe: Flächen, Titel, Logo', 'bg-rot text-white', 45],
        ['Weiss', '#FFFFFF', '255 255 255', '0 0 0 0', 'Grundfarbe wie auf der Website', 'bg-white text-nacht border border-nacht/10', 30],
        ['Hellgrau', '#F2F3F5', '242 243 245', '2 1 0 4', 'Karten, Kästen, Flächen auf Weiss', 'bg-kreide text-nacht border border-nacht/10', 10],
        ['Anthrazit', '#141617', '20 22 23', '10 5 0 95', 'Zweitfarbe: Text, Balken, Tabellenköpfe', 'bg-nacht text-white', 8],
        ['Schiefergrau', '#4A4E57', '74 78 87', '15 10 0 66', 'Nebentext, Legenden', 'bg-beton text-white', 2],
        ['Rosé', '#DAB5BB', '218 181 187', '0 20 10 12', 'Akzent: Zwischentitel, Bänder, sparsam', 'bg-gelb text-nacht', 5],
    ];
    $stand = config('app.version').' | '.now()->format('d.m.Y');
@endphp
<!DOCTYPE html>
<html lang="de-CH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FCM-Styleguide Raiffeisen-Hallencup</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 14mm; }
        @media print { .abschnitt { break-inside: avoid-page; } a { color: inherit; text-decoration: none; } .seite-umbruch { break-before: page; } }
    </style>
</head>
<body class="bg-white text-nacht">
    <div class="kein-druck sticky top-0 z-10 flex flex-wrap items-center justify-between gap-3 bg-nacht px-4 py-3 text-white">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('dateien.index') }}" class="label text-white">Zurück</a>
        <div class="flex flex-wrap gap-2">
            <a href="{{ asset('img/fcm-logo-negativ.svg') }}" download="fcm-logo-negativ.svg" class="knopf border border-white/30 text-white hover:bg-white/10"><x-icon name="download" class="h-4 w-4" /> Logo negativ (SVG)</a>
            <button onclick="window.print()" class="knopf bg-white text-nacht"><x-icon name="drucker" class="h-4 w-4" /> Als PDF herunterladen</button>
        </div>
    </div>

    <x-anstoss />

    <main class="mx-auto max-w-[182mm] px-4 py-8 sm:px-0">
        <p class="label text-rot">Styleguide | abgestimmt auf fcmuensterlingen.ch</p>
        <h1 class="titel mt-1 text-5xl">Ein Turnier. Ein Auftritt.</h1>
        <p class="mt-3 max-w-prose text-sm text-beton">Plakat, Social Media, Rundschreiben, Website, Helfer-Shirts und dieses Tool sehen gleich aus: gleiche Farben, gleiche Logos, gleicher Aufbau. Farben, Schrift und Ton kommen von der Vereinswebseite fcmuensterlingen.ch, damit Hallencup und FCM gleich auftreten. Massgebend ist der Styleguide-Canvas des OK; diese Seite ist die Referenz für alle im OK und alle, die etwas für den Raiffeisen-Hallencup gestalten.</p>
        <p class="mt-2 text-xs text-beton">Stand {{ $stand }}</p>

        <section class="abschnitt mt-10">
            <h2 class="titel border-b-2 border-rot pb-1 text-xl">01 Logos</h2>
            <p class="mt-3 text-sm">Das Kreislogo des FC Münsterlingen ist das Hauptlogo. Dazu zwei Schriftlogos in Weiss für dunkle Flächen. Immer aus der Originaldatei, nie nachbauen, verzerren, drehen oder umfärben.</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="border border-nacht/10 p-4"><p class="label">Hauptlogo, Kreis rot</p><p class="mt-1 text-sm">Standard auf Weiss und Hellgrau. Auch auf Anthrazit erlaubt.</p><p class="mt-2 text-xs text-beton">Originaldatei: 00_Brand_und_Vorlagen/Logos im Hallencup-Ordner.</p></div>
                <div class="bg-rot p-4 text-white"><img src="{{ asset('img/fcm-logo-negativ.svg') }}" alt="FCM Logo negativ" class="h-14"><p class="label mt-2 text-white/80">Schriftlogo stehend, negativ</p><p class="mt-1 text-sm">Nur auf FCM-Rot oder Anthrazit.</p></div>
                <div class="bg-nacht p-4 text-white"><p class="label text-white/70">Schriftlogo liegend, negativ</p><p class="mt-1 text-sm">FCM1947 und FCMünsterlingen. Für schmale Flächen: Kopfzeile, Banner, Shirt-Rücken.</p></div>
            </div>
            <ul class="mt-4 space-y-1.5 text-sm">
                <li><span class="font-bold">Schutzzone:</span> rundherum mindestens ein Drittel des Kreisdurchmessers frei, keine Texte oder Bilder darin.</li>
                <li><span class="font-bold">Mindestgrösse:</span> Kreis 15 mm (Druck) bzw. 48 px (digital), Schriftlogo 30 mm bzw. 140 px, an der Breite gemessen.</li>
                <li><span class="font-bold">Turniertitel:</span> Kreis plus «RAIFFEISEN» (klein, gesperrt) über «HALLENCUP» in der Titelschrift. Der Name ist Schrift, kein eigenes Logo.</li>
                <li><span class="font-bold">Hauptsponsor:</span> Raiffeisenbank Regio Altnau. Logo immer auf Weiss, in Originalfarben, nie umgefärbt oder beschnitten. Das Raiffeisen-Rot ist ihre Farbe, nicht unsere.</li>
            </ul>
        </section>

        <section class="abschnitt mt-10">
            <h2 class="titel border-b-2 border-rot pb-1 text-xl">02 Farben</h2>
            <p class="mt-3 text-sm">Fünf Farben wie auf fcmuensterlingen.ch, dazu Weiss als Grundfarbe, keine weiteren. FCM-Rot aus dem Vereinslogo ist die absolute Hauptfarbe. Weiss und Hellgrau tragen, Anthrazit steht für Text und dunkle Balken, Rosé setzt leise Akzente. Kein Gelb mehr.</p>
            <div class="mt-4 grid gap-2 sm:grid-cols-6">
                @foreach ($farben as [$name, $hex, $rgb, $cmyk, $wofuer, $klasse, $anteil])
                    <div class="flex flex-col">
                        <div class="{{ $klasse }} flex h-20 items-end p-2"><span class="titel text-sm {{ str_contains($klasse, 'text-white') ? 'text-white' : '' }}">{{ $anteil }} %</span></div>
                        <p class="mt-2 text-sm font-bold">{{ $name }}</p>
                        <p class="text-xs text-beton">{{ $wofuer }}</p>
                        <p class="mt-1 font-mono text-[11px]">HEX {{ $hex }}<br>RGB {{ $rgb }}<br>CMYK {{ $cmyk }}</p>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 flex h-3 w-full">@foreach ($farben as [$n, $h, $r, $c, $w, $k, $a])<span class="{{ $k }} border-0" style="flex: {{ $a }}"></span>@endforeach</div>
            <p class="mt-1 text-xs text-beton">Mengenverhältnis. CMYK sind Richtwerte: vor dem ersten grossen Druckauftrag einen Farb-Proof verlangen. Die Website des Vereins setzt bei Buttons ein fast gleiches Rot (#B80609); in allen Medien gilt das Logo-Rot #B8161C.</p>
            <div class="mt-4 grid grid-cols-2 gap-2 text-xs sm:grid-cols-3">
                @foreach ([['Weiss auf Rot', 'bg-rot text-white', '6,8 : 1', true], ['Weiss auf Anthrazit', 'bg-nacht text-white', '18 : 1', true], ['Rot auf Weiss', 'bg-white text-rot border border-nacht/10', '6,8 : 1', true], ['Anthrazit auf Rosé', 'bg-gelb text-nacht', '9,7 : 1', true], ['Rot auf Anthrazit', 'bg-nacht text-rot', '2,7 : 1', false], ['Rosé auf Weiss', 'bg-white text-gelb border border-nacht/10', '1,9 : 1, nur ab 40 px', false]] as [$t, $k, $kontrast, $ok])
                    <div><div class="{{ $k }} px-3 py-2.5 text-sm font-bold">{{ $t }}</div><p class="mt-1 text-[11px] {{ $ok ? 'text-beton' : 'font-bold text-rot' }}">{{ $ok ? 'Erlaubt' : 'Nicht verwenden' }}, Kontrast {{ $kontrast }}</p></div>
                @endforeach
            </div>
        </section>

        <section class="abschnitt mt-10">
            <h2 class="titel border-b-2 border-rot pb-1 text-xl">03 Schrift</h2>
            <p class="mt-3 text-sm">Zwei Schriften wie auf fcmuensterlingen.ch, beide gratis bei Google Fonts (im Tool eingebettet): Rubik Bold in Versalien für Titel, Übertitel und Labels, Barlow Condensed Regular für allen Fliesstext. Fett nur bei Titeln und Übertiteln, keine kursiven Texte. Ersatz, wenn sie fehlen: Arial.</p>
            <div class="mt-4 space-y-3 border-l-4 border-rot pl-4">
                <div><p class="label">Rubik Bold, Versalien: Titel, Zahlen, Resultate</p><p class="titel text-3xl">Raiffeisen-Hallencup</p></div>
                <div><p class="label">Rubik Bold, Versalien, leicht gesperrt: Zwischentitel, Labels</p><p class="text-sm font-bold uppercase tracking-label">Spielplan Samstag | Gruppe A</p></div>
                <div><p class="label">Barlow Condensed Regular: Fliesstext, nie fett, nie kursiv</p><p class="text-base">Die Teams melden sich spätestens 30 Minuten vor dem ersten Spiel beim Turnierbüro.</p></div>
                <div><p class="label">Barlow Condensed SemiBold: Knöpfe und Aufrufe</p><p class="text-base font-semibold">Jetzt anmelden</p></div>
            </div>
            <table class="mt-4 w-full text-sm"><thead><tr class="border-b border-nacht/20 text-left"><th class="label py-1.5">Rolle</th><th class="label py-1.5">Druck A4</th><th class="label py-1.5">Digital</th></tr></thead>
                <tbody>@foreach ([['Titel', '48 bis 72 pt', '56 bis 96 px'], ['Zwischentitel', '16 bis 22 pt', '24 bis 32 px'], ['Fliesstext', '12 bis 13 pt', '18 bis 20 px'], ['Kleintext', '8 bis 9 pt', '13 bis 14 px']] as [$r, $d, $g])<tr class="border-b border-nacht/10"><td class="py-1.5 font-bold">{{ $r }}</td><td class="py-1.5">{{ $d }}</td><td class="py-1.5">{{ $g }}</td></tr>@endforeach</tbody></table>
            <p class="mt-2 text-xs text-beton">Barlow Condensed ist schmal: im Fliesstext eine Stufe grösser setzen als gewohnt. Im Tool sind die Textgrössen dafür etwas grösser eingestellt.</p>
        </section>

        <section class="abschnitt mt-10">
            <h2 class="titel border-b-2 border-rot pb-1 text-xl">04 Elemente</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li><span class="font-bold">Kopfzeile «Anstoss»:</span> FCM-Rot, randabfallend. Links der Turniertitel; im OK-Tool steht als dritte Zeile «OK-TOOL», auf Drucklisten eines Turniers dessen Datum. Hallenlinien weiss, 35 % Deckkraft, 2 px: Mittellinie durchgezogen über die ganze Höhe, Mittelkreis mit Anstosspunkt auf halber Höhe, mittig in der freien Fläche rechts, mindestens 16 px Abstand zu Titel und Text. Keine 16er-Bögen. Alle Hallenlinien sind weiss.</li>
                <li><span class="font-bold">Tempo-Band:</span> Fläche um 12 Grad geneigt, Text gerade. Für Datum, Aufruf, Live-Resultat. Höchstens zwei pro Medium. <span class="tempo ml-1 text-xs font-bold uppercase tracking-label text-white"><span>Jetzt anmelden</span></span></li>
                <li><span class="font-bold">Kategorien:</span> eckige Labels in Versalien <span class="marke-rahmen">Junioren E</span> <span class="marke-erledigt">Final</span>. Resultate immer in der Titelschrift.</li>
                <li><span class="font-bold">Icons:</span> Linien-Icons in FCM-Rot, gern auf hellgrauer Karte wie auf der Website. 2 px Strich, runde Enden, eine Farbe. Keine Emojis in offiziellen Medien.</li>
                <li><span class="font-bold">Fotos:</span> echte Bilder vom eigenen Turnier, keine Stockfotos. Grosse Titelbilder rot eingefärbt (Duoton FCM-Rot und Weiss), Fotos in Beiträgen und Galerien in Originalfarbe. Bei Kindern die Einwilligung der Eltern beachten. Text über Fotos nur in Weiss, mit roter oder anthrazitfarbener Fläche dahinter.</li>
                <li><span class="font-bold">Ohne Datum:</span> Dokumente und Vorlagen (z. B. TWINT-Aushang, Wegweiser, Preisliste) tragen kein Datum und keine Ausgabe, damit sie jedes Jahr wieder gelten. Was nur für ein Turnier gilt, steht als Feld zum Ausfüllen da.</li>
            </ul>
        </section>

        <section class="abschnitt mt-10">
            <h2 class="titel border-b-2 border-rot pb-1 text-xl">05 Aufbau</h2>
            <ol class="mt-3 grid gap-2 text-sm sm:grid-cols-4">
                @foreach ([['Kopf', 'Turniertitel oben links; Mittellinie und Mittelkreis rechts. Datum nur bei Medien für ein bestimmtes Turnier.'], ['Titel', 'Gross, Rubik Bold, Versalien, linksbündig.'], ['Inhalt', 'Tempo-Band, dann Fakten mit Icons oder Text.'], ['Fuss', 'Sponsorenzeile: roter Akzent, feine Linie, Raiffeisen-Logo rechts.']] as $i => [$t, $b])
                    <li class="border border-nacht/10 p-3"><span class="zahl text-2xl text-rot">{{ $i + 1 }}</span><p class="mt-1 font-bold">{{ $t }}</p><p class="text-xs text-beton">{{ $b }}</p></li>
                @endforeach
            </ol>
            <p class="mt-3 text-xs text-beton">Ränder im Druck mindestens 15 mm, digital mindestens 6 % der Breite. Titel und Logo stehen an der gleichen linken Kante.</p>
        </section>

        <section class="abschnitt mt-10">
            <h2 class="titel border-b-2 border-rot pb-1 text-xl">06 Schreibweise</h2>
            <table class="mt-3 w-full text-sm"><tbody>
                @foreach ([['Name', 'Raiffeisen-Hallencup mit Bindestrich, kurz Hallencup. Nicht: Raiffeisen Hallen Cup, Hallen-Cup.'], ['Ausgabe', '2026/27'], ['Datum und Zeit', 'Sa/So, 5./6. Dezember 2026 | 09.00 Uhr'], ['Verein', 'FC Münsterlingen beim ersten Erwähnen ausgeschrieben, danach FCM.'], ['Hauptsponsor', 'Raiffeisenbank Regio Altnau'], ['Rechtschreibung', 'Schweizer Schreibweise: ss statt scharfes s. Keine Gedankenstriche, Anführungszeichen «so».'], ['Anrede und Ton', 'Du und ihr gegenüber Teams, Eltern, Gästen und Helfern, Sie gegenüber Sponsoren und Behörden. Kurze Sätze, aktiv, mit Vorfreude, wir sprechen als Verein. Claim «Gemeinsam mehr Fussball».'], ['Im Tool', 'Ein Turnier ist eine Durchführung (z. B. Hallencup Dezember 2026/27), die Turnierart die Reihe (z. B. Hallencup Dezember).']] as [$k, $v])
                    <tr class="border-b border-nacht/10 align-top"><td class="w-40 py-2 pr-3 font-bold">{{ $k }}</td><td class="py-2">{{ $v }}</td></tr>
                @endforeach
            </tbody></table>
        </section>

        <section class="abschnitt mt-10">
            <h2 class="titel border-b-2 border-rot pb-1 text-xl">07 Nicht so</h2>
            <ul class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                @foreach (['Logos nicht verzerren, drehen oder umfärben', 'Logos nie nachbauen', 'Weisse Logos nicht auf Rosé, Weiss oder Fotos', 'Sponsorlogo nie auf Farbe', 'Kein fetter oder kursiver Fliesstext', 'Keine Verläufe, keine Schatten', 'Keine Zusatzfarben, auch kein Gelb', 'Kein Raiffeisen-Rot als Vereinsfarbe', 'Kein roter Text auf Anthrazit'] as $regel)
                    <li class="flex items-center gap-2 border border-nacht/10 px-3 py-2"><x-icon name="x" class="h-4 w-4 shrink-0 text-rot" /> {{ $regel }}</li>
                @endforeach
            </ul>
        </section>

        <section class="abschnitt mt-10">
            <h2 class="titel border-b-2 border-rot pb-1 text-xl">08 Bausteine im OK-Tool</h2>
            <p class="mt-3 text-sm">So setzt das Tool den Styleguide um. Neue Seiten verwenden nur diese Bausteine.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="space-y-2"><p class="label">Knöpfe</p><div class="flex flex-wrap gap-2"><span class="knopf-rot">Hauptaktion</span><span class="knopf-nacht">Zweitaktion</span><span class="knopf-rahmen">Neutral</span></div></div>
                <div class="space-y-2"><p class="label">Status-Labels</p><div class="flex flex-wrap gap-1.5"><span class="marke-offen">Offen</span><span class="marke-in_arbeit">In Arbeit</span><span class="marke-erledigt">Erledigt</span><span class="marke-entfaellt">Entfällt</span><span class="marke-gelb">Überfällig</span><span class="marke bg-rot text-white">Heute</span><span class="marke-rahmen border-rot text-rot">Wichtig</span><span class="marke-rahmen">Kürzel</span></div></div>
                <div class="space-y-2"><p class="label">Felder</p><input class="feld" placeholder="Eingabefeld" readonly><select class="feld" disabled><option>Auswahl mit eigenem Pfeil</option></select></div>
                <div class="space-y-2"><p class="label">Zeitaufwand</p><x-aufwand name="muster_aufwand" :wert="1.5" /><p class="text-xs text-beton">Stunden und Minuten (5er Schritte), Anzeige z. B. «1 Std. 30 Min.»</p></div>
                <div class="space-y-2"><p class="label">Ja/Nein-Schalter</p><div class="inline-grid grid-cols-2 border border-nacht/20 text-[11px] font-bold uppercase tracking-label"><span class="bg-rot px-4 py-2 text-white">Ja</span><span class="px-4 py-2 text-beton">Nein</span></div><p class="text-xs text-beton">Ja Rot, Nein Anthrazit, inaktive Wahl Grau</p></div>
                <div class="space-y-2"><p class="label">Wann (Abstand zum Turnier)</p><x-wann :tage="14" von="2026-12-05" bis="2026-12-06" /><p class="text-xs text-beton">Vor Turnierbeginn, am ersten oder letzten Turniertag, nach Turnierende; bei Aufgaben auch fixes Datum oder ohne Termin. Darunter das berechnete Datum.</p></div>
                <div class="space-y-2"><p class="label">Auswahlkacheln</p><label class="flex items-start gap-3 border border-rot bg-rot/5 px-3 py-2.5"><input type="radio" checked disabled class="mt-1"><span><span class="block text-sm font-bold">Für die ganze Saison</span><span class="block text-xs text-beton">Gewählte Kachel mit rotem Rahmen</span></span></label></div>
                <div class="space-y-2"><p class="label">Karte und Fortschritt</p><div class="karte p-3"><p class="text-sm font-bold">Karte mit feiner Linie, ohne Schatten</p><x-fortschritt :prozent="60" class="mt-2" /></div></div>
            </div>
            <ul class="mt-4 space-y-1 text-xs text-beton">
                <li>Kalender: Kopf Anthrazit, gewählter Tag Rot, heute Rahmen in Rosé, eckig.</li>
                <li>Seitenleiste Anthrazit, aktiver Punkt mit rotem Rand links. Für alle: Start, Aufgaben, Neue Saison, Turniere, Ressorts, Material, Dateien. Fokus von Feldern: rote Linie unten.</li>
                <li>Reiter (z. B. im Ressort-Steckbrief): Übersicht zuerst, aktiver Reiter mit roter Linie unten und roter Zahl, auf dem Handy seitlich wischbar.</li>
                <li>Übernahme in die neue Saison (Menü «Neue Saison»): Übersicht mit allen Ressorts als Liste mit Fortschrittsbalken oben. Pro Ressort Leitung und Anzahl Aufgaben der letzten Saison, rechts die Zahl «übernommen» in der Zahlschrift und eine Marke: rosé «Noch offen», rot «Abgeschlossen» mit Datum und Person darunter, umrandet «Nichts zu übernehmen». Knopf «Aufgaben wählen» rot, nach dem Abschluss «Ergänzen» umrandet; nur für Ressortleitung und Admin.</li>
                <li>Auswahl eines Ressorts: je Turnier der letzten Saison eine Karte (Kopf mit Turnierart und «kommt ins Turnier …»), zuletzt «Für die ganze Saison». Jede Aufgabe mit Häkchen (vorgewählt, ausser sie entfiel oder ein Hinweis sagt «Braucht es nicht mehr»), Titel, Wann mit neuem Datum, wer es letztes Mal machte, Status-Marke und rechts «Wer macht es?». Hinweise «Fürs nächste Mal» darunter als hellgrauer Block mit rotem Rand links (rosé bei «Braucht es nicht mehr»). Schon übernommene Aufgaben mit rotem Haken und roter Marke «übernommen», ohne Häkchen. Fehlt das Turnier in der neuen Saison, ein hellgrauer Balken mit Erklärung. Unten klebt der rote Knopf «x Aufgaben übernehmen».</li>
                <li>Vorschau: PDF und Bilder öffnen im Tool in einem Vollbildfenster (Kopf Anthrazit, Schliessen Rot), nicht in einem neuen Fenster.</li>
                <li>Dateiablage: je Ressort ein aufklappbarer Ordner mit Ordner-Symbol in Rot, Unterordner in Anthrazit.</li>
                <li>Claude-Assistent: Knopf «Mit Claude erfassen» mit Funken-Symbol (Anthrazit oder Rahmen), Vorschläge als Karten mit Häkchen, Hinweise von Claude links rosé markiert, offene Punkte rot «bitte prüfen».</li>
                <li>Aufgabe ansehen: oben ein Steckbrief (Fällig, Wer, Aufwand, Gilt für mit «übernommen aus …», Marke «Wichtig»), darunter ein Hauptknopf «Als erledigt markieren» in Rot, solange die Aufgabe offen ist; «Ich bin dran», «Entfällt» und «Wieder öffnen» nur als kleine Textknöpfe. Ändern nur über «Bearbeiten».</li>
                <li>Saison: Die Turniere-Seite gruppiert nach Saison (z. B. 2027/28 = Dezember 2027 und Februar 2028). Kopf mit «Saison» als Label, Saison in der Titelschrift, anthrazitfarbene Linie darunter, Gesamtfortschritt rechts. «Neue Saison planen» ist die rote Hauptaktion; sie legt die Turniere sofort an und führt zur Übernahme. Im Saisonkopf ein leiser Link «Übernahme».</li>
                <li>«Für die ganze Saison»: Häkchen-Kachel unter «Weitere Angaben». Marke «Ganze Saison» rot umrandet; im anderen Turnier der Saison ein Block «Für die ganze Saison» mit rotem Rand links.</li>
                <li>Begriffe: Aufklapper «So hängt alles zusammen» (Turnier, Saison, Für die ganze Saison, die drei Schritte der Übernahme als hellgraue Blöcke mit rotem Rand links, Entfällt, Löschen, Nicht übernehmen) auf der Turniere-Seite.</li>
                <li>Rückblick: drei Schritte (Aufwand erfassen, Erkenntnisse festhalten, Nächste Saison übernehmen). Erkenntnisse mit Glühbirne, Wahl «So beibehalten», «Nächstes Mal anders» oder «Braucht es nicht mehr»; sie erscheinen bei der Übernahme neben der Aufgabe.</li>
                <li>Löschen: leiser Knopf «Löschen» mit Papierkorb neben «Bearbeiten», für Ressortleitung, Admin und die verantwortliche Person (eigene Aufgaben). Bestätigung immer im Fenster mit Erklärung, was bleibt und was weg ist, roter Knopf «Endgültig löschen».</li>
                <li>Turnierwahl in der Kopfzeile: rechts ein umrandeter Knopf (Label «Turnier», darunter z. B. «DEZ 2027», Pfeil). Die Liste ist nach Saison gruppiert, das gewählte Turnier mit rotem Rand links und Haken. Ein Wechsel zeigt sofort dieselbe Ansicht für das gewählte Turnier.</li>
                <li>Leere Bereiche: Symbol, kurzer Titel und ein Satz, was als Nächstes zu tun ist (z. B. «Noch keine Aufgaben»). Bei aktiven Filtern stattdessen «Keine … gefunden».</li>
                <li>Löschen, Entfernen, Verwerfen und Rollenwechsel fragen immer nach. Meldungen nennen dasselbe Wort wie der Knopf (Löschen ergibt «gelöscht»).</li>
                <li>Fuss mit Sponsor (Anmeldung, Dossier): roter Akzent, «Hauptsponsor», rechts das Raiffeisen-Logo in Originalfarben auf Weiss.</li>
                <li>Aufgabe erfassen: sichtbar nur Was, Ressort, Wer und Wann; alles Weitere unter dem Aufklapper «Weitere Angaben». «Wichtig» und «Für die ganze Saison» als Häkchen. Keine Frage «Wie oft?» mehr: jede Aufgabe gehört zu einem Turnier.</li>
                <li>Fälligkeit in Listen einheitlich: überfällig rosé «seit 3 Tagen», heute rot «Heute», bis 14 Tage «in 4 Tagen», sonst «Sa, 8. Feb». Erledigte stehen zugeklappt am Ende der Gruppe.</li>
                <li>Dateien ablegen: Titel und Ressort werden aus dem Dateinamen vorgeschlagen und lassen sich ändern.</li>
                <li>Animationen dezent und abschaltbar (reduzierte Bewegung wird respektiert).</li>
            </ul>
        </section>

        <section class="abschnitt mt-10">
            <h2 class="titel border-b-2 border-rot pb-1 text-xl">09 Turnierwebseite</h2>
            <ul class="mt-4 list-disc space-y-1.5 pl-5 text-sm">
                <li>Adressen: Die öffentliche Turnierwebseite steht unter der Hauptadresse, das OK-Tool unter <span class="font-bold">/admin</span>. Alte Links ohne /admin leiten automatisch weiter.</li>
                <li>Grundgerüst wie fcmuensterlingen.ch (Wunsch OK, 8.12.2026): Kopf, Banner, Kacheln, Sponsoren nach Gruppen und Fuss sind gleich aufgebaut wie die Vereinsseite, alles bleibt über Bausteine anpassbar.</li>
                <li>Kopf (Standard «Wie fcmuensterlingen.ch»): oben ein schmales rotes Band, darunter eine weisse Leiste mit feiner Linie unten. Links das Vereinslogo in Rot (Kreis) mit «RAIFFEISEN» (klein, gesperrt, Anthrazit) über «HALLENCUP» (Rubik Bold, Rot), rechts die Reiter in Rubik Bold Versalien Anthrazit (aktiv Rot mit roter Linie unten) und «Login» mit Schloss in einem feinen Rahmen. Am Handy ein Menüsymbol rechts, das Menü klappt weiss unter dem Kopf auf. Das Menü bleibt immer einzeilig: Bei mehr als fünf Reitern (oder sehr langen Namen) wird die Schrift etwas kleiner und die Leiste erscheint erst ab breiten Bildschirmen, darunter das Menüsymbol. Wahlweise im Gestalter unter «Webseite» > «Kopf und Fuss» die Kopfzeile «Anstoss» (rot, Hallenlinien, darunter eine anthrazitfarbene Reiterleiste); nur dort erscheint die dritte Zeile («FC MÜNSTERLINGEN»).</li>
                <li>Bausteine: Jede Seite (auch Startseite, Spielplan, Infos, Sponsoren, Kontakt, Impressum, Datenschutz und eigene Seiten) besteht aus Bausteinen in fester Reihenfolge. Es gibt Seitentitel, Text, Bild, Bildergalerie, Video, Knöpfe, Downloads, Tabelle, Karte, Turnierliste, Countdown, Sponsoren, Kontaktbox, Zwei Spalten, Banner, Team, Fragen und Antworten sowie Abstand oder Linie. Kein Baustein erlaubt eigenes HTML. Seitenhintergrund Weiss wie auf fcmuensterlingen.ch.</li>
                <li>Freie Gestaltung (Entscheid OK, 1.12.2026): Auf der Webseite darf das OK frei gestalten. Überall stehen die FCM-Farben zuerst (Rot, Anthrazit, Rosé, Schiefergrau, Hellgrau, Weiss), dazu «Andere» mit Farbwähler für jede Farbe. Die Schriften bleiben Rubik und Barlow Condensed. Für Drucksachen und Medien gilt weiterhin nur der FCM-Styleguide.</li>
                <li>Texteditor wie in Word: Text markieren, dann in der Leiste Absatzart (Text, Titel gross, mittel, klein), Schriftgrösse 12 bis 64 px, fett, kursiv, unterstrichen, durchgestrichen, Schriftfarbe, Markierung, Ausrichtung (links, zentriert, rechts, Blocksatz), Zeilenabstand, Aufzählung, nummerierte Liste, hervorgehobener Abschnitt (roter Strich links, fett), Trennlinie, Link, Knopf (Rot, Anthrazit oder Weiss mit Rahmen), Formatierung entfernen, Rückgängig. Leiste in Hellgrau, aktive Knöpfe anthrazit. Gilt für Text, Einleitung, Zwei Spalten, Kontaktbox, Antworten und den Text je Turnier. Gespeichert wird nur erlaubtes HTML (keine Skripte, keine fremden Einbettungen).</li>
                <li>Bearbeiten ohne Datenverlust: Schliessen, Seitenwechsel oder Verlassen mit ungespeicherten Änderungen fragt «Deine Änderungen sind noch nicht gespeichert. Verwerfen?». Fotos werden vor dem Hochladen im Browser auf höchstens 2000 px verkleinert. Links dürfen wie getippt eingegeben werden: «www.verein.ch» wird https://www.verein.ch, eine E-Mail-Adresse wird mailto:. Text aus Word behält Grösse, Farbe, Markierung, Aufzählungen und Tabellen; Tabellen mit anthrazitfarbener Kopfzeile. Die Karte sucht den Ort selbst über die Adresse. Im Bearbeitungsfeld erscheinen nur Felder, die bei der gewählten Einstellung wirken.</li>
                <li>Farben, Grössen und Abstände je Baustein (Aufklapper im Bearbeitungsfeld): Text- und Titelfarbe, Titelgrösse und Textgrösse (klein, gross, sehr gross), Ausrichtung, Abstand oben und unten (kein, mehr, viel), Innenabstand der Farbfläche. Leer = Standard.</li>
                <li>Team: Personen mit Foto (Hochformat als Standard, quadratisch oder rund), Funktion als rotes Label, Name in Rubik Bold Versalien, kurzer Text, E-Mail und Telefon. 2 bis 8 pro Zeile am PC (je mehr, desto kleiner), am Tablet höchstens 4, am Handy 1 bis 3. Ohne Foto erscheinen die Initialen auf hellgrauer Fläche. Sortierbar. Je Person ein Bereich (z. B. Festwirtschaft): Standard «alle zusammen» mit Bereich bei der Person, auf Wunsch «nach Bereich gegliedert» mit Zwischentitel (Versalien, roter Strich darunter). «Aus dem OK-Tool übernehmen» holt jede aktive Person einmal mit Ressort und Funktion («Leitung Finanzen»), ohne Kontaktdaten.</li>
                <li>Hintergrund eines Bausteins: Weiss (ohne Fläche), Hellgrau, Anthrazit, FCM-Rot oder eine eigene Farbe. Auf dunklen Flächen (auch eigenen) wird die Schrift automatisch weiss. Auf Anthrazit und Rot wird die Schrift weiss, Labels weiss 75 %, Links weiss unterstrichen. Nie rote Schrift auf Anthrazit. Auf Rot wird der rote Knopf weiss mit anthrazitfarbener Schrift. Weisse Karten in einer Farbfläche behalten ihre Farben. Rosé nur als Akzent (Ankündigung, Linie links bei leeren Hinweisen), nie als Fläche eines Bausteins.</li>
                <li>Breite: «Ganze Zeile» oder «Halbe Zeile»; zwei halbe Bausteine stehen am PC nebeneinander, am Handy untereinander. Banner und Bild «ganze Bildschirmbreite» gehen über die ganze Breite.</li>
                <li>Seitentitel: Überzeile in Rot (Label), darunter der Titel in Rubik Bold Versalien, gross; leer = Name der Seite. Auf der Startseite besonders gross («Raiffeisen-/Hallencup»).</li>
                <li>Bild: ganze Bildschirmbreite (zugeschnitten, wie früher das Titelbild), breit oder schmal; Bildbeschriftung darunter in zwei Zeilen: Name oder Titel in der Titelschrift (Rubik Bold, Versalien, Anthrazit), darunter Funktion oder Text klein in Schiefergrau. Gilt gleich für Bild, Bildergalerie und Zwei Spalten. Nur eigene Fotos, JPG, PNG oder WebP, verkleinert auf 2000 px ohne Standortdaten.</li>
                <li>Bildergalerie in drei Darstellungen: Raster (quadratische Vorschaubilder), Mosaik (ganze Bilder, hoch und quer gemischt, zeilenweise in Lesereihenfolge, jede Reihe füllt die Breite) oder Karussell (ein grosses Bild 16:9, am Handy 4:3, Standard «ganzes Bild» auf Anthrazit, anthrazitfarbene Pfeilknöpfe, Zähler oben rechts, Beschriftung unter dem Bild, Vorschaubilder darunter mit rotem Rahmen beim aktuellen; auf Wunsch Wechsel alle 5 Sekunden, Pause bei Maus und Fokus). 2 bis 6 pro Zeile am PC, 1 bis 3 am Handy, eckig, 8 px Abstand. Beschriftung (Name fett, Funktion darunter) wahlweise unter jedem Bild oder nur in der Grossansicht; mit Beschriftung 20 px Zeilenabstand. Grossansicht auf Anthrazit mit Zähler, Pfeilen, Schliessen-Kreuz und Unterschrift; Pfeiltasten, Esc und Wischen.</li>
                <li>Video: nur YouTube (über youtube-nocookie) und Vimeo. Vor dem Abspielen eine anthrazitfarbene Fläche mit rotem Quadrat und Dreieck, «Video abspielen» und Hinweis, dass der Anbieter erst dann Daten erhält.</li>
                <li>Knöpfe: bis vier Knöpfe in Rot, Anthrazit oder mit Rahmen, eckig, Versalien, links oder in der Mitte.</li>
                <li>Tabelle: weiss, Kopfzeile als Label über einer roten Linie, feine Linien zwischen den Zeilen. Am Handy scrollt nur die Tabelle seitlich, nie die Seite.</li>
                <li>Karte: weisse Karte mit rotem Rand links, Label, Name in der Titelschrift, Adresse und Knopf «Auf der Karte zeigen». Mit Koordinaten zusätzlich eine Karte von OpenStreetMap darüber. «Hallen der kommenden Turniere» füllt sich automatisch.</li>
                <li>Countdown: vier anthrazitfarbene Kacheln (Tage, Std, Min, Sek) mit grossen Zahlen, Label darunter; auf Farbflächen mit weissem Rahmen. Zeile unter dem Titel automatisch (Turnier und Datum), eigener Text oder keine. Während des Turniers (erster bis letzter Turniertag) erscheint statt der Kacheln ein Hinweis (Standard «Heute wird gespielt. Wir freuen uns auf euch in der Halle!»). Bei eigenem Datum nach Ablauf nichts oder ein eigener Text.</li>
                <li>Banner: über die ganze Breite. Bild «Rot getönt (wie fcmuensterlingen.ch)»: das Foto erscheint rot-weiss (Schatten Rot, Lichter Weiss), Überzeile, Titel, Text und ein weisser Knopf stehen am PC auf einem roten Feld unten links im Foto, am Handy unter dem Foto. Bild «Farbig, dunkel abgedeckt»: Foto mit anthrazitfarbener Abdeckung 60 % (kein Verlauf) und weisser Schrift, roter Knopf. Ohne Foto eine Farbfläche. Ein Banner nur mit Foto zeigt das Foto allein.</li>
                <li>Kacheln (wie auf fcmuensterlingen.ch): zwei bis vier hellgraue Felder nebeneinander, am Handy untereinander. Je ein rotes Linien-Symbol (Mannschaften, Pokal, Kalender, Ball, Handschlag, Stern, Spielplan, Ort, Info, Download, Fotos, Kontakt), Titel in Rubik Bold Versalien Rot, darunter «Mehr lesen ›» (oder eigener Linktext) in Rot. Die ganze Kachel ist der Link, beim Darüberfahren rosé-hell.</li>
                <li>Fragen und Antworten: weisse Liste mit rotem Rand links, Frage fett, rotes Plus rechts, das sich beim Öffnen zum Kreuz dreht.</li>
                <li>Zwei Spalten: Bild und Text nebeneinander, am Handy Bild oben. Abstand: klein, mittel oder gross, auf Wunsch mit feiner Linie.</li>
                <li>Startseite (Standard): Titel «Raiffeisen-Hallencup» mit Begrüssung, Turnierliste mit Tempo-Band in Rot (um 12 Grad geneigt, Text gerade) «Nächstes Turnier», darunter die Turnierkarten. Im Gestalten steht auf der Startseite (und auf jeder leeren Seite) «Grundgerüst einsetzen»: Banner (rot getönt) und Kacheln kommen zuoberst, Sponsoren nach Gruppen ans Ende, alles leer zum Ausfüllen; was schon da ist, kommt nicht doppelt.</li>
                <li>Turniere der Webseite (Wunsch OK, 9.12.2026): eigene Liste, unabhängig vom OK-Tool. Im Gestalter unter «Webseite» > «Turniere» je Turnier Name, erster und letzter Tag, Halle, Ort, Adresse, Text und Link zu Spielplan und Resultaten; aufklappbare Zeilen mit Marken «Versteckt», «Vorbei», «Kein Spielplan-Link». «Angaben aus dem OK-Tool übernehmen» füllt das Formular einmal aus, danach ist es eine eigene Kopie.</li>
                <li>Turnierkarte: weiss mit rotem Rand links, Name als rotes Label, Datum (z. B. «Sa/So, 5./6. Dezember») in der Titelschrift, Halle mit Ort, eigener Text. Unten ein anthrazitfarbener Balken «Spielplan und Resultate» zu turnieragenda.ch.</li>
                <li>Sponsoren: «Nach Gruppen wie fcmuensterlingen.ch»: je Gruppe ein Titel in Rubik Bold Versalien Rot (Hauptsponsor zuerst, dann die Gruppen wie Co-Sponsoren, Ausrüster, Nachwuchs-Partner in der Reihenfolge ihrer Sponsoren, ohne Gruppe «Weitere Sponsoren» am Schluss), darunter die Logos auf Weiss, am PC drei Gruppen nebeneinander. Die Gruppe trägt man beim Sponsor im Gestalter unter «Webseite» > «Sponsoren» ein. Weiter möglich: Hauptsponsor gross mit rotem Rand links und weitere als Logo-Raster, oder «Logo-Band» mit allen Logos gleich gross in weissen Feldern. Logos nur als PNG, JPG oder WebP.</li>
                <li>Fuss wie fcmuensterlingen.ch: über dem Fuss eine weisse Zeile mit roter Linie oben, «HAUPTSPONSOR» in Rubik Bold Rot und Logo rechts (entfällt, wenn die Seite die Sponsoren schon zeigt). Darunter eine rote Fläche mit dem weissen Vereinslogo (stehend), Spalte «KONTAKT» (eigener Text wie Verein, Postfach, Ort, E-Mail und Link zur Kontaktseite; Text und E-Mail nur, wenn eingetragen) und Spalte «SOCIAL» mit weissen Symbolen für Instagram, Facebook, YouTube, TikTok und Webseite. Ganz unten eine anthrazitfarbene Zeile «© Jahr» mit eigenem Text, Impressum und Datenschutz (sobald sie Inhalt haben) und «Login OK», getrennt mit feinen Strichen.</li>
                <li>Leer: Was nicht ausgefüllt ist, erscheint nicht. Fehlt alles, steht ein rosé markierter Satz wie «Die nächsten Turnierdaten folgen» oder «Die Infos folgen».</li>
                <li>Pflege (Wunsch OK, 9.12.2026): alles im Gestalter, ohne Wechsel ins OK-Tool. Admin > Webseite öffnet direkt den Gestalter. Der Knopf «Webseite» in der Leiste unten öffnet rechts ein weisses Feld mit der Übersicht «Diese Seite» (Name, Adresse, Sichtbar, Suchmaschinen, Löschen), «Seiten und Reiter» (Namen, Position, Sichtbar, Gestalten je Seite, «Neue Seite»), «Kopf und Fuss», «Ankündigung», «Turniere» und «Sponsoren»; jeder Eintrag mit kurzer grauer Erklärung und rotem Pfeil, im Feld ein Pfeil zurück zur Übersicht. Nach dem Speichern bleibt man auf derselben Seite, das Feld bleibt offen. «Baustein hinzufügen» öffnet die Auswahl in Gruppen («Aufbau wie fcmuensterlingen.ch» mit roten Symbolen, «Text und Bild», «Infos für Besucher», «Gliederung») mit Symbol und kurzer Erklärung pro Typ. Hinweise in den Bausteinen Turnierliste und Sponsoren führen mit einem roten Link direkt ins passende Feld.</li>
                <li>Versteckte Seiten zeigt nur die Admin-Vorschau mit Linie in Rosé. Angemeldete Admins sehen unten auf jeder Seite «Diese Seite bearbeiten».</li>
                <li>Ankündigung: Band in Rosé unter den Reitern, Text in Anthrazit, Link unterstrichen. Rosé nur hier und als Markierung, nie als Textfarbe auf Weiss.</li>
                <li>Texte: Zwischentitel in der Titelschrift, Aufzählungen mit rotem Quadrat, Links rot unterstrichen, Knopf-Links als roter Knopf. Fliesstext nie fett.</li>
                <li>Datum: zwei Tage «Sa/So, 5./6. Dezember 2026», drei und mehr Tage «Fr bis So, 4. bis 6. Dezember 2026».</li>
                <li>Favicon: das Vereinslogo (Kreis) auf Rot, als favicon.ico, PNG 16 und 32 px und Apple-Symbol 180 px (/apple-touch-icon.png). Bei einem neuen Logo die Versionsnummer ?v= in den Links erhöhen, damit Safari neu lädt.</li>
                <li>Gestalten (wie bei Wix und Jimdo): Admins öffnen jede Seite mit «Gestalten» so, wie Besucher sie sehen. Überfahrener Baustein mit rot gestricheltem Rahmen und anthrazitfarbener Werkzeugleiste oben rechts (Bearbeiten in Rot, Pfeile, Kopieren, Verstecken, Löschen); am unteren Rand der rote Knopf «Hier einfügen». Klick auf den Baustein öffnet rechts das weisse Bearbeitungsfeld. Unten eine anthrazitfarbene Leiste mit Seitenwahl, Handy-Ansicht, «Webseite» (Einstellungen), «Diese Seite», «OK-Tool» und rotem «Fertig» (zeigt die Seite wie für Besucher). Versteckte Bausteine erscheinen blass, leere als gestrichelter Kasten «noch leer». Am Handy stehen Werkzeuge und «Hier einfügen» unter dem Baustein.</li>
                <li>Links: In allen formatierten Texten eine Werkzeugleiste «Link», «Knopf», «Zwischentitel», «Aufzählung». Link-Felder schlagen alle Seiten der Webseite vor. Baustein «Links» als weisse Liste mit rotem Pfeil (schräg für fremde Seiten, gerade für eigene). Bilder können einen Link haben.</li>
                <li>Downloads verwalten (eigene Dateien der Webseite, unabhängig von der Dateiablage): oben «Dateien hochladen», darunter die Dateien dieses Bausteins in ihrer Reihenfolge (Typ als anthrazitfarbenes Kästchen, Pfeile, Entfernen, eigener Name auf der Webseite), in Hellgrau «Schon auf der Webseite» mit Dateien aus anderen Downloads. Eine Datei, die in keinem Baustein mehr steht, wird gelöscht.</li>
                <li>Fehler beim Speichern: oben im Bearbeitungsfeld ein Kasten mit rotem Rand links «Nicht gespeichert, bitte prüfen» und alle Punkte als Liste; die Eingaben bleiben erhalten. Meldungen immer auf Deutsch, ohne technische Feldnamen. Zu grosse Dateien werden schon vor dem Hochladen gemeldet (rot unter dem Feld).</li>
                <li>Weitere Texte im Baustein: Jeder Text, den ein Baustein selbst zeigt (Beschriftungen wie Tage oder Std, Knöpfe wie «Auf der Karte zeigen» oder «Spielplan und Resultate», Hinweise wie «Die Kontaktangaben folgen.»), lässt sich im Bearbeitungsfeld unter dem Aufklapper «Weitere Texte im Baustein» ändern. Der Standardtext steht grau als Platzhalter; leer gelassen gilt er.</li>
                <li>Im Bearbeitungsfeld steht alles untereinander. Am PC rückt die Seite nach links, damit der bearbeitete Baustein sichtbar bleibt. Die Reiter der Webseite erscheinen erst ab Laptopbreite in einer Leiste, darunter im Menü.</li>
            </ul>
        </section>

        <p class="mt-12 border-t border-nacht/10 pt-3 text-[10px] text-beton">OK Raiffeisen-Hallencup | {{ \App\Models\Einstellung::wertSicher('verein_name', 'FC Münsterlingen') }} | Styleguide Stand {{ $stand }}</p>
    </main>
</body>
</html>
