<div align="center">

# API Response Viewer

**Ein schlankes Laravel-Paket, das API-Antworten im Browser lesbar als HTML darstellt und JSON für API-Clients beibehält.**

[![CI](https://github.com/ErfanVahabpour/api-response-viewer/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/ErfanVahabpour/api-response-viewer/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777bb4?logo=php)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-10--13.x-FF2D20?logo=laravel)](https://laravel.com/)
[![License](https://img.shields.io/badge/license-BSD--4--Clause-green.svg)](LICENSE.md)

🌐 **Dokumentation:** [English](README.md) · [فارسی](README.fa.md) · **Deutsch** · [Русский](README.ru.md)

</div>

---

## Inhaltsverzeichnis

- [Projektstatus](#projektstatus)
- [Funktionen](#funktionen)
- [Voraussetzungen](#voraussetzungen)
- [Installation](#installation)
- [Aushandlung des Antwortformats](#aushandlung-des-antwortformats)
- [Schnelleinstieg](#schnelleinstieg)
- [Antwort-Helper](#antwort-helper)
- [Fehlerantworten](#fehlerantworten)
- [Sicherheitshinweis](#sicherheitshinweis)
- [Konfiguration und Anpassung der View](#konfiguration-und-anpassung-der-view)
- [Tests](#tests)
- [Förderung und Unterstützung](#-förderung-und-unterstützung)
- [Lizenz und Haftungsausschluss](#-lizenz-und-haftungsausschluss)

## Projektstatus

Die erste öffentliche Vorabversion `0.1.0` ist verfügbar. Das Paket wird weiterentwickelt; die öffentliche API kann sich vor Version 1.0 noch ändern.

## Funktionen

- Liefert JSON, wenn die Anfrage JSON bevorzugt; andernfalls wird eine gut lesbare HTML-Antwort für Browser gerendert.
- Stellt Antwortdaten, Fehler, Metadaten, verschachtelte Objekte und einfache Werte dar.
- Bietet Zeilenfilter, einklappbare verschachtelte Bereiche, das Kopieren von Roh-JSON und automatische, helle sowie dunkle Designs.
- Blendet konfigurierbare vertrauliche Felder in Tabellen und Roh-JSON aus.
- Begrenzt angezeigte Zeilen und die Verschachtelungstiefe und weist auf ausgeblendete Inhalte hin.
- Registriert den Laravel Service Provider automatisch über Composer Package Discovery.
- Benötigt keine externen CSS- oder JavaScript-Abhängigkeiten.

## Voraussetzungen

| Voraussetzung | Unterstützte Version |
| --- | --- |
| PHP | 8.3 oder neuer |
| Laravel | 10.x–13.x |

## Installation

Installieren Sie das Paket mit Composer:

```bash
composer require erfanvahabpour/api-response-viewer
```

Laravel erkennt den Service Provider automatisch.

## Aushandlung des Antwortformats

Das Paket verwendet den von Laravel bevorzugten Medientyp aus dem `Accept`-Header.

| `Accept`-Header der Anfrage | Antwort |
| --- | --- |
| `application/json` oder ein bevorzugter Medientyp mit `+json` | JSON |
| `text/html` | HTML |
| Fehlender Header, Wildcard oder ein anderer bevorzugter Nicht-JSON-Typ | HTML |
| Response-Helper mit `API_RESPONSE_VIEWER_ENABLED=false` | JSON |

JSON- und HTML-Antworten enthalten jeweils `Vary: Accept`. Die HTML-Ansicht verändert den HTTP-Statuscode nicht.

## Schnelleinstieg

Verwenden Sie das Response-Trait in einem Controller oder einer gemeinsamen Basisklasse:

```php
use EFive\ApiResponseViewer\Concerns\HasApiResponses;
use Symfony\Component\HttpFoundation\Response;

class ShowUserController extends Controller
{
    use HasApiResponses;

    public function __invoke(): Response
    {
        return $this->jsonResponse(
            data: ['id' => 42, 'name' => 'Ada'],
            message: 'User loaded',
        );
    }
}
```

Bei `Accept: application/json` erhält der Client den üblichen JSON-Umschlag. Browser erhalten die HTML-Ansicht mit denselben Antwortdaten.

### Erfolgreiche Listenantwort

Geben Sie eine Benutzerseite mit Pagination-Metadaten zurück:

```php
return $this->jsonResponse(
    data: [
        [
            'id' => 'USR-1042',
            'name' => 'Amara Hassan',
            'email' => 'amara.hassan@example.test',
            'department' => 'Product',
            'status' => ['id' => 'active', 'name' => 'Active'],
        ],
        [
            'id' => 'USR-1038',
            'name' => 'Daniel Meyer',
            'email' => 'daniel.meyer@example.test',
            'department' => 'Finance',
            'status' => ['id' => 'active', 'name' => 'Active'],
        ],
    ],
    message: 'Users loaded successfully',
    meta: ['current_page' => 1, 'last_page' => 3, 'per_page' => 2, 'total' => 5],
);
```

Mit `Accept: text/html` zeigt der Browser die Zeilen, verschachtelte Statusobjekte und Pagination-Metadaten an:

![Erfolgreiche paginierte API-Antwort in der deutschen HTML-Ansicht](docs/images/success-de.png)

### Validierungsfehler

Verwenden Sie `failedJsonResponse()` für einen Validierungsfehler. HTTP-Status und Feldfehler erscheinen in der HTML-Ansicht; JSON-Clients erhalten weiterhin JSON:

```php
return $this->failedJsonResponse(
    message: 'The submitted form has errors.',
    errors: [
        'email' => ['The email address is already associated with another account.'],
        'name' => ['The name field is required.'],
    ],
    status: 422,
);
```

![Validierungsfehler mit HTTP 422 in der deutschen HTML-Ansicht](docs/images/error-de.png)

## Antwort-Helper

Das Trait `HasApiResponses` stellt folgende Methoden bereit:

| Methode | Zweck |
| --- | --- |
| `jsonResponse()` | Standardantwort bei Erfolg |
| `createdJsonResponse()` | Erfolgsantwort, standardmäßig mit HTTP 201 |
| `failedJsonResponse()` | Fehlerantwort mit Nachricht und optionalen Feldfehlern |
| `listJsonResponse()` | Antwort mit Pagination-Metadaten |

Die Methoden geben `Symfony\Component\HttpFoundation\Response` zurück, da die Aushandlung JSON oder HTML liefern kann. Oberste `null`-Werte und leere Arrays werden aus dem Antwort-Umschlag entfernt.

`listJsonResponse()` erwartet einen `Illuminate\Pagination\LengthAwarePaginator`:

```php
return $this->listJsonResponse(
    paginator: $users,
    data: UserResource::collection($users),
    message: 'Users loaded',
);
```

## Fehlerantworten

Verwenden Sie `ApiResponseException` für erwartete Fehler, die dieselbe JSON/HTML-Aushandlung verwenden sollen:

```php
use EFive\ApiResponseViewer\Exceptions\ApiResponseException;

throw new ApiResponseException(
    message: 'User was not found',
    status: 404,
    errors: ['user_id' => ['Unknown user']],
);
```

Laravel meldet diese Exception nicht. Verwenden Sie sie für erwartete Domänenfehler; unerwartete Fehler sollten weiterhin die üblichen Exception-Typen Ihrer Anwendung verwenden.

## Sicherheitshinweis

Die HTML-Seite zeigt Endpunktdaten im anfragenden Browser an. Sie umgeht weder Authentifizierung noch Autorisierung. Häufige Felder wie `password`, `token`, `api_key` und `authorization` werden standardmäßig sowohl in Tabellen als auch im Roh-JSON ausgeblendet. Passen Sie `redact_keys` an Ihre Daten an und deaktivieren Sie die HTML-Ausgabe, wenn Browserdarstellungen nicht gewünscht sind. Die Ausblendung dient der Darstellung; geben Sie keine vertraulichen Daten über Endpunkte zurück.

## Konfiguration und Anpassung der View

Veröffentlichen Sie die Konfiguration, um die HTML-Ausgabe zu deaktivieren:

```bash
php artisan vendor:publish --tag=api-response-viewer-config
```

Oder setzen Sie die Umgebungsvariable:

```dotenv
API_RESPONSE_VIEWER_ENABLED=false
```

Die Ansicht verwendet die Laravel-Anwendungssprache, sofern sie unterstützt wird (`en`, `fa`, `de` oder `ru`). Persisch wird von rechts nach links dargestellt. Mit `API_RESPONSE_VIEWER_LOCALE=de` oder der Konfigurationsoption `locale` können Sie die Sprache überschreiben. Nicht unterstützte Sprachen verwenden `fallback_locale` (standardmäßig Englisch). Übersetzungen lassen sich mit `php artisan vendor:publish --tag=api-response-viewer-lang` veröffentlichen und anpassen.

Datenschutz und Anzeigelimits konfigurieren Sie in der veröffentlichten Datei `config/api-response-viewer.php`:

```php
'redact_keys' => ['password', 'token', 'api_key'],
'redact_value' => '[REDACTED]',
'max_rows' => 100,
'max_depth' => 6,
```

`redact_keys` vergleicht Schlüssel ohne Beachtung der Groß-/Kleinschreibung und unterstützt camelCase. Das Zeilenlimit gilt je Ebene für Zeilen, Objektfelder und skalare Listen; das Tiefenlimit gilt für verschachtelte Tabellen. Mit `0` lässt sich das jeweilige Limit deaktivieren. Die Roh-JSON-Ansicht behält die vollständige Struktur bei, redigiert aber konfigurierte Werte. Die Limits kürzen daher nur die Tabellenansicht. Ausgeblendete oder gekürzte Inhalte werden gekennzeichnet.

Zum Anpassen des HTML veröffentlichen Sie die Paket-View:

```bash
php artisan vendor:publish --tag=api-response-viewer-views
```

Bearbeiten Sie anschließend `resources/views/vendor/api-response-viewer/response.blade.php`.

Wenn Sie die Antwortformatierung selbst verwalten, können Sie direkt `HtmlTableResponse::shouldRenderHtmlTable($request)` und `HtmlTableResponse::make($payload, $status, request: $request)` verwenden.

## Tests

Installieren Sie die Entwicklungsabhängigkeiten und starten Sie die PHPUnit-Tests:

```bash
composer install
composer test
```

CI prüft Laravel 10 bis 13 mit den jeweils passenden Testbench-Versionen sowie PHP 8.3, 8.4 und 8.5 unter Laravel 13.



## 💖 Förderung und Unterstützung

Wenn Ihnen dieses Paket bei der Entwicklung von Laravel-APIs hilft, unterstützen Sie bitte seine laufende Pflege und Weiterentwicklung:

- 👤 **Autor**: [Erfan Vahabpour](https://erfanvahabpour.ir/)
- 📧 **E-Mail**: [info@efive.net](mailto:info@efive.net)
- 🌐 **Website**: [efive.net](https://efive.net/)
- ☕ **Spenden**: [Aqayepardakht (آقای پرداخت)](https://aqayepardakht.ir/efive)

---

## 📄 Lizenz und Haftungsausschluss

- **Lizenz**: Veröffentlicht unter der [BSD 4-Clause License](LICENSE.md).
- **Haftungsausschluss**: Dieses Projekt ist ein unabhängiges Community-Paket für Laravel. Es ist nicht offiziell mit dem Laravel-Projekt verbunden, wird nicht von Laravel gepflegt und nicht vom Laravel-Projekt unterstützt oder empfohlen.
