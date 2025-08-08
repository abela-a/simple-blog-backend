<?php

namespace Tests\Unit;

use App\Helpers\ApiResponse;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    public function test_success_response_structure()
    {
        // Arrange
        $data = ['id' => 1, 'name' => 'Test'];
        $message = 'Operation successful';
        $statusCode = 200;

        // Act
        $response = ApiResponse::success($data, $message, $statusCode);

        // Assert
        $this->assertEquals($statusCode, $response->getStatusCode());

        $responseData = $response->getData(true);
        $this->assertTrue($responseData['success']);
        $this->assertEquals($message, $responseData['message']);
        $this->assertEquals($data, $responseData['data']);
    }

    public function test_success_response_with_default_values()
    {
        // Arrange
        $data = ['test' => 'data'];

        // Act
        $response = ApiResponse::success($data);

        // Assert
        $this->assertEquals(200, $response->getStatusCode());

        $responseData = $response->getData(true);
        $this->assertTrue($responseData['success']);
        $this->assertArrayNotHasKey('message', $responseData); // No default message
        $this->assertEquals($data, $responseData['data']);
    }

    public function test_error_response_structure()
    {
        // Arrange
        $message = 'Operation failed';
        $statusCode = 400;
        $data = ['field' => ['Field is required']];

        // Act
        $response = ApiResponse::error($message, $statusCode, $data);

        // Assert
        $this->assertEquals($statusCode, $response->getStatusCode());

        $responseData = $response->getData(true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals($message, $responseData['message']);
        $this->assertEquals($data, $responseData['data']);
    }

    public function test_error_response_with_default_values()
    {
        // Arrange
        $message = 'Something went wrong';

        // Act
        $response = ApiResponse::error($message);

        // Assert
        $this->assertEquals(500, $response->getStatusCode());

        $responseData = $response->getData(true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals($message, $responseData['message']);
        $this->assertArrayNotHasKey('data', $responseData); // No data key when null
    }

    public function test_success_response_with_null_data()
    {
        // Act
        $response = ApiResponse::success(null, 'No content', 204);

        // Assert
        $this->assertEquals(204, $response->getStatusCode());

        $responseData = $response->getData(true);
        $this->assertTrue($responseData['success']);
        $this->assertEquals('No content', $responseData['message']);
        $this->assertNull($responseData['data']);
    }

    public function test_error_response_without_errors_array()
    {
        // Act
        $response = ApiResponse::error('Validation failed', 422);

        // Assert
        $this->assertEquals(422, $response->getStatusCode());

        $responseData = $response->getData(true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Validation failed', $responseData['message']);
        $this->assertArrayNotHasKey('data', $responseData); // No data key when null
    }

    public function test_response_content_type_is_json()
    {
        // Act
        $successResponse = ApiResponse::success(['test' => 'data']);
        $errorResponse = ApiResponse::error('Error message');

        // Assert
        $this->assertStringContainsString('application/json', $successResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('application/json', $errorResponse->headers->get('Content-Type'));
    }

    public function test_success_response_with_different_status_codes()
    {
        // Test various success status codes
        $statusCodes = [200, 201, 202, 204];

        foreach ($statusCodes as $statusCode) {
            // Act
            $response = ApiResponse::success(['test' => 'data'], 'Success', $statusCode);

            // Assert
            $this->assertEquals($statusCode, $response->getStatusCode());
            $responseData = $response->getData(true);
            $this->assertTrue($responseData['success']);
        }
    }

    public function test_error_response_with_different_status_codes()
    {
        // Test various error status codes
        $statusCodes = [400, 401, 403, 404, 422, 500];

        foreach ($statusCodes as $statusCode) {
            // Act
            $response = ApiResponse::error('Error message', $statusCode);

            // Assert
            $this->assertEquals($statusCode, $response->getStatusCode());
            $responseData = $response->getData(true);
            $this->assertFalse($responseData['success']);
        }
    }

    public function test_response_data_serialization()
    {
        // Arrange - Test with complex data structures
        $complexData = [
            'user' => [
                'id' => 1,
                'name' => 'John Doe',
                'posts' => [
                    ['id' => 1, 'title' => 'Post 1'],
                    ['id' => 2, 'title' => 'Post 2'],
                ],
            ],
            'meta' => [
                'total' => 2,
                'current_page' => 1,
            ],
        ];

        // Act
        $response = ApiResponse::success($complexData, 'Complex data retrieved');

        // Assert
        $responseData = $response->getData(true);
        $this->assertEquals($complexData, $responseData['data']);

        // Ensure JSON is valid
        $jsonString = $response->getContent();
        $this->assertNotFalse(json_decode($jsonString, true));
        $this->assertEquals(JSON_ERROR_NONE, json_last_error());
    }
}
