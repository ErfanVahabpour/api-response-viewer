<?php

namespace EFive\ApiResponseViewer\Tests\Feature;

use EFive\ApiResponseViewer\Responses\HtmlTableResponse;
use EFive\ApiResponseViewer\Tests\TestCase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

class HtmlTableResponseTest extends TestCase
{
    public function test_html_accept_renders_a_table_with_nested_values_and_metadata(): void
    {
        $request = Request::create('/api/users', 'GET', server: ['HTTP_ACCEPT' => 'text/html']);
        $response = HtmlTableResponse::make([
            'success' => true,
            'data' => [[
                'id' => 7,
                'name' => 'Avery',
                'profile' => ['department' => 'Engineering'],
            ]],
            'meta' => ['total' => 1],
        ], request: $request);

        $content = $response->getContent();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('text/html; charset=UTF-8', $response->headers->get('Content-Type'));
        $this->assertSame('Accept', $response->headers->get('Vary'));
        $this->assertStringContainsString('Response Data', $content);
        $this->assertStringContainsString('Avery', $content);
        $this->assertStringContainsString('Engineering', $content);
        $this->assertStringContainsString('Metadata', $content);
        $this->assertStringContainsString('nested-details', $content);
        $this->assertStringContainsString('Raw JSON payload', $content);
        $this->assertStringContainsString('id="tableFilter"', $content);
        $this->assertStringContainsString('id="nestedToggleBtn"', $content);
        $this->assertStringContainsString('id="themeBtn"', $content);
        $this->assertStringContainsString('id="jsonToggle"', $content);
        $this->assertStringContainsString('id="copyJsonButton"', $content);
        $this->assertStringNotContainsString('fonts.googleapis.com', $content);
    }

    public function test_json_accept_does_not_select_the_html_view(): void
    {
        $request = Request::create('/api/users', 'GET', server: ['HTTP_ACCEPT' => 'application/json']);

        $this->assertTrue(HtmlTableResponse::wantsJson($request));
        $this->assertFalse(HtmlTableResponse::shouldRenderHtmlTable($request));
    }

    public function test_content_negotiation_uses_weighted_preferences_and_wildcards(): void
    {
        $cases = [
            ['*/*', true],
            ['text/html, application/json;q=0.5', true],
            ['application/json;q=0, text/html;q=1', true],
            ['application/json;q=0.9, text/html;q=0.2', false],
            ['application/problem+json, text/html;q=0.5', false],
            ['application/vnd.api+json;q=0.8, text/html;q=0.5', false],
            ['application/*', false],
        ];

        foreach ($cases as [$accept, $rendersHtml]) {
            $request = Request::create('/api/users', 'GET', server: ['HTTP_ACCEPT' => $accept]);

            $this->assertSame($rendersHtml, HtmlTableResponse::shouldRenderHtmlTable($request), $accept);
            $this->assertSame(! $rendersHtml, HtmlTableResponse::wantsJson($request), $accept);
        }
    }

    public function test_html_response_overrides_content_type_and_preserves_headers_cookie_and_error_status(): void
    {
        $request = Request::create('/api/users', 'GET', server: ['HTTP_ACCEPT' => 'text/html']);
        $cookie = Cookie::create('viewer_session', 'cookie-value');

        $response = HtmlTableResponse::make(
            ['success' => false, 'message' => 'Invalid input', 'errors' => ['name' => ['Required']]],
            422,
            ['Content-Type' => 'application/json', 'X-Request-ID' => 'trace-123'],
            $cookie,
            $request,
        );

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('text/html; charset=UTF-8', $response->headers->get('Content-Type'));
        $this->assertSame('trace-123', $response->headers->get('X-Request-ID'));
        $this->assertSame('Accept', $response->headers->get('Vary'));
        $this->assertSame('cookie-value', $response->headers->getCookies()[0]->getValue());
        $this->assertStringContainsString('422 ERROR', $response->getContent());
        $this->assertStringContainsString('Invalid input', $response->getContent());
    }

    public function test_missing_accept_header_selects_the_html_view(): void
    {
        $request = Request::create('/api/users');

        $this->assertFalse(HtmlTableResponse::wantsJson($request));
        $this->assertTrue(HtmlTableResponse::shouldRenderHtmlTable($request));
    }

    public function test_html_output_escapes_payload_values(): void
    {
        $request = Request::create('/api/users', 'GET', server: ['HTTP_ACCEPT' => 'text/html']);
        $response = HtmlTableResponse::make([
            'data' => ['name' => '<script>alert(1)</script>'],
        ], request: $request);

        $content = $response->getContent();

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $content);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $content);
    }

    public function test_sensitive_values_are_redacted_recursively_in_tables_and_raw_json(): void
    {
        config([
            'api-response-viewer.redact_keys' => ['password', 'private_code', 'api_key'],
            'api-response-viewer.redact_value' => '[MASKED]',
        ]);
        $request = Request::create('/api/users', 'GET', server: ['HTTP_ACCEPT' => 'text/html']);

        $content = HtmlTableResponse::make([
            'data' => [[
                'username' => 'visible-user',
                'password' => 'password-live-991',
                'apiKey' => 'api-live-993',
                'profile' => ['privateCode' => 'code-live-992'],
            ]],
        ], request: $request)->getContent();

        $this->assertStringContainsString('Sensitive values are hidden', $content);
        $this->assertStringContainsString('[MASKED]', $content);
        $this->assertStringContainsString('visible-user', $content);
        $this->assertStringNotContainsString('password-live-991', $content);
        $this->assertStringNotContainsString('api-live-993', $content);
        $this->assertStringNotContainsString('code-live-992', $content);
        $this->assertStringContainsString('&quot;password&quot;: &quot;[MASKED]&quot;', $content);
    }

    public function test_row_and_depth_limits_are_visible_while_raw_json_keeps_full_redacted_structure(): void
    {
        config([
            'api-response-viewer.max_rows' => 2,
            'api-response-viewer.max_depth' => 2,
            'api-response-viewer.redact_keys' => ['password'],
        ]);
        $request = Request::create('/api/users', 'GET', server: ['HTTP_ACCEPT' => 'text/html']);

        $content = HtmlTableResponse::make([
            'data' => [
                ['name' => 'ROW-ONE'],
                ['name' => 'ROW-TWO', 'details' => ['deep' => ['value' => 'DEPTH-HIDDEN']]],
                ['name' => 'ROW-THREE', 'password' => 'still-redacted'],
            ],
        ], request: $request)->getContent();
        $tableOutput = substr($content, 0, (int) strpos($content, '<div id="jsonViewer"'));

        $this->assertStringContainsString('Showing 2 of 3 rows', $tableOutput);
        $this->assertStringContainsString('ROW-ONE', $tableOutput);
        $this->assertStringContainsString('ROW-TWO', $tableOutput);
        $this->assertStringNotContainsString('ROW-THREE', $tableOutput);
        $this->assertStringContainsString('Nested data beyond the configured depth limit', $tableOutput);
        $this->assertStringNotContainsString('DEPTH-HIDDEN', $tableOutput);
        $this->assertStringContainsString('ROW-THREE', $content);
        $this->assertStringContainsString('[REDACTED]', $content);
        $this->assertStringNotContainsString('still-redacted', $content);
    }

    public function test_row_limit_also_caps_object_fields_and_scalar_lists(): void
    {
        config(['api-response-viewer.max_rows' => 2]);
        $request = Request::create('/api/users', 'GET', server: ['HTTP_ACCEPT' => 'text/html']);

        $content = HtmlTableResponse::make([
            'data' => [
                'name' => 'VISIBLE-NAME',
                'tags' => ['TAG-ONE', 'TAG-TWO', 'TAG-THREE'],
                'omitted_field' => 'FIELD-HIDDEN',
            ],
        ], request: $request)->getContent();
        $tableOutput = substr($content, 0, (int) strpos($content, '<div id="jsonViewer"'));

        $this->assertStringContainsString('Showing 2 of 3 fields', $tableOutput);
        $this->assertStringContainsString('Showing 2 of 3 values', $tableOutput);
        $this->assertStringContainsString('VISIBLE-NAME', $tableOutput);
        $this->assertStringContainsString('TAG-ONE', $tableOutput);
        $this->assertStringContainsString('TAG-TWO', $tableOutput);
        $this->assertStringNotContainsString('TAG-THREE', $tableOutput);
        $this->assertStringNotContainsString('FIELD-HIDDEN', $tableOutput);
        $this->assertStringContainsString('TAG-THREE', $content);
        $this->assertStringContainsString('FIELD-HIDDEN', $content);
    }

    public function test_html_rendering_can_be_disabled(): void
    {
        config(['api-response-viewer.enabled' => false]);
        $request = Request::create('/api/users', 'GET', server: ['HTTP_ACCEPT' => 'text/html']);

        $this->assertFalse(HtmlTableResponse::shouldRenderHtmlTable($request));
    }

    public function test_view_uses_supported_locales_and_rtl_for_persian(): void
    {
        $locales = [
            'en' => ['Response Data', 'ltr'],
            'fa' => ['داده‌های پاسخ', 'rtl'],
            'de' => ['Antwortdaten', 'ltr'],
            'ru' => ['Данные ответа', 'ltr'],
        ];

        foreach ($locales as $locale => [$sectionTitle, $direction]) {
            config(['api-response-viewer.locale' => null, 'app.locale' => $locale]);
            $request = Request::create('/api/users', 'GET', server: ['HTTP_ACCEPT' => 'text/html']);
            $response = HtmlTableResponse::make(['data' => []], request: $request);
            $content = $response->getContent();

            $this->assertStringContainsString('<html lang="' . $locale . '" dir="' . $direction . '">', $content);
            $this->assertStringContainsString($sectionTitle, $content);
        }
    }

    public function test_package_locale_overrides_the_application_locale(): void
    {
        config(['app.locale' => 'en', 'api-response-viewer.locale' => 'fa']);
        $request = Request::create('/api/users', 'GET', server: ['HTTP_ACCEPT' => 'text/html']);

        $content = HtmlTableResponse::make(['data' => []], request: $request)->getContent();

        $this->assertStringContainsString('<html lang="fa" dir="rtl">', $content);
        $this->assertStringContainsString('نمایش JSON', $content);
        $this->assertStringContainsString('فیلتر ردیف‌ها…', $content);
    }

    public function test_unsupported_locale_uses_the_configured_fallback(): void
    {
        config([
            'app.locale' => 'es',
            'api-response-viewer.locale' => null,
            'api-response-viewer.fallback_locale' => 'de',
        ]);
        $request = Request::create('/api/users', 'GET', server: ['HTTP_ACCEPT' => 'text/html']);

        $content = HtmlTableResponse::make(['data' => []], request: $request)->getContent();

        $this->assertStringContainsString('<html lang="de" dir="ltr">', $content);
        $this->assertStringContainsString('Antwortdaten', $content);
    }
}
