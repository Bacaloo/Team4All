# Team4All – deutscher Einstieg

Stand: **0.8.44**, Quellstand vom 12.12.2026. Noch keine App-Store-Veröffentlichung.

Team4All verbindet Kontakte, Firmen und Gruppen mit Dokumenten, E-Mail, gemeinsamen Notizen und Favoriten in einer Nextcloud-Arbeitsoberfläche. Der Mehrwert liegt in der Verknüpfung: Die vorhandenen Nextcloud-Apps bleiben Grundlage für Dateien, Freigaben, Kontakte und Zusammenarbeit.

- [Voraussetzungen und tatsächlich geprüfte Konfiguration](../../REQUIREMENTS.md)
- [Installation und Erstkonfiguration](../../INSTALL.md)
- [Funktionen und Einschränkungen](../../USAGE.md)
- [Änderungen](../../CHANGELOG.md)
- [Sicherheit und Datenflüsse](../../SECURITY.md)

Die Oberfläche ist überwiegend deutsch. Kalender, Aufgaben und Talk haben weiterhin ihre eigenen Nextcloud-Oberflächen; entsprechende integrierte Team4All-Module gibt es noch nicht. Die aktuelle Startseite sperrt bei fehlenden Pflicht-Apps, einschließlich ONLYOFFICE. Für PDF-Konvertierung besteht zusätzlich eine direkte ONLYOFFICE-Abhängigkeit. Collabora wurde nicht getestet; Apache OpenOffice ist keine Voraussetzung.

Das Setup erstellt eine Nextcloud-Benutzergruppe und provisioniert Kontaktkategorie und Teamordner. Es erstellt kein eigenständiges Circles-Team und installiert keine anderen Apps automatisch. Die Installation und Berechtigungen müssen deshalb administrativ geprüft werden.

Empfehlung zur Pflege: Die englischen Anleitungen sind die gemeinsame fachliche Grundlage; diese deutsche Einstiegshilfe verlinkt darauf, statt alle Tabellen doppelt zu führen. Eine vollständige deutsche Übersetzung kann nach Bestätigung der Sprachstruktur ergänzt werden.

Eine isolierte Neuinstallation auf Nextcloud 35.0.3 mit PHP 8.4.25 und SQLite wurde mit synthetischen Daten geprüft, einschließlich des anschließenden Upgrades von 0.8.38 auf Kandidat 0.8.39. Dies belegt keine vollständige Unterstützung von Nextcloud 32–35. Für diesen Vorbereitungsstand das helle Theme verwenden: Im Dark Mode bestehen noch erhebliche Textkontrastprobleme in Teilen der Fachoberfläche. Sicherheitslücken bitte niemals in öffentlichen Issues melden; den aktuellen Status der vertraulichen Meldewege beschreibt die [Sicherheitsrichtlinie](../../SECURITY.md).

Das freigegebene [Team4All-Produktlogo und seine Herkunft](../branding/README.md) sind getrennt von den technischen Nextcloud-Anwendungssymbolen dokumentiert.

Seit 0.8.44 verwaltet **Team4All-Gruppen** eigene Kontaktgruppen mit Mehrfachzugehörigkeit. Im Mailformular erscheinen Gruppen als Empfängerchips. Nach Prüfung der Empfängervorschau erhält jeder Kontakt eine separate Mail an eine ausgewählte Adresse; andere Mitgliederadressen stehen nicht im Mailheader. **Versandnachweise** zeigt die historischen Kontakte, Adressen und Ergebnisse. Interne Text- und JSON-Nachweise liegen zusätzlich bei den archivierten Mails. Bedienung und Grenzen stehen im Abschnitt „Team4All contact groups“ der [Nutzungsanleitung](../../USAGE.md).
