<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * German language strings for local_courseupload.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['account'] = 'Moodle-Konto: {$a}';
$string['action_approve'] = 'Freigeben';
$string['action_approvemove'] = 'Freigeben und Kurs verschieben';
$string['action_reject'] = 'Ablehnen';
$string['action_reset'] = 'Zurück auf „Offen“';
$string['action_restore'] = 'Zur Prüfung wiederherstellen';
$string['approve_help'] = 'Der Kurs wurde verborgen im Prüfbereich wiederhergestellt. Wählen Sie den Kursbereich, in den er verschoben wird, prüfen Sie die Tags und legen Sie fest, ob er sichtbar ist. Bei der Freigabe wird die Urheberangabe in die Kursbeschreibung geschrieben (wenn die Lizenz sie verlangt und die einreichende Person zugestimmt hat), die Tags werden dem Kurs hinzugefügt und Name, E-Mail-Adresse und Schule der einreichenden Person gelöscht.';
$string['approved'] = 'Einreichung freigegeben. Der Kurs wurde in seinen Kursbereich verschoben.';
$string['attribution'] = 'Urheber/in: {$a->name} · Lizenz: {$a->license}';
$string['confirmreject'] = 'Die Einreichung „{$a}“ ablehnen? Name, E-Mail-Adresse und Schule der einreichenden Person werden gelöscht.';
$string['confirmrejectreview'] = 'Die Einreichung „{$a}“ ablehnen? Der zur Prüfung wiederhergestellte Kurs wird gelöscht, ebenso Name, E-Mail-Adresse und Schule der einreichenden Person.';
$string['contactclearedon'] = 'Kontaktdaten gelöscht am {$a}';
$string['contactheader'] = 'Kontakt und Bestätigung';
$string['copyrightconfirmedon'] = 'Urheberrecht bestätigt am {$a}';
$string['copyrightstatement'] = 'Ich bestätige, dass der Kurs keine urheberrechtlich geschützten Materialien Dritter enthält, für die ich keine Nutzungsrechte besitze.';
$string['courseupload:moderate'] = 'Kurseinreichungen moderieren';
$string['courseupload:submit'] = 'Kurssicherungen einreichen';
$string['default_gradelevels'] = '1
2
3
4
5
6
7
8
9
10
11
12
13';
$string['default_schooltypes'] = 'Grundschule
Hauptschule
Realschule
Oberschule
Gesamtschule
Gymnasium
Förderschule
Berufsbildende Schule';
$string['default_subjects'] = 'Biologie
Chemie
Deutsch
Englisch
Erdkunde
Evangelische Religion
Französisch
Geschichte
Informatik
Katholische Religion
Kunst
Latein
Mathematik
Musik
Physik
Politik-Wirtschaft
Sachunterricht
Spanisch
Sport
Werte und Normen
Sonstiges';
$string['disabled'] = 'Die Kurseinreichung ist auf dieser Seite derzeit nicht verfügbar.';
$string['email_body'] = 'Auf {$a->site} wurde ein neuer Kurs eingereicht und wartet auf Moderation.

Titel: {$a->title}
Fach: {$a->subject}
Schulform: {$a->schooltype}
Jahrgangsstufe: {$a->gradelevel}
Lizenz: {$a->license}
Vorgeschlagene Tags: {$a->tags}

Eingereicht von: {$a->fullname} ({$a->email})
Schule: {$a->school}
Moodle-Konto: {$a->account}
Urheberrecht bestätigt: ja
Namensnennung zugestimmt: {$a->namecredit}

Kurzbeschreibung:
{$a->description}

Datei im Nextcloud-Moderationsordner: {$a->filename}

Moderationsübersicht: {$a->url}';
$string['email_subject'] = 'Neue Kurseinreichung: {$a->title}';
$string['error_cannotapprove'] = 'Diese Einreichung kann in ihrem aktuellen Zustand nicht freigegeben werden.';
$string['error_cannotreset'] = 'Nur abgelehnte Einreichungen können auf „Offen“ zurückgesetzt werden.';
$string['error_cannotrestore'] = 'Diese Einreichung kann in ihrem aktuellen Zustand nicht wiederhergestellt werden.';
$string['error_copyright'] = 'Bitte bestätigen Sie, dass der Kurs keine urheberrechtlich geschützten Materialien Dritter ohne Nutzungsrechte enthält.';
$string['error_coursemissing'] = 'Der zur Prüfung wiederhergestellte Kurs existiert nicht mehr. Lehnen Sie die Einreichung ab und setzen Sie sie auf „Offen“ zurück, um sie erneut wiederherzustellen.';
$string['error_downloadfailed'] = 'Die Kurssicherung konnte nicht aus dem Nextcloud-Moderationsordner geholt werden. Ursache: {$a}';
$string['error_emptyfile'] = 'Die hochgeladene Datei ist leer oder nicht lesbar.';
$string['error_invalidcategory'] = 'Bitte wählen Sie einen der angebotenen Kursbereiche.';
$string['error_invaliddroplink'] = 'Das ist kein gültiger Nextcloud-Freigabelink. Erwartetes Format: https://cloud.example.org/s/TOKEN';
$string['error_invalidemail'] = 'Ungültige E-Mail-Adresse: {$a}';
$string['error_invalidtags'] = 'Die Tags sind ungültig.';
$string['error_movefailed'] = 'Der Kurs konnte nicht in den gewählten Kursbereich verschoben werden.';
$string['error_namecredit'] = 'Bei dieser Lizenz muss die Urheberin bzw. der Urheber genannt werden. Bitte stimmen Sie der Nennung Ihres Namens in der Kursbeschreibung zu oder wählen Sie CC0.';
$string['error_nocategories'] = 'Es steht kein Kursbereich zur Verfügung. Prüfen Sie die Einstellung „Hauptbereich für wiederhergestellte Kurse“ und Ihre Rechte, dort Kurse anzulegen und wiederherzustellen.';
$string['error_nodescriptor'] = 'Das Archiv enthält keine moodle_backup.xml und ist daher keine Moodle-Sicherung.';
$string['error_noreadaccess'] = 'Für die Wiederherstellung ist kein lesender Nextcloud-Zugang eingetragen.';
$string['error_noreviewcategory'] = 'Es ist kein Kursbereich zur Prüfung eingestellt. Wählen Sie ihn in den Plugin-Einstellungen unter „Kursbereich zur Prüfung“.';
$string['error_notarchive'] = 'Die Datei ist keine Moodle-Sicherung (.mbz). Bitte erstellen Sie in Moodle eine Kurssicherung und laden Sie diese Datei hoch.';
$string['error_notconfigured'] = 'Es ist kein Nextcloud-File-Drop-Link eingetragen.';
$string['error_notcoursebackup'] = 'Die Datei ist eine Moodle-Sicherung, aber nicht eines ganzen Kurses. Bitte sichern Sie den vollständigen Kurs.';
$string['error_placeholderemail'] = 'Bitte geben Sie Ihre eigene E-Mail-Adresse an. An diese Adresse kann keine E-Mail zugestellt werden.';
$string['error_poolname'] = 'Bitte geben Sie Ihren eigenen Namen an, nicht den Namen des gemeinsamen Kontos.';
$string['error_restorefailed'] = 'Der Kurs konnte nicht wiederhergestellt werden.';
$string['error_restorelocked'] = 'Der Kurs dieser Einreichung wird gerade wiederhergestellt oder ist bereits freigegeben; der Status kann nicht mehr geändert werden.';
$string['error_restoreusers'] = 'Die Wiederherstellung würde Nutzerdaten übernehmen; das ist bei eingereichten Kursen nicht erlaubt.';
$string['error_tagtoolong'] = 'Ein Tag darf höchstens {$a} Zeichen lang sein.';
$string['error_tempcopy'] = 'Die hochgeladene Datei konnte nicht zur Prüfung vorbereitet werden. Bitte versuchen Sie es erneut.';
$string['error_toolarge'] = 'Die Datei ist größer als das erlaubte Maximum von {$a}.';
$string['error_toomanytags'] = 'Es sind höchstens {$a} Tags erlaubt.';
$string['error_uploadfailed'] = 'Der Kurs konnte nicht an den Moderationsordner übergeben werden. Ursache: {$a}';
$string['event_submissioncreated'] = 'Kurssicherung eingereicht';
$string['event_submissionstatusupdated'] = 'Status einer Kurseinreichung geändert';
$string['event_uploadfailed'] = 'Upload einer Kurssicherung fehlgeschlagen';
$string['field_approvetags'] = 'Tags';
$string['field_approvetags_help'] = 'Von der einreichenden Person vorgeschlagene Tags. Korrigieren oder ergänzen Sie sie; bei der Wiederherstellung werden sie dem Kurs hinzugefügt und lassen sich für die Suche nutzen, z. B. im Kursfilter.';
$string['field_backupfile'] = 'Kurssicherung (.mbz)';
$string['field_backupfile_help'] = 'Sichern Sie Ihren Kurs in Moodle (Kursmenü „Mehr“ > „Kurs wiederverwenden“ > „Sicherung“), laden Sie die .mbz-Datei herunter und hier wieder hoch. Angenommen werden nur Sicherungen eines ganzen Kurses. Nehmen Sie keine Nutzerdaten in die Sicherung auf.';
$string['field_category'] = 'Kursbereich';
$string['field_category_help'] = 'Der Kursbereich, in dem der Kurs wiederhergestellt wird. Angeboten werden der von der Administration festgelegte Hauptbereich und alle Bereiche darunter, in denen Sie Kurse anlegen und wiederherstellen dürfen.';
$string['field_contactemail'] = 'E-Mail-Adresse';
$string['field_contactemail_help'] = 'An diese Adresse antwortet das Moderationsteam bei Rückfragen zur Einreichung. Bei persönlichen Konten ist die Adresse des Kontos vorausgefüllt und änderbar. Wer mit einem gemeinsamen Pool-Konto angemeldet ist, trägt die eigene Adresse ein.';
$string['field_contactname'] = 'Name';
$string['field_contactname_help'] = 'Ihr Name, wie er dem Moderationsteam bekannt sein soll.';
$string['field_copyright'] = 'Urheberrecht';
$string['field_copyright_help'] = 'Bilder, Texte, Videos, Arbeitsblätter und andere Materialien fremder Personen dürfen nur enthalten sein, wenn sie unter einer freien Lizenz stehen oder Sie eine Nutzungserlaubnis haben. Eigene Materialien sind unproblematisch; Sie veröffentlichen sie unter der oben gewählten Lizenz.';
$string['field_description'] = 'Kurzbeschreibung';
$string['field_description_help'] = 'Beschreiben Sie in wenigen Sätzen, worum es im Kurs geht und wie er im Unterricht eingesetzt werden kann. Der Text erscheint in der Moderationsübersicht.';
$string['field_gradelevel'] = 'Jahrgangsstufen';
$string['field_gradelevel_help'] = 'Die Jahrgangsstufen, für die der Kurs gedacht ist. Mehrfachauswahl möglich.';
$string['field_license'] = 'Lizenz';
$string['field_license_help'] = 'Die Creative-Commons-Lizenz, unter der Sie den Kurs veröffentlichen. CC0: keine Bedingungen. CC BY: Namensnennung. CC BY-SA: Namensnennung und Weitergabe unter gleichen Bedingungen. CC BY-NC: Namensnennung, keine kommerzielle Nutzung. Reichen Sie nur Material ein, an dem Sie die Rechte haben.';
$string['field_namecredit'] = 'Namensnennung';
$string['field_namecredit_help'] = 'CC BY, CC BY-SA und CC BY-NC verlangen die Nennung der Urheberin bzw. des Urhebers. Nach der Freigabe wird Ihr Name zusammen mit der Lizenz in die Kursbeschreibung eingetragen, z. B. „Urheber/in: Erika Muster · Lizenz: CC BY-SA“. E-Mail-Adresse und Schule werden nicht veröffentlicht und nach der Veröffentlichung des Kurses gelöscht. Bei CC0 wird kein Name veröffentlicht.';
$string['field_school'] = 'Schule';
$string['field_school_help'] = 'Die Schule, an der Sie tätig sind.';
$string['field_schooltype'] = 'Schulformen';
$string['field_schooltype_help'] = 'Die Schulformen, für die der Kurs gestaltet ist. Mehrfachauswahl möglich.';
$string['field_subject'] = 'Fächer';
$string['field_subject_help'] = 'Die Unterrichtsfächer, zu denen der Kurs gehört. Mehrfachauswahl möglich.';
$string['field_tags'] = 'Tags vorschlagen';
$string['field_tags_help'] = 'Schlagwörter, unter denen der Kurs gefunden werden soll, durch Kommas getrennt, z. B.: Bruchrechnung, Zahlenstrahl, Übung. Das Moderationsteam prüft die Vorschläge. Höchstens 10 Tags mit je 50 Zeichen.';
$string['field_title'] = 'Kurstitel';
$string['field_title_help'] = 'Der Titel, unter dem der Kurs auf dem Material-Hub angeboten wird.';
$string['field_visible'] = 'Kurs sichtbar';
$string['field_visible_help'] = 'Ist das Häkchen gesetzt, ist der wiederhergestellte Kurs sofort sichtbar. Sonst bleibt er verborgen, bis die Moderation ihn sichtbar schaltet.';
$string['intro'] = 'Reichen Sie einen fertigen Moodle-Kurs als Sicherungsdatei ein. Das Moderationsteam prüft ihn vor der Veröffentlichung. Maximale Dateigröße: {$a}.';
$string['invalidaction'] = 'Unbekannte Aktion.';
$string['license_cc0'] = 'CC0 (gemeinfrei)';
$string['license_ccby'] = 'CC BY';
$string['license_ccbync'] = 'CC BY-NC';
$string['license_ccbysa'] = 'CC BY-SA';
$string['moderate'] = 'Kurseinreichungen moderieren';
$string['moderate_help'] = 'Neue Einreichungen werden verborgen im Prüfbereich wiederhergestellt, automatisch oder mit „Zur Prüfung wiederherstellen“. Öffnen Sie den Kurs mit „Kurs ansehen“ und prüfen Sie ihn in Moodle. „Freigeben“ verschiebt ihn in den gewählten Kursbereich, setzt die Sichtbarkeit und ergänzt Urheberangabe und Tags. „Ablehnen“ löscht den Kurs. Name, E-Mail-Adresse und Schule der einreichenden Person werden bei Freigabe oder Ablehnung gelöscht.';
$string['mysubmissions'] = 'Meine Einreichungen';
$string['mysubmissions_help'] = 'Ihre eingereichten Kurse und ihr Moderationsstatus: offen (noch nicht geprüft), in Prüfung, freigegeben oder abgelehnt.';
$string['namecredit_no'] = 'Namensnennung: nicht zugestimmt';
$string['namecredit_yes'] = 'Namensnennung: zugestimmt';
$string['namecreditstatement'] = 'Ich bin damit einverstanden, dass mein Name zusammen mit der Lizenz als Urheberangabe in der Beschreibung des veröffentlichten Kurses steht.';
$string['navlink'] = 'Kurseinreichungen';
$string['navlinkpending'] = 'Kurseinreichungen ({$a})';
$string['ncfilename'] = 'Dateiname';
$string['nosubmissions'] = 'Keine Einreichungen.';
$string['pluginname'] = 'Kurseinreichung';
$string['poolaccountnotice'] = 'Sie sind mit einem gemeinsamen Konto angemeldet. Bitte geben Sie unter „Kontakt und Bestätigung“ Ihren eigenen Namen, Ihre E-Mail-Adresse und Ihre Schule an, damit das Moderationsteam Sie erreichen kann.';
$string['privacy:metadata:moderatoremail'] = 'Die Moderation wird über jede Einreichung per E-Mail informiert.';
$string['privacy:metadata:moderatoremail:email'] = 'Von der einreichenden Person angegebene E-Mail-Adresse, als Antwortadresse.';
$string['privacy:metadata:moderatoremail:fullname'] = 'Von der einreichenden Person angegebener Name und vollständiger Name des Moodle-Kontos.';
$string['privacy:metadata:moderatoremail:school'] = 'Von der einreichenden Person angegebene Schule.';
$string['privacy:metadata:moderatoremail:title'] = 'Titel und Angaben des eingereichten Kurses.';
$string['privacy:metadata:nextcloud'] = 'Die Kurssicherung wird in einen Nextcloud-Moderationsordner hochgeladen. Das Plugin kann dort nur hochladen; Dateien müssen in Nextcloud gelöscht werden.';
$string['privacy:metadata:nextcloud:backupfile'] = 'Die Kurssicherung, die den Namen der Autorin oder des Autors enthalten kann.';
$string['privacy:metadata:nextcloud:ncfilename'] = 'Der aus dem Kurstitel gebildete Dateiname.';
$string['privacy:metadata:table'] = 'Kurseinreichungen mit ihrem Moderationsstatus.';
$string['privacy:metadata:table:contactcleared'] = 'Zeitpunkt, zu dem Name, E-Mail-Adresse und Schule gelöscht wurden.';
$string['privacy:metadata:table:contactemail'] = 'Von der einreichenden Person angegebene E-Mail-Adresse. Sie wird nach der Veröffentlichung des Kurses oder der Ablehnung gelöscht.';
$string['privacy:metadata:table:contactname'] = 'Von der einreichenden Person angegebener Name. Er wird nach der Veröffentlichung des Kurses oder der Ablehnung gelöscht; mit Einwilligung steht er als Urheberangabe in der Beschreibung des veröffentlichten Kurses.';
$string['privacy:metadata:table:copyrightconfirmed'] = 'Zeitpunkt, zu dem die einreichende Person die Urheberrechtserklärung bestätigt hat.';
$string['privacy:metadata:table:description'] = 'Kurzbeschreibung des Kurses.';
$string['privacy:metadata:table:gradelevel'] = 'Jahrgangsstufe des Kurses.';
$string['privacy:metadata:table:license'] = 'Gewählte Lizenz.';
$string['privacy:metadata:table:namecredit'] = 'Zeitpunkt, zu dem die einreichende Person der Namensnennung in der Kursbeschreibung zugestimmt hat.';
$string['privacy:metadata:table:ncfilename'] = 'Dateiname im Nextcloud-Moderationsordner.';
$string['privacy:metadata:table:school'] = 'Von der einreichenden Person angegebene Schule. Sie wird nach der Veröffentlichung des Kurses oder der Ablehnung gelöscht.';
$string['privacy:metadata:table:schooltype'] = 'Schulform des Kurses.';
$string['privacy:metadata:table:status'] = 'Moderationsstatus.';
$string['privacy:metadata:table:subject'] = 'Fach des Kurses.';
$string['privacy:metadata:table:tags'] = 'Vorgeschlagene und freigegebene Tags des Kurses.';
$string['privacy:metadata:table:timecreated'] = 'Zeitpunkt der Einreichung.';
$string['privacy:metadata:table:timemodified'] = 'Zeitpunkt der letzten Statusänderung.';
$string['privacy:metadata:table:title'] = 'Kurstitel.';
$string['privacy:metadata:table:userid'] = 'Die einreichende Person.';
$string['reason_badrequest'] = 'Nextcloud hat den Upload abgelehnt. Die Freigabe ist möglicherweise eine „Dateianfrage“, die nach dem Namen der hochladenden Person fragt; Moodle braucht eine Freigabe mit benutzerdefinierten Berechtigungen, die nur das Hochladen erlauben. Bitte informieren Sie die Administration.';
$string['reason_blocked'] = 'Moodle blockiert Verbindungen zum Nextcloud-Server (Website-Administration › Allgemein › Sicherheit › HTTP-Sicherheit, „cURL: blockierte Hosts“). Bitte informieren Sie die Administration.';
$string['reason_conflict'] = 'Nextcloud konnte die Datei nicht im Zielordner ablegen (HTTP 409). Der Ordner wurde möglicherweise verschoben oder gelöscht, oder die Freigabe ist eine „Dateianfrage“. Bitte informieren Sie die Administration.';
$string['reason_connect'] = 'Der Nextcloud-Server ist nicht erreichbar. Bitte versuchen Sie es später erneut.';
$string['reason_denied'] = 'Nextcloud hat den Zugriff verweigert. Der File-Drop-Link ist möglicherweise ungültig, abgelaufen oder mit Passwort geschützt. Bitte informieren Sie die Administration.';
$string['reason_dns'] = 'Die Adresse des Nextcloud-Servers kann nicht aufgelöst werden. Bitte informieren Sie die Administration.';
$string['reason_network'] = 'Netzwerkfehler bei der Verbindung zu Nextcloud. Bitte versuchen Sie es später erneut.';
$string['reason_notfound'] = 'Die Freigabe oder der Ordner existiert in Nextcloud nicht mehr. Bitte informieren Sie die Administration.';
$string['reason_readdenied'] = 'Nextcloud hat die Anmeldung des Lesekontos abgelehnt (HTTP 401/403). Prüfen Sie die Einstellungen „Nextcloud-Nutzer zum Lesen“ (Kontoname, nicht Anzeigename oder E-Mail) und „Nextcloud-App-Passwort“. Das App-Passwort muss nach einer Anmeldung mit diesem Kontonamen erzeugt worden sein; nach einer Anmeldung mit der E-Mail-Adresse gilt es nur zusammen mit der E-Mail-Adresse.';
$string['reason_readnotfound'] = 'Die Datei wurde mit dem Lesekonto nicht gefunden (HTTP 404). Prüfen Sie die Einstellung „Moderationsordner“: Es muss der Pfad des File-Drop-Ordners aus Sicht dieses Kontos sein.';
$string['reason_servererror'] = 'Der Nextcloud-Server hat einen Fehler gemeldet. Bitte versuchen Sie es später erneut.';
$string['reason_storagefull'] = 'Der Speicherplatz des Nextcloud-Moderationsordners ist voll. Bitte informieren Sie die Administration.';
$string['reason_throttled'] = 'Nextcloud nimmt wegen zu vieler Anfragen vorübergehend keine Uploads an. Bitte versuchen Sie es in einigen Minuten erneut.';
$string['reason_timeout'] = 'Die Übertragung hat zu lange gedauert und wurde abgebrochen. Bitte versuchen Sie es später erneut oder mit einer kleineren Sicherung.';
$string['reason_tls'] = 'Die sichere Verbindung zu Nextcloud ist fehlgeschlagen (Zertifikat). Bitte informieren Sie die Administration.';
$string['reason_toolarge'] = 'Die Datei ist zu groß für den Nextcloud-Server oder den vorgeschalteten Webserver. Bitte erstellen Sie eine kleinere Sicherung, z. B. ohne große Videos, oder informieren Sie die Administration.';
$string['reason_unknown'] = 'Unerwartete Antwort von Nextcloud. Bitte informieren Sie die Administration.';
$string['restore'] = 'Kurs';
$string['restore_done'] = 'Kurs öffnen';
$string['restore_failed'] = 'Wiederherstellung fehlgeschlagen';
$string['restore_missing'] = 'Der Kurs zur Prüfung existiert nicht mehr';
$string['restore_none'] = 'Noch nicht wiederhergestellt';
$string['restore_queued'] = 'Wiederherstellung geplant';
$string['restore_review'] = 'Kurs ansehen';
$string['restorequeued'] = 'Der Kurs wird beim nächsten Cron-Lauf im Prüfbereich wiederhergestellt.';
$string['reviewcourse'] = 'Kurs zur Prüfung';
$string['reviewcourse_help'] = 'Der eingereichte Kurs, verborgen im Prüfbereich wiederhergestellt. Er öffnet sich in einem neuen Tab. Änderungen, die Sie dort vornehmen, bleiben bei der Freigabe erhalten.';
$string['reviewnoaccess'] = 'Sie können die verborgenen Kurse im Prüfbereich nicht öffnen. Geben Sie der Moderationsrolle dort moodle/course:view und moodle/course:viewhiddencourses, z. B. indem Sie ihr im Prüfbereich die Rolle Manager/in zuweisen.';
$string['setting_autorestore'] = 'Neue Einreichungen automatisch zur Prüfung wiederherstellen';
$string['setting_autorestore_desc'] = 'Jede neue Einreichung wird beim nächsten Cron-Lauf verborgen im Prüfbereich wiederhergestellt, als Administrator/in der Website. Ist die Option aus, startet die Moderation die Wiederherstellung mit „Zur Prüfung wiederherstellen“. Setzt das unten eingetragene Nextcloud-Lesekonto voraus.';
$string['setting_dropurl'] = 'Nextcloud-File-Drop-Link';
$string['setting_dropurl_desc'] = 'Freigabelink eines Nextcloud-Ordners, der nur das Hochladen erlaubt, z. B. https://cloud.example.org/s/AbCd1234. In Nextcloud für den Link „Benutzerdefinierte Berechtigungen“ wählen und nur das Hochladen (Erstellen) erlauben, ohne Passwort und nicht als „Dateianfrage“: Eine Dateianfrage fragt jede hochladende Person nach einem Namen, den Moodle nicht beantworten kann. Der Link dient als Zugangsdaten für den Upload und wird wie ein Passwort verdeckt. Prüfen mit „Nextcloud-Verbindung testen“.';
$string['setting_enabled'] = 'Kurseinreichung aktivieren';
$string['setting_enabled_desc'] = 'Ist die Funktion deaktiviert, zeigt die Einreichungsseite einen Hinweis und andere Plugins blenden ihren Einreichen-Button aus.';
$string['setting_gradelevels'] = 'Jahrgangsstufen';
$string['setting_list_desc'] = 'Ein Eintrag pro Zeile. Die Einträge stehen im Einreichungsformular zur Auswahl.';
$string['setting_maxsizemb'] = 'Maximale Dateigröße (MB)';
$string['setting_maxsizemb_desc'] = 'Größte angenommene Sicherungsdatei. Zusätzlich gelten die PHP-Grenzen upload_max_filesize und post_max_size, die Grenze der Website und die Upload-Grenze des Nextcloud-Servers.';
$string['setting_moderatoremails'] = 'E-Mail-Adressen der Moderation';
$string['setting_moderatoremails_desc'] = 'Kommagetrennt. Jede Adresse erhält bei jeder neuen Einreichung eine E-Mail.';
$string['setting_ncapppassword'] = 'Nextcloud-App-Passwort';
$string['setting_ncapppassword_desc'] = 'App-Passwort dieses Kontos (Nextcloud: Persönliche Einstellungen > Sicherheit > Geräte & Sitzungen). Vor dem Erzeugen mit dem Kontonamen in Nextcloud anmelden, nicht mit der E-Mail-Adresse. Nicht das Kontopasswort verwenden.';
$string['setting_ncfolder'] = 'Moderationsordner';
$string['setting_ncfolder_desc'] = 'Ordner des File-Drops, wie dieses Konto ihn in Nextcloud unter „Dateien“ sieht, z. B. Moderation/Kurseinreichungen. Leer lassen, wenn die Dateien im Hauptordner des Kontos landen. Gehört der File-Drop-Link einem anderen Konto, den Ordner für dieses Konto freigeben und den Namen eintragen, unter dem er hier erscheint.';
$string['setting_ncuser'] = 'Nextcloud-Nutzer zum Lesen';
$string['setting_ncuser_desc'] = 'Kontoname (nicht die E-Mail-Adresse) des Nextcloud-Kontos, dem der Moderationsordner gehört oder mit dem er geteilt ist. Der File-Drop-Link erlaubt nur das Hochladen, für die Wiederherstellung wird daher dieses Konto gebraucht. Der Server wird aus dem File-Drop-Link übernommen.';
$string['setting_parentcategory'] = 'Hauptbereich für freigegebene Kurse';
$string['setting_parentcategory_desc'] = 'Bei der Freigabe wählt die Moderation den Zielbereich aus diesem Kursbereich und allen Bereichen darunter, z. B. „Kurse“. Der Prüfbereich wird nie angeboten.';
$string['setting_pooldomains'] = 'E-Mail-Domains von Pool-Konten';
$string['setting_pooldomains_desc'] = 'Kommagetrennt. Konten mit einer E-Mail-Adresse in einer dieser Domains gelten als gemeinsame Pool-Konten: Name und E-Mail-Adresse werden nicht ins Formular übernommen, und Adressen dieser Domains werden als Kontaktadresse nicht akzeptiert. Adressen mit der Endung .invalid gelten immer als Platzhalter.';
$string['setting_restoreheading'] = 'Wiederherstellung, Prüfung und Freigabe';
$string['setting_restoreheading_desc'] = 'Einreichungen werden aus dem Moderationsordner geholt und verborgen sowie ohne Nutzerdaten im Prüfbereich wiederhergestellt. Die Moderation sieht sich den Kurs dort an; die Freigabe verschiebt ihn in seinen Kursbereich, die Ablehnung löscht ihn.';
$string['setting_reviewcategory'] = 'Kursbereich zur Prüfung';
$string['setting_reviewcategory_desc'] = 'Eingereichte Kurse werden verborgen in diesem Kursbereich wiederhergestellt, z. B. „Administration / Wiederherstellung“. Er sollte für Lehrkräfte nicht sichtbar sein. Die Moderation braucht hier moodle/course:view und moodle/course:viewhiddencourses.';
$string['setting_schooltypes'] = 'Schulformen';
$string['setting_subjects'] = 'Fächer';
$string['status_approved'] = 'Freigegeben';
$string['status_pending'] = 'Offen';
$string['status_rejected'] = 'Abgelehnt';
$string['status_review'] = 'In Prüfung';
$string['statusupdated'] = 'Status aktualisiert.';
$string['submitcourse'] = 'Kurs einreichen';
$string['submitcourse_help'] = 'Lehrkräfte können hier fertige Moodle-Kurse einreichen. Die Sicherungsdatei wird geprüft, an das Moderationsteam übergeben und nach Freigabe auf dem Material-Hub veröffentlicht.';
$string['submitted'] = 'Vielen Dank, Ihr Kurs wurde eingereicht. Das Moderationsteam wurde benachrichtigt.';
$string['submittednomail'] = 'Ihr Kurs wurde eingereicht, das Moderationsteam konnte aber nicht per E-Mail benachrichtigt werden. Bitte informieren Sie die Administration.';
$string['submitter'] = 'Eingereicht von';
$string['task_restoresubmission'] = 'Kurseinreichung zur Prüfung wiederherstellen';
$string['testconnection'] = 'Nextcloud-Verbindung testen';
$string['testconnection_help'] = 'Lädt über den File-Drop-Link eine kleine Textdatei in den Moderationsordner und liest sie, falls ein lesender Zugang eingetragen ist, mit dem Nextcloud-Konto wieder aus. Die Testdatei bleibt im Moderationsordner und kann dort gelöscht werden.';
$string['testconnection_intro'] = 'Prüft mit den aktuellen Einstellungen den File-Drop-Link und den lesenden Zugang für die Wiederherstellung.';
$string['testconnection_readfailed'] = 'Auslesen mit dem Nextcloud-Konto fehlgeschlagen: {$a}';
$string['testconnection_readmismatch'] = 'Die ausgelesene Datei weicht von der hochgeladenen ab. Prüfen Sie die Einstellung „Moderationsordner“.';
$string['testconnection_readok'] = 'Auslesen mit dem Nextcloud-Konto funktioniert.';
$string['testconnection_run'] = 'Test starten';
$string['testconnection_uploadfailed'] = 'Upload fehlgeschlagen: {$a}';
$string['testconnection_uploadok'] = 'Upload funktioniert. Testdatei: {$a}';
