<?php

namespace EFive\ApiResponseViewer\Tests\Feature;

use EFive\ApiResponseViewer\Exceptions\ApiResponseException;
use EFive\ApiResponseViewer\Tests\TestCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiResponseExceptionTest extends TestCase
{
    public function test_exception_renders_html_error_details_for_browser_requests(): void
    {
        $request = Request::create('/api/users/9', 'GET', server: ['HTTP_ACCEPT' => 'text/html']);
        $exception = new ApiResponseException(
            'User was not found',
            404,
            ['user_id' => ['Unknown user']],
        );

        $response = $exception->render($request);

        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame('text/html; charset=UTF-8', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('User was not found', $response->getContent());
        $this->assertStringContainsString('Unknown user', $response->getContent());
        $this->assertFalse($exception->report());
    }

    public function test_exception_keeps_json_for_json_clients(): void
    {
        $request = Request::create('/api/users/9', 'GET', server: ['HTTP_ACCEPT' => 'application/json']);
        $exception = new ApiResponseException('User was not found', 404, ['user_id' => ['Unknown user']]);

        $response = $exception->render($request);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame([
            'success' => false,
            'message' => 'User was not found',
            'errors' => ['user_id' => ['Unknown user']],
        ], $response->getData(true));
    }
}
