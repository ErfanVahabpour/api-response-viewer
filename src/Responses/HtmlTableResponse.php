<?php

namespace EFive\ApiResponseViewer\Responses;

use Illuminate\Http\Request;
use Illuminate\Http\Response as IlluminateResponse;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Builds an HTML representation of a JSON-style API response.
 */
class HtmlTableResponse
{
    private const SUPPORTED_LOCALES = ['en', 'fa', 'de', 'ru'];

    public static function wantsJson(?Request $request = null): bool
    {
        $request ??= app()->bound('request') ? app('request') : null;

        return $request?->prefers(['text/html', 'application/json']) === 'application/json';
    }

    public static function shouldRenderHtmlTable(?Request $request = null): bool
    {
        return (bool) config('api-response-viewer.enabled', true)
            && ! static::wantsJson($request);
    }

    /** Kept as a convenient, explicit content-negotiation check. */
    public static function isJsonAcceptMissing(?Request $request = null): bool
    {
        return ! static::wantsJson($request);
    }

    public static function make(
        array $payload = [],
        int $status = SymfonyResponse::HTTP_OK,
        array $headers = [],
        ?Cookie $cookie = null,
        ?Request $request = null,
    ): IlluminateResponse {
        $response = new IlluminateResponse(
            static::render($payload, $status, $request),
            $status,
            $headers,
        );

        $response->headers->set('Content-Type', 'text/html; charset=UTF-8');

        $response->setVary('Accept', false);

        if ($cookie !== null) {
            $response->headers->setCookie($cookie);
        }

        return $response;
    }

    public static function render(
        array $payload = [],
        int $status = SymfonyResponse::HTTP_OK,
        ?Request $request = null,
    ): string {
        $locale = static::resolveLocale();
        $ui = static::ui($locale);
        $normalizationJson = json_encode(
            $payload,
            JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR,
        );
        $normalized = json_decode($normalizationJson ?: '[]', true);
        $normalized = is_array($normalized) ? $normalized : [];
        $hasRedactions = false;
        $configuredKeys = config('api-response-viewer.redact_keys', []);
        $redactKeys = array_map(
            static fn ($key): string => static::normalizeKey((string) $key),
            is_array($configuredKeys) ? $configuredKeys : [],
        );
        $normalized = static::redactValues(
            $normalized,
            $hasRedactions,
            $redactKeys,
            (string) config('api-response-viewer.redact_value', '[REDACTED]'),
        );

        $jsonRaw = json_encode(
            $normalized,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE,
        ) ?: '{}';

        $isSuccess = (bool) ($normalized['success'] ?? ($status >= 200 && $status < 400));
        $message = $normalized['message'] ?? null;
        $request ??= app()->bound('request') ? app('request') : null;

        $viewData = [
            'status' => $status,
            'statusText' => $isSuccess ? $ui['success'] : $ui['error'],
            'statusClass' => $isSuccess ? 'status-success' : 'status-danger',
            'isSuccess' => $isSuccess,
            'message' => is_scalar($message) ? (string) $message : null,
            'reqMethod' => $request?->method() ?? 'GET',
            'reqPath' => $request ? '/' . ltrim((string) $request->path(), '/') : '/',
            'sections' => static::buildSections($normalized, $locale),
            'jsonRaw' => $jsonRaw,
            'hasRedactions' => $hasRedactions,
            'locale' => $locale,
            'direction' => $locale === 'fa' ? 'rtl' : 'ltr',
            'ui' => $ui,
        ];

        return view(config('api-response-viewer.view', 'api-response-viewer::response'), $viewData)->render();
    }

    public static function buildSections(array $normalized, ?string $locale = null): array
    {
        $locale ??= static::resolveLocale();
        $sections = [];
        $hasData = array_key_exists('data', $normalized);

        if ($hasData) {
            $data = $normalized['data'];
            $badge = is_array($data) && array_is_list($data)
                ? static::translate(count($data) === 1 ? 'item_one' : 'item_many', $locale, ['count' => count($data)])
                : null;

            $sections[] = [
                'title' => static::translate('response_data', $locale),
                'badge' => $badge,
                'titleClass' => '',
                'content' => static::renderDataAsTable($data, 1, $locale),
            ];
        }

        $errors = $normalized['errors'] ?? null;
        if ($errors !== null && $errors !== [] && $errors !== '') {
            $sections[] = [
                'title' => static::translate('errors', $locale),
                'badge' => null,
                'titleClass' => 'text-danger',
                'content' => static::renderDataAsTable($errors, 1, $locale),
            ];
        }

        $meta = $normalized['meta'] ?? null;
        if ($meta !== null && $meta !== [] && $meta !== '') {
            $sections[] = [
                'title' => static::translate('metadata', $locale),
                'badge' => null,
                'titleClass' => '',
                'content' => static::renderDataAsTable($meta, 1, $locale),
            ];
        }

        if (! $hasData && ($errors === null || $errors === [] || $errors === '')) {
            $sections[] = [
                'title' => static::translate('payload', $locale),
                'badge' => null,
                'titleClass' => '',
                'content' => static::renderDataAsTable($normalized, 1, $locale),
            ];
        }

        return $sections;
    }

    public static function renderDataAsTable(mixed $items, int $depth = 1, ?string $locale = null): string
    {
        $locale ??= static::resolveLocale();

        $maxDepth = max(0, (int) config('api-response-viewer.max_depth', 6));
        if ($maxDepth > 0 && $depth > $maxDepth) {
            return '<div class="truncation-notice">'
                . static::escape(static::translate('depth_truncated', $locale, ['limit' => $maxDepth]))
                . '</div>';
        }

        if ($items === null || $items === []) {
            return '<div class="empty-state">' . static::escape(static::translate('empty_state', $locale)) . '</div>';
        }

        if (! is_array($items)) {
            return '<div class="scalar-data-card">' . static::renderCellHtml($items, $depth, $locale) . '</div>';
        }

        $totalItems = count($items);
        $maxRows = max(0, (int) config('api-response-viewer.max_rows', 100));
        $visibleItems = $maxRows > 0 ? array_slice($items, 0, $maxRows, true) : $items;
        $isListOfArrays = array_is_list($items)
            && count(array_filter($visibleItems, 'is_array')) === count($visibleItems);

        if ($isListOfArrays) {
            $headers = [];
            foreach ($visibleItems as $row) {
                foreach (array_keys($row) as $key) {
                    if (! in_array($key, $headers, true)) {
                        $headers[] = $key;
                    }
                }
            }

            $html = '<div class="table-responsive"><table class="data-table"><thead><tr>';
            $html .= '<th class="col-index">#</th>';

            foreach ($headers as $header) {
                $html .= '<th>' . static::escape((string) $header) . '</th>';
            }

            $html .= '</tr></thead><tbody>';
            foreach ($visibleItems as $index => $row) {
                $html .= '<tr><td class="col-index">' . ($index + 1) . '</td>';

                foreach ($headers as $header) {
                    $value = array_key_exists($header, $row) ? $row[$header] : null;
                    $html .= '<td>' . static::renderCellHtml($value, $depth, $locale) . '</td>';
                }

                $html .= '</tr>';
            }

            $html .= '</tbody></table></div>';
        } else {
            $html = '<div class="table-responsive"><table class="data-table kv-table">';
            $html .= '<thead><tr><th style="width: 220px;">' . static::escape(static::translate('key', $locale))
                . '</th><th>' . static::escape(static::translate('value', $locale)) . '</th></tr></thead><tbody>';

            foreach ($visibleItems as $key => $value) {
                $html .= '<tr><td class="kv-key"><strong>' . static::escape((string) $key) . '</strong></td>';
                $html .= '<td>' . static::renderCellHtml($value, $depth, $locale) . '</td></tr>';
            }

            $html .= '</tbody></table></div>';
        }

        if ($maxRows > 0 && $totalItems > $maxRows) {
            $noticeKey = $isListOfArrays ? 'rows_truncated' : 'fields_truncated';
            $html .= '<div class="truncation-notice">'
                . static::escape(static::translate($noticeKey, $locale, [
                    'shown' => count($visibleItems),
                    'total' => $totalItems,
                ]))
                . '</div>';
        }

        if ($depth <= 1) {
            return $html;
        }

        $open = $depth <= 3 ? ' open' : '';
        $type = static::translate(
            $isListOfArrays ? 'table_items' : 'object_fields',
            $locale,
            ['count' => count($items)],
        );

        return '<details class="nested-details"' . $open . ' data-depth="' . $depth . '">'
            . '<summary class="nested-summary"><span>' . static::escape($type) . '</span></summary>'
            . '<div class="nested-content">' . $html . '</div></details>';
    }

    public static function renderCellHtml(mixed $value, int $depth = 1, ?string $locale = null): string
    {
        $locale ??= static::resolveLocale();

        if ($value === null) {
            return '<span class="val-null">null</span>';
        }

        if (is_bool($value)) {
            return $value
                ? '<span class="badge badge-success">true</span>'
                : '<span class="badge badge-danger">false</span>';
        }

        if (is_int($value) || is_float($value)) {
            return '<span class="val-num">' . static::escape((string) $value) . '</span>';
        }

        if (is_string($value)) {
            $parts = parse_url($value);
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));

            if (filter_var($value, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true)) {
                $url = static::escape($value);

                return '<a href="' . $url . '" target="_blank" rel="noopener noreferrer" class="val-link">'
                    . $url . '</a>';
            }

            return nl2br(static::escape($value));
        }

        if (is_array($value)) {
            if ($value === []) {
                return '<span class="val-empty">[]</span>';
            }

            $totalItems = count($value);
            $maxRows = max(0, (int) config('api-response-viewer.max_rows', 100));
            $visibleValues = $maxRows > 0 ? array_slice($value, 0, $maxRows) : $value;
            $isScalarList = array_is_list($value)
                && count(array_filter($visibleValues, static fn ($item) => is_array($item) || is_object($item))) === 0;

            if ($isScalarList) {
                $maxDepth = max(0, (int) config('api-response-viewer.max_depth', 6));
                if ($maxDepth > 0 && $depth + 1 > $maxDepth) {
                    return '<div class="truncation-notice">'
                        . static::escape(static::translate('depth_truncated', $locale, ['limit' => $maxDepth]))
                        . '</div>';
                }

                $badges = array_map(
                    static fn ($item) => '<span class="badge badge-subtle">' . static::escape(static::scalarText($item)) . '</span>',
                    $visibleValues,
                );
                $html = '<div class="badge-list">' . implode(' ', $badges) . '</div>';

                if ($maxRows > 0 && $totalItems > $maxRows) {
                    $html .= '<div class="truncation-notice">'
                        . static::escape(static::translate('values_truncated', $locale, [
                            'shown' => count($visibleValues),
                            'total' => $totalItems,
                        ]))
                        . '</div>';
                }

                return $html;
            }

            return static::renderDataAsTable($value, $depth + 1, $locale);
        }

        return static::escape(static::scalarText($value));
    }

    private static function scalarText(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function redactValues(
        array $values,
        bool &$hasRedactions,
        array $redactKeys,
        string $placeholder,
    ): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && in_array(static::normalizeKey($key), $redactKeys, true)) {
                $values[$key] = $placeholder;
                $hasRedactions = true;
                continue;
            }

            if (is_array($value)) {
                $values[$key] = static::redactValues($value, $hasRedactions, $redactKeys, $placeholder);
            }
        }

        return $values;
    }

    private static function normalizeKey(string $key): string
    {
        $key = str_replace('-', '_', $key);
        $key = preg_replace('/([A-Z]+)([A-Z][a-z])/', '$1_$2', $key) ?? $key;
        $key = preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $key) ?? $key;

        return strtolower($key);
    }

    private static function resolveLocale(): string
    {
        $locale = config('api-response-viewer.locale') ?: app()->getLocale();
        $locale = strtolower(explode('-', str_replace('_', '-', (string) $locale))[0]);

        if (in_array($locale, self::SUPPORTED_LOCALES, true)) {
            return $locale;
        }

        $fallback = strtolower((string) config('api-response-viewer.fallback_locale', 'en'));

        return in_array($fallback, self::SUPPORTED_LOCALES, true) ? $fallback : 'en';
    }

    private static function translate(string $key, string $locale, array $replace = []): string
    {
        return (string) trans('api-response-viewer::messages.' . $key, $replace, $locale);
    }

    private static function ui(string $locale): array
    {
        $keys = [
            'page_title',
            'success',
            'error',
            'filter_placeholder',
            'filter_aria_label',
            'collapse_all',
            'expand_all',
            'show_json',
            'hide_json',
            'light_theme',
            'dark_theme',
            'theme_auto',
            'theme_change',
            'toggle_nested',
            'raw_json',
            'raw_json_payload',
            'copy_json',
            'copied',
            'redacted_notice',
        ];

        $ui = [];
        foreach ($keys as $key) {
            $ui[$key] = static::translate($key, $locale);
        }

        return $ui;
    }
}
