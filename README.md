# local_courseupload – Kurseinreichung

Moodle in Niedersachsen e. V. · GNU GPL v3 or later · Moodle 5.1–5.3 · PHP 8.2–8.4 · MariaDB, MySQL, PostgreSQL

*English summary: teachers submit finished Moodle courses as `.mbz` backups on the Material-Hub. The plugin checks the file on the server, uploads it by WebDAV PUT into a Nextcloud "file drop" folder and emails the moderators. The backup is fetched back through a separate Nextcloud account and restored hidden and without user data into a review category. Moderators look at the course in Moodle; approval moves it into its target category and publishes it, rejection deletes it.*

## Funktion

1. Lehrkräfte öffnen `/local/courseupload/index.php` (später über einen Button in `block_kursfilter`).
2. Sie füllen das Formular aus und laden die `.mbz`-Datei hoch:
   - Kurstitel, Kurzbeschreibung, Lizenz
   - **Fächer, Schulformen, Jahrgangsstufen** (Pflicht, Mehrfachauswahl): Auswahl aus den Listen der Einstellungen, mindestens ein Eintrag je Feld
   - **Tags vorschlagen** (optional): mehrere Schlagwörter, durch Kommas getrennt; höchstens 10 Tags mit je 50 Zeichen. Doppelte Tags (auch in anderer Groß-/Kleinschreibung) werden zusammengefasst.
   - **Kontakt und Bestätigung** (Pflicht): Name, E-Mail-Adresse und Schule. Bei persönlichen Konten werden Name und E-Mail aus dem Moodle-Konto vorausgefüllt, die Schule aus dem Profilfeld „Institution“; alle drei sind änderbar.
   - **Pool-Konten** (gemeinsame Gastkonten, z. B. von `block_kursfilter`): Die Felder bleiben leer, ein Hinweis bittet um die eigenen Angaben. Der Name des Pool-Kontos und Platzhalter-Adressen werden abgelehnt. Die Liste „Meine Einreichungen“ wird nicht angezeigt, weil sich mehrere Personen das Konto teilen. Pool-Konten erkennt das Plugin an der E-Mail-Domain (Einstellung „E-Mail-Domains von Pool-Konten“, Standard `kursfilter.invalid`); Adressen mit der Endung `.invalid` gelten immer als Platzhalter.
   - **Urheberrecht** (Pflicht): Haken bei „Ich bestätige, dass der Kurs keine urheberrechtlich geschützten Materialien Dritter enthält, für die ich keine Nutzungsrechte besitze.“ Ohne Haken wird nichts hochgeladen. Der Zeitpunkt der Bestätigung wird gespeichert.
   - **Namensnennung** (Pflicht bei CC BY, CC BY-SA, CC BY-NC; bei CC0 ausgeblendet): Haken bei „Ich bin damit einverstanden, dass mein Name zusammen mit der Lizenz als Urheberangabe in der Beschreibung des veröffentlichten Kurses steht.“ Der Zeitpunkt der Zustimmung wird gespeichert.
3. Der Server prüft die Datei, **bevor** sie Moodle verlässt:
   - Magic Bytes: ZIP (`PK\x03\x04`) **oder** gzip (`\x1f\x8b`). Moodle schreibt Sicherungen standardmäßig als tar.gz; eine reine ZIP-Prüfung würde fast alle echten Sicherungen ablehnen.
   - `moodle_backup.xml` liegt im Archiv-Stamm.
   - Der Sicherungstyp in `moodle_backup.xml` ist `course` (Aktivitäts- oder Abschnittssicherungen werden abgelehnt).
   - Dateigröße ≤ Einstellung „Maximale Dateigröße“.
4. Die Datei wird per WebDAV-PUT in den File-Drop-Ordner hochgeladen:
   `PUT <nextcloud>/public.php/dav/files/<sharetoken>/<dateiname>.mbz` ohne Anmeldung (öffentlicher WebDAV-Zugang ab Nextcloud 29).
   Antwortet Nextcloud dort mit 404 oder 405 (Version ohne diesen Zugang), wiederholt das Plugin den Upload über den alten Zugang `PUT <nextcloud>/public.php/webdav/<dateiname>.mbz` mit Basic-Auth `<sharetoken>:`. Der alte Zugang allein funktioniert ab Nextcloud 32.0.1 für Uploads nicht mehr (HTTP 409).
   Der Upload läuft über Moodles `\curl` (Proxy-Einstellungen und Liste gesperrter Hosts gelten).
5. Erst nach erfolgreichem Upload wird die Einreichung mit Status `pending` gespeichert und ein Ereignis ausgelöst. Schlägt der Upload fehl, wird nichts gespeichert und die Lehrkraft sieht eine Fehlermeldung.
6. Alle eingetragenen Moderationsadressen erhalten eine E-Mail mit allen Angaben einschließlich Tags, Schule und Moodle-Konto. Antwortadresse ist die im Formular angegebene E-Mail-Adresse.
7. **Wiederherstellung zur Prüfung:** Ist „Neue Einreichungen automatisch zur Prüfung wiederherstellen“ aktiv (Standard), stellt das Plugin eine **Ad-hoc-Aufgabe** ein (keine geplante Aufgabe; sie läuft beim nächsten Cron-Lauf einmal, als Administrator/in der Website). Sonst startet die Moderation sie mit **„Zur Prüfung wiederherstellen“**. Die Aufgabe
   - holt die Sicherung per WebDAV-GET über das lesende Nextcloud-Konto: `GET <nextcloud>/remote.php/dav/files/<konto>/<ordner>/<dateiname>`,
   - prüft sie erneut (wie in Schritt 3),
   - legt im **Prüfbereich** (z. B. „Administration / Wiederherstellung“) einen neuen, **verborgenen** Kurs an (Kursname = Kurstitel der Einreichung, Kurzname eindeutig daraus) und stellt die Sicherung über Moodles Restore-API wieder her, **immer ohne Nutzerdaten**, auch wenn die Sicherung welche enthält.

   Danach steht die Einreichung auf **„In Prüfung“**. Schlägt die Wiederherstellung fehl, wird der halb angelegte Kurs gelöscht, die Einreichung bleibt „Offen“, die Ursache wird angezeigt und die Moderation kann sie mit „Zur Prüfung wiederherstellen“ neu anstoßen. Die Aufgabe wiederholt sich nicht selbständig.
8. Moderatorinnen und Moderatoren sehen unter **Website-Administration › Plugins › Lokale Plugins › Kurseinreichungen moderieren** (`/local/courseupload/moderate.php`) alle Einreichungen in den Reitern **Offen, In Prüfung, Freigegeben, Abgelehnt**. Schneller geht es über den Eintrag **„Kurseinreichungen“ in der oberen Navigationsleiste**; offene und in Prüfung befindliche Einreichungen stehen als Zahl dahinter, z. B. „Kurseinreichungen (3)“. Den Eintrag sieht nur, wer `local/courseupload:moderate` im Systemkontext hat – Manager und Administratoren sowie eine eigene Moderationsrolle (siehe Berechtigungen). Themes ohne obere Navigationsleiste (z. B. Classic) zeigen ihn nicht.
9. **Prüfen:** „Kurs ansehen“ öffnet den verborgenen Kurs in einem neuen Tab. Die Moderation kann ihn dort ansehen und bei Bedarf korrigieren; Änderungen bleiben bei der Freigabe erhalten.
10. **Freigeben:** Die Moderation wählt einen Kursbereich aus dem eingestellten Hauptbereich (z. B. „Kurse“ und alle Bereiche darunter, ohne den Prüfbereich), prüft und korrigiert die vorgeschlagenen Tags und legt fest, ob der Kurs sichtbar sein soll. Angeboten werden nur Bereiche, in denen die moderierende Person Kurse anlegen und wiederherstellen darf. „Freigeben und Kurs verschieben“ erledigt in einem Schritt (ohne Cron):
    - Kurs in den gewählten Bereich verschieben und Sichtbarkeit setzen,
    - bei CC BY, BY-SA und BY-NC die Urheberangabe in die Kursbeschreibung schreiben, z. B. „Urheber/in: Erika Muster · Lizenz: CC BY-SA“ mit Link zur Lizenz (in der Sprache der Website; bei CC0 keine Angabe),
    - die freigegebenen Tags dem Kurs hinzufügen (Tags aus der Sicherung bleiben erhalten; sind Tags für Kurse abgeschaltet, entfällt dieser Schritt),
    - **Name, E-Mail-Adresse und Schule** aus der Einreichung löschen.
11. **Ablehnen** (mit Rückfrage) löscht den Kurs im Prüfbereich und die Kontaktdaten. Abgelehnte Einreichungen lassen sich mit **Zurück auf „Offen“** erneut bearbeiten. Solange eine Wiederherstellung geplant ist oder die Einreichung freigegeben wurde, lässt sich der Status nicht mehr ändern.

Dateiname im Moderationsordner: `JJJJMMTT-HHMMSS_<8 Zufallszeichen>_<titel-als-ascii>.mbz`, z. B. `20261016-221500_aB3dE9xQ_bruchrechnung-klasse-6.mbz`.

## Einrichtung

1. In Nextcloud einen Ordner anlegen und über einen Link teilen. Beim Link **„Benutzerdefinierte Berechtigungen“** wählen und **nur das Hochladen (Erstellen)** erlauben; Lesen, Bearbeiten und Löschen aus. Kein Passwort, kein Ablaufdatum.
   **Nicht „Dateianfrage“ verwenden:** Eine Dateianfrage fragt seit Nextcloud 31 jede hochladende Person nach einem Namen und legt dafür Unterordner an. Moodle kann diese Abfrage nicht beantworten; Nextcloud lehnt den Upload ab (HTTP 400).
2. Plugin installieren (ZIP über *Plugins installieren* oder Ordner `courseupload` nach `public/local/` kopieren).
3. **Website-Administration › Plugins › Lokale Plugins › Kurseinreichung**:

   | Einstellung | Bedeutung |
   | --- | --- |
   | Kurseinreichung aktivieren | Standard: aus |
   | Nextcloud-File-Drop-Link | z. B. `https://cloud.example.org/s/AbCd1234`; nur HTTPS. Wird wie ein Passwort verdeckt, weil der Token Upload-Rechte gewährt. |
   | E-Mail-Adressen der Moderation | kommagetrennt |
   | E-Mail-Domains von Pool-Konten | kommagetrennt, Standard `kursfilter.invalid` |
   | Maximale Dateigröße (MB) | Standard 200 |
   | Fächer, Schulformen, Jahrgangsstufen | je Zeile ein Eintrag; Auswahllisten im Formular |

4. Server-Grenzen anpassen, sonst greift die Plugin-Grenze nicht:
   - PHP: `upload_max_filesize`, `post_max_size` (≥ 200M), `max_execution_time` (Upload großer Dateien)
   - Webserver: z. B. nginx `client_max_body_size 210m;`
   - Moodle: *Website-Administration › Sicherheit › Website-Sicherheit › Maximale Dateigröße*
   - Nextcloud: Upload-Grenze des Ziel-Servers
5. Ist der Nextcloud-Host per DNS nicht auflösbar oder in `curlsecurityblockedhosts` eingetragen, blockiert Moodle die Verbindung.

### Verbindung prüfen und Fehler finden

- **Website-Administration › Plugins › Lokale Plugins › Nextcloud-Verbindung testen** lädt eine kleine Testdatei (`_verbindungstest_….txt`) über den File-Drop-Link hoch und liest sie mit dem lesenden Konto wieder aus. Angezeigt werden Ergebnis, Ursache und HTTP-/cURL-Code. Die Testdatei kann im Moderationsordner gelöscht werden.
- Scheitert eine Einreichung, sieht die Lehrkraft eine verständliche Ursache (z. B. „Datei zu groß für den Nextcloud-Server“). Zusätzlich entsteht das Ereignis **„Upload einer Kurssicherung fehlgeschlagen“** mit HTTP-Code, cURL-Fehler und Ursache – unter *Website-Administration › Berichte › Logs* auch für Pool-Konten sichtbar, die keine Debug-Ausgabe sehen.

| Ursache | Typischer Grund |
| --- | --- |
| HTTP 400 | Freigabe ist eine „Dateianfrage“ (Name verlangt) |
| HTTP 401/403 | Link falsch, abgelaufen oder mit Passwort |
| HTTP 404 | Freigabe oder Ordner gelöscht |
| HTTP 409 | Zielordner fehlt; bei Plugin-Versionen vor 2026101607 auch der defekte alte WebDAV-Zugang ab Nextcloud 32.0.1 |
| HTTP 413 | Datei zu groß für Nextcloud oder den vorgeschalteten Webserver (z. B. nginx `client_max_body_size`) |
| HTTP 507 | Speicher des Ordners voll |
| gesperrt | Nextcloud-Host steht in Moodles „cURL: blockierte Hosts“ oder löst auf eine gesperrte (z. B. private) IP auf |
| Auslesen HTTP 401/403 | Kontoname oder App-Passwort des Lesekontos falsch (Kontoname statt Anzeigename/E-Mail; App-Passwort desselben Kontos, erzeugt nach Anmeldung mit dem Kontonamen) |
| Auslesen HTTP 404 | Moderationsordner falsch: Ordner so eintragen, wie das Lesekonto ihn unter „Dateien“ sieht |

Prüfen des Lesekontos direkt auf dem Moodle-Server (207 = in Ordnung, 401 = Anmeldung falsch):

```bash
curl -sS -o /dev/null -w "%{http_code}\n" -X PROPFIND -H "Depth: 0" \
  -u 'KONTONAME:APP-PASSWORT' https://EURE-NEXTCLOUD/remote.php/dav/files/KONTONAME/
```

Ordner des Lesekontos auflisten (für die Einstellung „Moderationsordner“):

```bash
curl -sS -X PROPFIND -H "Depth: 1" -u 'KONTONAME:APP-PASSWORT' \
  https://EURE-NEXTCLOUD/remote.php/dav/files/KONTONAME/ | grep -o '<d:href>[^<]*</d:href>'
```

### Wiederherstellung, Prüfung und Freigabe (ab Build 2026101611)

Der File-Drop-Link erlaubt nur das Hochladen. Für die Wiederherstellung braucht Moodle ein Nextcloud-Konto mit Lesezugriff auf den Moderationsordner:

1. In Nextcloud ein Konto wählen, dem der Moderationsordner gehört oder mit dem er geteilt ist (z. B. ein eigenes lokales Konto `moderation`).
2. Sich in Nextcloud **mit dem Kontonamen** anmelden (nicht mit der E-Mail-Adresse) und unter *Persönliche Einstellungen › Sicherheit › Geräte & Sitzungen* ein **App-Passwort** erzeugen. Ein App-Passwort, das nach einer Anmeldung mit der E-Mail-Adresse entstanden ist, gilt nur zusammen mit der E-Mail-Adresse und führt beim Auslesen zu HTTP 401.
3. In Moodle einen Kursbereich für die Prüfung anlegen, z. B. „Administration / Wiederherstellung“, der für Lehrkräfte nicht sichtbar ist.
4. In den Plugin-Einstellungen, Abschnitt *Wiederherstellung, Prüfung und Freigabe*:

   | Einstellung | Bedeutung |
   | --- | --- |
   | Kursbereich zur Prüfung | z. B. „Administration / Wiederherstellung“; Einreichungen werden hier verborgen wiederhergestellt |
   | Neue Einreichungen automatisch zur Prüfung wiederherstellen | Standard: an. Wirkt nur, wenn das Lesekonto eingetragen ist |
   | Hauptbereich für freigegebene Kurse | z. B. „Kurse“; die Moderation wählt bei der Freigabe diesen oder einen Bereich darunter (der Prüfbereich wird nie angeboten) |
   | Nextcloud-Nutzer zum Lesen | Kontoname, nicht E-Mail-Adresse |
   | Nextcloud-App-Passwort | App-Passwort, wird verdeckt gespeichert |
   | Moderationsordner | Ordner, wie das Lesekonto ihn unter „Dateien“ sieht, z. B. `Moderation/Kurseinreichungen`; leer, wenn die Dateien im Hauptordner landen |

   Der Server wird aus dem File-Drop-Link übernommen. Mit „Nextcloud-Verbindung testen“ prüfen.
5. **Cron** muss laufen, sonst bleibt die Wiederherstellung auf „geplant“ stehen.
6. Moderierende brauchen im **Prüfbereich** `moodle/course:view` und `moodle/course:viewhiddencourses` (um die verborgenen Kurse zu öffnen; fehlt das, zeigt der Reiter „In Prüfung“ einen Hinweis) sowie – wenn sie die Wiederherstellung selbst starten – `moodle/course:create` und `moodle/restore:restorecourse`. Im **Zielbereich** brauchen sie `moodle/course:create` und `moodle/restore:restorecourse`. Am einfachsten: Rolle „Manager/in“ im Prüfbereich und im Bereich „Kurse“ zuweisen.

**Umstellung von Builds vor 2026101611:** Bisher stellte erst die Freigabe den Kurs direkt im Zielbereich wieder her. Das Upgrade setzt Einreichungen, die freigegeben, aber noch nicht wiederhergestellt waren, auf „Offen“ zurück; sie werden dann mit „Zur Prüfung wiederherstellen“ in den Prüfbereich geholt. Bereits wiederhergestellte Kurse bleiben unverändert „Freigegeben“.

### Sprachen

Das Plugin liefert `lang/en/` und `lang/de/` mit identischen Schlüsseln aus. Ist Deutsch die Sprache der Website bei der Installation, erhalten auch die Auswahllisten (Fächer, Schulformen) deutsche Vorgabewerte; sie lassen sich jederzeit in den Einstellungen ändern.

**Abweichung von den Coding Standards (N3):** N3 verlangt, dass ein Plugin nur `lang/en/` ausliefert; Übersetzungen kommen über AMOS. Für den Einsatz auf dem Material-Hub wird `lang/de/` bewusst mitgeliefert. Vor einer Einreichung im Moodle-Plugin-Verzeichnis `lang/de/` entfernen und die Übersetzung nach der Freigabe in AMOS eintragen.

## Berechtigungen

| Capability | Kontext | Risiko | Archetyp | Zweck |
| --- | --- | --- | --- | --- |
| `local/courseupload:submit` | System | RISK_SPAM, RISK_XSS | authenticated user, manager | Kurs einreichen (löst E-Mail aus; freigegebene Inhalte erscheinen auf der Seite) |
| `local/courseupload:moderate` | System | RISK_PERSONAL | manager | Einreichungen sehen, zur Prüfung wiederherstellen, freigeben, ablehnen |

**Moderationsrolle einrichten:** *Website-Administration › Nutzer/innen › Rechte ändern › Rollen verwalten* → neue Rolle „Moderator/in“, Kontext **System**, Recht `local/courseupload:moderate` erlauben; dann unter *Globale Rollen zuweisen* den Moderatorinnen und Moderatoren zuweisen. Zusätzlich brauchen sie Rechte im Prüfbereich und im Zielbereich (siehe *Wiederherstellung, Prüfung und Freigabe*, Punkt 6).

Gäste haben `:submit` nicht. Soll nur eine bestimmte Gruppe einreichen, die Capability bei *Authentifizierte/r Nutzer/in* entfernen und einer eigenen Systemrolle geben.

## Einbindung in block_kursfilter

`block_kursfilter` kann einen Button anzeigen, ohne von diesem Plugin abhängig zu sein:

```php
if (class_exists(\local_courseupload\submit_link::class)
        && ($url = \local_courseupload\submit_link::get_url())) {
    $html .= $OUTPUT->single_button($url, get_string('submitcourse', 'local_courseupload'), 'get');
}
```

`submit_link::get_url()` liefert `null`, wenn die Funktion aus ist, kein File-Drop-Link eingetragen ist, die Person Gast ist oder `local/courseupload:submit` fehlt. Die Einreichungsseite prüft dieselben Bedingungen erneut.

## Datenschutz

Gespeichert werden je Einreichung: Nutzer-ID, Kursangaben, Lizenz, Tags, die angegebenen Kontaktdaten (Name, E-Mail-Adresse, Schule), die Zeitpunkte der Urheberrechtsbestätigung und der Zustimmung zur Namensnennung, Dateiname, Status und Zeitstempel. Der Privacy-Provider unterstützt Export und Löschung.

**Löschfristen der Kontaktdaten:** Name, E-Mail-Adresse und Schule werden ohne geplante Aufgabe im selben Schritt gelöscht,
- sobald die Einreichung freigegeben wird (vorher wird der Name mit Zustimmung als Urheberangabe in die Kursbeschreibung geschrieben), oder
- sobald die Einreichung abgelehnt wird (der Kurs im Prüfbereich wird dabei gelöscht).

Solange eine Einreichung offen oder in Prüfung ist, bleiben die Daten für Rückfragen erhalten. Einreichungen, die vor Build 2026101608 abgeschlossen wurden, behalten ihre Kontaktdaten; sie werden nicht rückwirkend gelöscht.

**Was das Plugin nicht löschen kann:**
- die Urheberangabe in der Kursbeschreibung – sie ist veröffentlicht und wird bei Bedarf im Kurs bearbeitet,
- die Moderations-E-Mails in den Postfächern der Moderatoren,
- die `.mbz`-Datei im Nextcloud-Moderationsordner (der File-Drop erlaubt nur Hochladen).

Lehrkräfte sollten Kurse **ohne Nutzerdaten** sichern. Bei der Wiederherstellung werden Nutzerdaten grundsätzlich nicht übernommen; ließe sich das Übernehmen nicht abschalten, bricht die Wiederherstellung ab. In der Sicherungsdatei im Nextcloud bleiben enthaltene Nutzerdaten aber erhalten.

## Tabelle `local_courseupload`

| Feld | Typ | Bedeutung (Konzept) |
| --- | --- | --- |
| id | int | |
| userid | int, FK user | |
| title | char 255 | titel |
| subject | text | fach – ab 2026101608 mehrere Werte, einer je Zeile |
| schooltype | text | schulform – mehrere Werte, einer je Zeile |
| gradelevel | text | jahrgangsstufe – mehrere Werte, einer je Zeile |
| description | text | beschreibung |
| license | char 20 | lizenz (Moodle-Lizenzkürzel: `public` = CC0, `cc-4.0`, `cc-sa-4.0`, `cc-nc-4.0`) |
| tags | text | vorgeschlagene, nach Freigabe endgültige Tags, kommagetrennt (neu in 2026101604) |
| contactname, contactemail, school | char | Kontaktangaben aus dem Formular (neu) |
| copyrightconfirmed | int | Zeitpunkt der Urheberrechtsbestätigung |
| namecredit | int | Zeitpunkt der Zustimmung zur Namensnennung (neu in 2026101608) |
| contactcleared | int | Zeitpunkt, zu dem Name, E-Mail-Adresse und Schule gelöscht wurden (neu) |
| ncfilename | char 255 | nc_filename |
| status | char 10 | pending / review / approved / rejected (`review` neu in 2026101611) |
| categoryid | int | Zielbereich, gesetzt bei Freigabe (neu in 2026101602) |
| restorestatus | char 10 | queued / done / failed (neu) |
| courseid | int | wiederhergestellter Kurs, erst im Prüfbereich, nach Freigabe im Zielbereich (neu) |
| restoreerror | text | Ursache der letzten fehlgeschlagenen Wiederherstellung (neu) |
| timecreated, timemodified | int | |

Tabellen- und Feldnamen sind englisch (Coding Standard N3); der Tabellenname muss dem Komponentennamen entsprechen.

## Ereignisse

- `\local_courseupload\event\submission_created`
- `\local_courseupload\event\submission_status_updated` (mit `relateduserid` = einreichende Person)
- `\local_courseupload\event\upload_failed` (HTTP-Code, cURL-Fehler, Ursache; ohne URL und Zugangsdaten)
- Die Wiederherstellung löst zusätzlich die Core-Ereignisse zum Anlegen und Wiederherstellen des Kurses aus.

## Entwicklung

```bash
vendor/bin/phpunit --testsuite local_courseupload_testsuite
semgrep --config moodle-security.yml courseupload
```

Die Tests decken Linkprüfung, Sicherungsprüfung (ZIP, tar.gz, echte Moodle-Sicherung, Fehlerfälle), Einreichung, Fehlschlag des Uploads, Statuswechsel, Freigabe mit Kursbereich, Wiederherstellung einer echten Sicherung (mit eingeschriebenen Teilnehmenden, die nicht übernommen werden dürfen), Freigabe mit Verschieben, Ablehnen mit Löschen des Prüfkurses, automatische und manuelle Wiederherstellung zur Prüfung, Fehlerpfade der Wiederherstellung, E-Mail-Versand, Formularvalidierung und den Privacy-Provider ab. Nextcloud-Upload und -Download liegen hinter den Ports `\local_courseupload\local\uploader` und `\local_courseupload\local\downloader` und werden in Tests durch Attrappen ersetzt.

## Versionen

| Build | Release | Inhalt |
| --- | --- | --- |
| 2026101601 | 1.0.0 | Einreichung, Prüfung, Upload in den File-Drop, E-Mail, Moderationsstatus |
| 2026101602 | 1.1.0 | Freigabe mit Kursbereich, Wiederherstellung über lesendes Nextcloud-Konto, RISK_XSS für `:submit` |
| 2026101603 | 1.1.1 | Deutsche Sprachdatei `lang/de/` im Plugin |
| 2026101604 | 1.2.0 | Tags vorschlagen (bei Freigabe änderbar, werden dem Kurs hinzugefügt), Kontaktangaben Name/E-Mail/Schule, Urheberrechtsbestätigung |
| 2026101605 | 1.2.1 | Pool-Konten: keine Vorbelegung, eigene Kontaktangaben Pflicht, keine Einreichungsliste |
| 2026101606 | 1.2.2 | Verständliche Ursache bei Upload-Fehlern, Protokolleintrag, Verbindungstest; Hinweis zu Nextcloud-„Dateianfrage“ |
| 2026101607 | 1.2.3 | Upload über den öffentlichen WebDAV-Zugang `public.php/dav/files/<token>/` (behebt HTTP 409 ab Nextcloud 32.0.1), Rückfall auf den alten Zugang |
| 2026101608 | 1.3.0 | Mehrfachauswahl für Fächer, Schulformen, Jahrgangsstufen; Zustimmung zur Namensnennung; Urheberangabe in der Kursbeschreibung; Kontaktdaten werden nach Wiederherstellung oder Ablehnung gelöscht |
| 2026101609 | 1.3.1 | Link „Kurseinreichungen“ mit Zahl offener Einreichungen in der oberen Navigationsleiste, nur für Moderation und Administration |
| 2026101610 | 1.3.2 | Eigene Ursachen für Fehler beim Auslesen (Lesekonto, Ordnerpfad) statt Hinweis auf den File-Drop-Link; technische Details im Verbindungstest nur einmal |
| 2026101611 | 1.4.0 | Prüfung im Kurs vor der Freigabe: Wiederherstellung verborgen in einen Prüfbereich (automatisch oder per Button), Status „In Prüfung“, Freigabe verschiebt den Kurs in den Zielbereich und veröffentlicht ihn, Ablehnen löscht den Prüfkurs; Hinweise zu Kontoname/App-Passwort und Moderationsordner |
| 2026101612 | 1.4.1 | Nur Codestil: zu lange Kommentarzeile in classes/task/restore_submission.php umbrochen (CI-Fehler moodle.Files.LineLength) |

## Lizenz

GNU GPL v3 or later – https://www.gnu.org/copyleft/gpl.html
