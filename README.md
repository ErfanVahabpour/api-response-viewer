<div align="center">

# API Response Viewer

**A lightweight Laravel package that displays API responses as readable HTML for browsers while preserving JSON for API clients.**

[![CI](https://github.com/ErfanVahabpour/api-response-viewer/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/ErfanVahabpour/api-response-viewer/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777bb4?logo=php)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-10--13.x-FF2D20?logo=laravel)](https://laravel.com/)
[![License](https://img.shields.io/badge/license-BSD--4--Clause-green.svg)](LICENSE.md)

🌐 **Documentation:** **English** · [فارسی](README.fa.md) · [Deutsch](README.de.md) · [Русский](README.ru.md)

</div>

---

## Contents

- [Project status](#project-status)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Content negotiation](#content-negotiation)
- [Quick start](#quick-start)
- [Response helpers](#response-helpers)
- [Exception responses](#exception-responses)
- [Security note](#security-note)
- [Configuration and view customization](#configuration-and-view-customization)
- [Testing](#testing)
- [Funding & Support](#-funding--support)
- [License & Disclaimer](#-license--disclaimer)

## Project status

The first public pre-1.0 release is available as `0.1.0`. The package remains in active development, and its public API may change before version 1.0.

## Features

- Returns JSON when the request prefers JSON; otherwise renders a browser-friendly HTML response.
- Displays response data, errors, metadata, nested objects, and scalar values.
- Includes row filtering, collapsible nested sections, raw JSON copying, and an automatic/light/dark theme selector.
- Redacts configurable secret fields in both the tables and raw JSON view.
- Limits rendered rows and nesting depth, with a notice when content is hidden.
- Registers its Laravel service provider through Composer package discovery.
- Adds no external CSS or JavaScript dependencies.

## Requirements

| Requirement | Supported version |
| --- | --- |
| PHP | 8.3 or later |
| Laravel | 10.x–13.x |

## Installation

Install the package with Composer:

```bash
composer require erfanvahabpour/api-response-viewer
```

Laravel discovers the service provider automatically.

## Content negotiation

The package checks Laravel's preferred media type from the request's `Accept` header.

| Request `Accept` header | Response |
| --- | --- |
| `application/json` or another preferred `+json` media type | JSON |
| `text/html` | HTML |
| Missing, wildcard, or another non-JSON preferred type | HTML |
| Response helpers with `API_RESPONSE_VIEWER_ENABLED=false` | JSON |

Both JSON and HTML responses include `Vary: Accept`. The HTML view does not change the response status code.

## Quick start

Add the response trait to a controller or a shared base class:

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

A request with `Accept: application/json` receives the usual JSON envelope. A browser request receives the HTML view with the same response data.

### Successful list response

Return a page of users with pagination metadata:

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

With `Accept: text/html`, the browser displays the rows, nested status objects, and pagination metadata:

![Successful paginated API response in the English HTML viewer](docs/images/success-en.png)

### Validation error

Use `failedJsonResponse()` for a validation failure. The HTTP status and field errors appear in the HTML response while JSON clients continue to receive JSON:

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

![Validation error response with HTTP 422 in the English HTML viewer](docs/images/error-en.png)

## Response helpers

`HasApiResponses` provides:

| Method | Use |
| --- | --- |
| `jsonResponse()` | Standard successful response |
| `createdJsonResponse()` | Successful response with HTTP 201 by default |
| `failedJsonResponse()` | Error response with a message and optional field errors |
| `listJsonResponse()` | Paginated response with pagination metadata |

The helpers return `Symfony\Component\HttpFoundation\Response`, since content negotiation can produce either JSON or HTML. Top-level `null` values and empty arrays are omitted from the response envelope.

`listJsonResponse()` accepts an `Illuminate\Pagination\LengthAwarePaginator`:

```php
return $this->listJsonResponse(
    paginator: $users,
    data: UserResource::collection($users),
    message: 'Users loaded',
);
```

## Exception responses

Use `ApiResponseException` for anticipated errors that should use the same JSON/HTML negotiation:

```php
use EFive\ApiResponseViewer\Exceptions\ApiResponseException;

throw new ApiResponseException(
    message: 'User was not found',
    status: 404,
    errors: ['user_id' => ['Unknown user']],
);
```

This exception is not reported by Laravel. Reserve it for expected domain errors; use your application's normal exception types for unexpected failures.

## Security note

The HTML page displays endpoint data to the requesting browser. It does not bypass authentication or authorization. By default, common fields such as `password`, `token`, `api_key`, and `authorization` are redacted in both the table and raw JSON view. Review and configure `redact_keys` for your payloads, and disable HTML rendering when browser output is not wanted. Redaction is a display safeguard; avoid returning secrets from endpoints.

## Configuration and view customization

Publish the configuration file to disable HTML rendering:

```bash
php artisan vendor:publish --tag=api-response-viewer-config
```

Or set the environment variable:

```dotenv
API_RESPONSE_VIEWER_ENABLED=false
```

The viewer follows the Laravel application locale when it is supported (`en`, `fa`, `de`, or `ru`). Persian uses right-to-left layout. Set `API_RESPONSE_VIEWER_LOCALE=de` or the `locale` config option to override it; unsupported locales use `fallback_locale` (English by default). Publish translations for customization with `php artisan vendor:publish --tag=api-response-viewer-lang`.

Configure privacy and rendering limits in the published `config/api-response-viewer.php`:

```php
'redact_keys' => ['password', 'token', 'api_key'],
'redact_value' => '[REDACTED]',
'max_rows' => 100,
'max_depth' => 6,
```

`redact_keys` matches keys case-insensitively and supports camelCase names. The row limit applies to rows, object fields, and scalar lists at each level; the depth limit applies to nested table output. Set either limit to `0` for no limit. The raw JSON view keeps the complete structure, with configured values redacted, so truncation only affects the rendered tables. The viewer displays a notice for redacted or truncated content.

To customize the HTML, publish the package view:

```bash
php artisan vendor:publish --tag=api-response-viewer-views
```

Then edit `resources/views/vendor/api-response-viewer/response.blade.php`.

If you already manage response formatting yourself, use `HtmlTableResponse::shouldRenderHtmlTable($request)` and `HtmlTableResponse::make($payload, $status, request: $request)` directly.

## Testing

Install development dependencies and run the PHPUnit suite:

```bash
composer install
composer test
```

CI exercises Laravel 10, 11, 12, and 13 with their matching Testbench generations, plus PHP 8.3, 8.4, and 8.5 on Laravel 13.



## 💖 Funding & Support

If this package helps you build great Laravel APIs, please consider supporting its ongoing maintenance and development:

- 👤 **Author**: [Erfan Vahabpour](https://erfanvahabpour.ir/)
- 📧 **Email**: [info@efive.net](mailto:info@efive.net)
- 🌐 **Website**: [efive.net](https://efive.net/)
- ☕ **Donate**: [Aqayepardakht (آقای پرداخت)](https://aqayepardakht.ir/efive)

---

## 📄 License & Disclaimer

- **License**: Released under the [BSD 4-Clause License](LICENSE.md).
- **Disclaimer**: This is an independent community package for Laravel. It is not officially affiliated with, maintained by, or endorsed by the Laravel project.
