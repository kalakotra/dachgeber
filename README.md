# DACHGEBER

Website und Mitgliederportal für dachgeber.info: SilverStripe 6, Elemental, Bootstrap 5.3, Vite, Leaflet/OpenStreetMap, mPDF, SEPA (pain.008).

## Installation

```bash
composer install
composer vendor-expose
composer build-assets                 # npm ci && npm run build
cp .env.example .env                  # ausfüllen, DATA_ENCRYPTION_KEY erzeugen
vendor/bin/sake db:build --flush
vendor/bin/sake tasks:seed-site       # Seiten, Weiterleitungen, Grundeinstellungen; mehrfach möglich
```

Tests: `SS_PHPUNIT_FLUSH=1 vendor/bin/phpunit` (SQLite im Speicher).

## Aufbau

| Ordner | Inhalt |
|---|---|
| `app/src/Membership` | Mitglied (`Host`), Rückmeldung, Austritt, Konten, Ablauf (`MembershipService`) |
| `app/src/Billing` | Beiträge, Mandate, Lastschriftdatei |
| `app/src/Directory` | Suche, Geocoding, Zahlen je Region, Ausgaben (PDF, GPX, KMZ) |
| `app/src/Import` | CSV-Import |
| `app/src/Admin` | CMS-Bereich „Mitglieder“ (`/admin/dachgeber`) |
| `app/src/Pages` | Anmeldung, Rückmeldung, Austritt, Mitgliederbereich |
| `themes/dachgeber`, `themes/dachgeber-login` | Website, Login-Seiten |

## Wer sieht was

- **Gäste:** nur die Zahl der Schlaf-Orte je Region. Regionen unter 5 Einträgen fehlen auf der Karte.
- **Aktive Mitglieder** ab „Zugang zu Adressen ab“: Karte, Kontaktdaten, Downloads, Ausweis. Höchstens 120 geöffnete Einträge pro Stunde (`PortalPageController.details_per_hour`).
- **Nur-Gastgeber:** eigener Eintrag, keine Adressen.
- IBANs und Lastschriftdateien liegen verschlüsselt in der Datenbank. Verzeichnisdateien sind nie öffentlich.

## Betrieb im CMS

- **Neue Anmeldungen:** prüfen, „Freigeben“. Dabei entstehen DG-Nummer, Konto, Beiträge und Willkommensmail.
- **Rückmeldungen:** alt und neu nebeneinander, „Änderungen übernehmen“.
- **Austritte:** Mitglied zuordnen, Tag angeben, bestätigen. An dem Tag löscht die tägliche Aufgabe Konto, Kontakt- und Bankdaten.
- **Lastschriften:** Lauf anlegen, „Lastschriftdatei erstellen“, XML bei der Bank hochladen, danach „Von der Bank gebucht“. Rücklastschriften beim einzelnen Beitrag vermerken.
- **Ausgaben:** Name eintragen, „Dateien erstellen“, „Mitglieder per E-Mail informieren“.
- **Einstellungen:** Kontakt, Beiträge und laufendes Beitragsjahr, Bank und Gläubiger-ID, Einwilligungstexte.

## Import der bestehenden Mitglieder

Vor dem Start, bevor sich jemand neu anmeldet, sonst vergibt das System schon benutzte DG-Nummern (oder „Neue DG-Nummern beginnen frühestens bei“ in den Einstellungen setzen).

1. CSV aus der bisherigen Datenbank exportieren, erste Zeile mit Spaltennamen. Nötig: DG-Nr, Name, PLZ, Ort. Alle erkannten Spalten stehen im CMS unter „Import“ und in `app/src/Import/ColumnMap.php`.
2. CMS „Import“ oder `vendor/bin/sake tasks:import-members --file=mitglieder.csv` (prüft nur; `--write` speichert, `--update` ändert vorhandene, `--show` zeigt die Einträge den Mitgliedern).
3. `--show` bzw. das Häkchen „Einwilligung liegt vor“ nur setzen, wenn die Mitglieder der Anzeige zugestimmt haben.
4. `tasks:geocode-hosts` für Einträge ohne Koordinaten, `tasks:invite-members` für die Zugangslinks.

Der Import verschickt nichts und legt keine Beiträge an. Bankdaten kommen nur mit Mandatsreferenz und Mandatsdatum mit. Beiträge eines Jahres: `tasks:charge-year --year=2028`.

## Cron

```
*/5 * * * *  vendor/bin/sake tasks:send-mails --limit=100
10 3 * * *   vendor/bin/sake tasks:membership-daily
40 * * * *   vendor/bin/sake tasks:geocode-hosts --limit=200
```

## Vor dem Start

1. Gläubiger-ID eintragen (Einstellungen > Zahlung). Ohne sie bietet das Formular nur Überweisung an.
2. Datenschutzerklärung, Einwilligungstexte und Austrittsseite (Kündigungsbutton, § 312k BGB) rechtlich prüfen lassen.
3. Lastschriftdatei mit der Postbank testen (Format `pain.008.001.08`, änderbar über `App\Billing\SepaExporter.pain_format`).
4. `admin_email` in `app/_config/seo.yml` prüfen; SPF und DKIM für die Domain; echten Versand testen.
5. Kartenkacheln: Der Server von OpenStreetMap ist für wenig Verkehr gedacht. Bei Bedarf eine andere Adresse unter Einstellungen > Anmeldung eintragen.
6. Import, danach die alte öffentliche uMap-Karte löschen.
7. Originallogo einsetzen (`themes/dachgeber/images/logo.svg`, `logo-light.svg`); Rechte an Titelzeichnungen und am Namen „ADFC“ klären.
8. Search Console: `https://dachgeber.info/sitemap.xml`; Lighthouse und axe auf Staging wiederholen.
