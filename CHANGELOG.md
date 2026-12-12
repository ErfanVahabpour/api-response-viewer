# Changelog

Notable changes to this package are documented here.

## [Unreleased]

## [0.1.0] - 2026-12-12

- Publish the first public pre-1.0 release.

- Support Laravel 10 through 13 with a matching Testbench and PHPUnit CI matrix.
- Negotiate weighted and wildcard `Accept` headers using Laravel's content negotiation.
- Always send an HTML content type for rendered HTML, while retaining caller headers, cookies, and error statuses.
- Redact configurable sensitive keys in both the table and raw JSON view.
- Limit rendered rows and nesting depth, with localized notices when output is redacted or truncated.
- Add Laravel 12 response negotiation between JSON and browser-friendly HTML.
- Add response helpers and an exception for negotiated JSON/HTML output.
- Add English, Persian, German, and Russian documentation.
- Localize the HTML viewer in English, Persian, German, and Russian, including RTL layout for Persian.
- Add PHPUnit coverage and a GitHub Actions test workflow.
