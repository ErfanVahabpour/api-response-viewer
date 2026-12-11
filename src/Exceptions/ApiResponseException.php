<?php

namespace EFive\ApiResponseViewer\Exceptions;

use EFive\ApiResponseViewer\Responses\HtmlTableResponse;
use RuntimeException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An anticipated API error that renders as JSON or as the HTML response view.
 */
class ApiResponseException extends RuntimeException
{
    public function __construct(
        string $message,
        protected int $status = Response::HTTP_BAD_REQUEST,
        protected ?array $errors = null,
    ) {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return $this->status;
    }

    public function getErrors(): ?array
    {
        return $this->errors;
    }

    public function report(): false
    {
        return false;
    }

    public function render(Request $request): Response
    {
        $payload = array_filter([
            'success' => false,
            'message' => $this->getMessage(),
            'errors' => $this->errors,
        ], static fn ($value) => $value !== null && $value !== []);

        if (HtmlTableResponse::shouldRenderHtmlTable($request)) {
            return HtmlTableResponse::make($payload, $this->status, request: $request);
        }

        $response = response()->json($payload, $this->status);
        $response->setVary('Accept', false);

        return $response;
    }
}
