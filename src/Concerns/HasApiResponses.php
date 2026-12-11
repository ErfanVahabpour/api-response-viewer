<?php

namespace EFive\ApiResponseViewer\Concerns;

use EFive\ApiResponseViewer\Responses\HtmlTableResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds consistent JSON envelopes with automatic HTML rendering for browsers.
 *
 * Add this trait to a controller or a shared response class. Methods return a
 * Symfony Response because the negotiated result may be JSON or HTML.
 */
trait HasApiResponses
{
    protected function jsonResponse(
        mixed $data = [],
        ?string $message = null,
        array $meta = [],
        int $status = Response::HTTP_OK,
        array $headers = [],
        ?Cookie $cookie = null,
    ): Response {
        return $this->makeApiResponse([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => $meta,
        ], $status, $headers, $cookie);
    }

    protected function createdJsonResponse(
        mixed $data = [],
        ?string $message = null,
        array $meta = [],
        int $status = Response::HTTP_CREATED,
        array $headers = [],
        ?Cookie $cookie = null,
    ): Response {
        return $this->jsonResponse($data, $message, $meta, $status, $headers, $cookie);
    }

    protected function failedJsonResponse(
        string $message,
        ?array $errors = null,
        int $status = Response::HTTP_BAD_REQUEST,
        array $headers = [],
        ?Cookie $cookie = null,
    ): Response {
        return $this->makeApiResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $status, $headers, $cookie);
    }

    protected function listJsonResponse(
        LengthAwarePaginator $paginator,
        mixed $data = null,
        ?string $message = null,
        array $meta = [],
        int $status = Response::HTTP_OK,
        array $headers = [],
        ?Cookie $cookie = null,
    ): Response {
        $paginationMeta = [
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'has_more_pages' => $paginator->hasMorePages(),
            'is_first_page' => $paginator->onFirstPage(),
            'is_last_page' => $paginator->onLastPage(),
        ];

        return $this->jsonResponse(
            $data,
            $message,
            array_merge($paginationMeta, $meta),
            $status,
            $headers,
            $cookie,
        );
    }

    private function makeApiResponse(
        array $payload,
        int $status,
        array $headers,
        ?Cookie $cookie,
    ): Response {
        $payload = array_filter($payload, static fn ($value) => $value !== null && $value !== []);
        $request = request();

        if (HtmlTableResponse::shouldRenderHtmlTable($request)) {
            return HtmlTableResponse::make($payload, $status, $headers, $cookie, $request);
        }

        $response = response()->json($payload, $status, $headers);
        $response->setVary('Accept', false);

        if ($cookie !== null) {
            $response->headers->setCookie($cookie);
        }

        return $response;
    }
}
