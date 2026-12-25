# FOD-Melder

Ein Meldesystem für den Flughafen: Mitarbeiter melden **Fremdkörper (FOD, Foreign Object Debris)** und **Schäden** direkt auf einer Karte, die Leitung sieht alle Meldungen, filtert sie und ändert ihren Status.

Entwickelt mit Laravel 13, Leaflet und OpenStreetMap.

![Lagekarte mit Meldungen](docs/screenshots/karte.jpg)

## Funktionen

- **Anmeldung und Registrierung** mit eigenem Login (Session, CSRF-Schutz, Rate Limiting)
- **Zwei Rollen:** Mitarbeiter und Leitung. Neue Konten sind immer Mitarbeiter
- **Lagekarte** mit Leaflet und OpenStreetMap: Meldungen als farbige Punkte nach Priorität
- **Meldung per Klick auf die Karte:** Koordinaten werden automatisch übernommen (`decimal(10,7)`)
- **Foto-Upload** mit Prüfung von Dateityp, Inhalt und Größe
- **Heatmap** (Leaflet.heat): zeigt, wo sich Meldungen häufen
- **GPS-Button:** „Meinen Standort verwenden“ übernimmt die Position des Handys
- **Meine Meldungen:** Mitarbeiter sehen, was aus ihren Meldungen geworden ist
- **Statusverlauf:** Wer hat wann den Status geändert, mit Bemerkung (Nachweis)
- **Leitungs-Übersicht:** Kennzahlen, Filter nach Status, Art und Priorität, Status ändern
- **CSV-Export** der gefilterten Meldungen für Excel
- **Benutzerverwaltung:** Die Leitung macht Mitarbeiter zur Leitung oder stuft sie zurück
- **Deutsche Fehlerseiten** (403, 404, 419, 429, 500)
- **20 Feature-Tests** für Login, Rollen, Upload, Validierung, Verlauf, Export und Karten-Daten

## Screenshots

| Meldung mit Verlauf | Übersicht für die Leitung |
|---|---|
| ![Meldung](docs/screenshots/meldung.jpg) | ![Leitung](docs/screenshots/leitung.jpg) |

## Sicherheit

| Thema | Umsetzung |
|---|---|
| Rollen | `Gate` `manage` und `ReportPolicy`: nur die Leitung ändert den Status |
| Mass Assignment | `status`, `user_id` und `role` sind nicht fillable, der Server setzt sie |
| Ortsprüfung | Koordinaten müssen auf dem Flughafengelände liegen (`config/fod.php`) |
| Foto-Upload | nur JPG/PNG/WebP, Inhalt wird geprüft (MIME), max. 5 MB, keine SVG |
| Foto-Speicher | privat in `storage/app/private`, Auslieferung nur nach Login, zufälliger Dateiname |
| Spam | höchstens 10 Meldungen pro Minute und Person, Login/Registrierung gedrosselt |
| CSV-Injection | Zellen, die mit = + - @ beginnen, werden im Export entschärft |
| Nachvollziehbarkeit | Statusänderung und Verlaufseintrag in einer Datenbank-Transaktion |
| Selbstaussperren | Die Leitung kann die eigene Rolle nicht ändern |
| XSS | Blade escaped alle Ausgaben, Popups in der Karte werden im JavaScript escaped |
| CDN | Leaflet wird mit Subresource Integrity (SRI) geladen |

## Installation (Windows mit Laragon)

1. Laragon starten (MySQL muss laufen) und eine Datenbank `fod_melder` anlegen.
2. Im Projektordner:

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8001
```

3. Im Browser öffnen: http://localhost:8001

## Demo-Konten

Passwort für alle Konten: `password`

| Rolle | E-Mail |
|---|---|
| Leitung | leitung@fod.test |
| Mitarbeiter | mitarbeiter@fod.test |
| Mitarbeiter | sara@fod.test |

## Tests

```bash
php artisan test
```

Die Tests laufen mit SQLite im Arbeitsspeicher, MySQL wird dafür nicht gebraucht.

## Flughafen anpassen

Standard ist der Flughafen Düsseldorf. In der `.env` lässt sich ein anderer Flughafen einstellen:

```
FOD_AIRPORT_NAME="Flughafen Köln/Bonn"
FOD_CENTER_LAT=50.8659
FOD_CENTER_LNG=7.1427
FOD_RADIUS_DEG=0.03
```

## Aufbau

```
app/Enums/                 Rollen, Art, Priorität, Status (mit deutschen Bezeichnungen)
app/Http/Controllers/      ReportController (Karte, Meldungen, Foto, Status), DashboardController (Übersicht, CSV), UserController
app/Http/Requests/         StoreReportRequest (alle Prüfungen für neue Meldungen)
app/Policies/              ReportPolicy
public/js/karte.js         Leaflet-Karte, Heatmap, Ort per Klick wählen
config/fod.php             Flughafen und erlaubter Bereich
```

## Ideen für später

- PostgreSQL mit PostGIS: Abfragen wie „alle Meldungen im Umkreis von 500 m um die Startbahn“
- REST-API mit Laravel Sanctum für eine mobile App
- Benachrichtigung der Leitung bei Meldungen mit hoher Priorität (E-Mail oder Push)
- Fotos beim Hochladen verkleinern
- Online-Demo
