<?php

namespace EFive\ApiResponseViewer\Tests\Feature;

use EFive\ApiResponseViewer\Concerns\HasApiResponses;
use EFive\ApiResponseViewer\Tests\TestCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HasApiResponsesTest extends TestCase
{
    public function test_response_helper_keeps_json_for_json_clients_and_filters_empty_envelope_values(): void
    {
        $this->app->instance('request', Request::create(
            '/api/users/7',
            'GET',
            server: ['HTTP_ACCEPT' => 'application/json'],
        ));

        $controller = new class {
            use HasApiResponses;

            public function respond(): Response
            {
                return $this->jsonResponse(['id' => 7]);
            }
        };

        $response = $controller->respond();

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame([
            'success' => true,
            'data' => ['id' => 7],
        ], $response->getData(true));
        $this->assertSame('Accept', $response->headers->get('Vary'));
    }

    public function test_response_helper_renders_html_for_browser_requests(): void
    {
        $this->app->instance('request', Request::create(
            '/api/users/7',
            'GET',
            server: ['HTTP_ACCEPT' => 'text/html'],
        ));

        $controller = new class {
            use HasApiResponses;

            public function respond(): Response
            {
                return $this->jsonResponse(['id' => 7, 'name' => 'Avery']);
            }
        };

        $response = $controller->respond();

        $this->assertSame('text/html; charset=UTF-8', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Avery', $response->getContent());
        $this->assertStringContainsString('Show JSON', $response->getContent());
    }
}
