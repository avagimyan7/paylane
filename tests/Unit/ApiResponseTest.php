<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Responses\ApiResponse;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    public function test_success_response_format(): void
    {
        $response = ApiResponse::success(['key' => 'value'], 'OK');
        $data = json_decode($response->getContent(), true);

        $this->assertTrue($data['success']);
        $this->assertSame('OK', $data['message']);
        $this->assertSame(['key' => 'value'], $data['data']);
        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_success_response_custom_status(): void
    {
        $response = ApiResponse::success(null, 'Created', 201);

        $this->assertSame(201, $response->getStatusCode());
    }

    public function test_error_response_format(): void
    {
        $response = ApiResponse::error('Something went wrong');
        $data = json_decode($response->getContent(), true);

        $this->assertFalse($data['success']);
        $this->assertSame('Something went wrong', $data['message']);
        $this->assertArrayNotHasKey('errors', $data);
        $this->assertSame(400, $response->getStatusCode());
    }

    public function test_error_response_with_errors(): void
    {
        $errors = ['email' => ['The email field is required.']];
        $response = ApiResponse::error('Validation failed', $errors, 422);
        $data = json_decode($response->getContent(), true);

        $this->assertFalse($data['success']);
        $this->assertSame($errors, $data['errors']);
        $this->assertSame(422, $response->getStatusCode());
    }

    public function test_error_response_without_errors_key(): void
    {
        $response = ApiResponse::error('Not found', statusCode: 404);
        $data = json_decode($response->getContent(), true);

        $this->assertArrayNotHasKey('errors', $data);
    }
}
