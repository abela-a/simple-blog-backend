<?php

namespace Tests\Unit;

use App\Http\Requests\QueryUserRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class QueryUserRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorize_returns_true()
    {
        // Arrange
        $request = new QueryUserRequest;

        // Act
        $result = $request->authorize();

        // Assert
        $this->assertTrue($result);
    }

    public function test_validation_passes_with_valid_data()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'search' => 'test',
            'is_active' => 'true',
            'perPage' => 10,
            'columns' => ['id', 'name', 'email'],
            'pageName' => 'page',
            'page' => 1,
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
        $this->assertEmpty($validator->errors()->all());
    }

    public function test_validation_passes_with_empty_data()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
        $this->assertEmpty($validator->errors()->all());
    }

    public function test_validation_fails_when_search_is_too_short()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'search' => 'ab', // Only 2 characters
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('search', $validator->errors()->toArray());
        $this->assertContains('The search field must be at least 3 characters.', $validator->errors()->get('search'));
    }

    public function test_validation_fails_when_search_is_too_long()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'search' => str_repeat('a', 21), // 21 characters
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('search', $validator->errors()->toArray());
        $this->assertContains('The search field must not be greater than 20 characters.', $validator->errors()->get('search'));
    }

    public function test_validation_fails_when_search_is_not_string()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'search' => 123,
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('search', $validator->errors()->toArray());
        $this->assertContains('The search field must be a string.', $validator->errors()->get('search'));
    }

    public function test_validation_passes_with_valid_is_active_values()
    {
        // Arrange
        $request = new QueryUserRequest;
        $dataTrue = ['is_active' => 'true'];
        $dataFalse = ['is_active' => 'false'];

        // Act
        $validatorTrue = Validator::make($dataTrue, $request->rules());
        $validatorFalse = Validator::make($dataFalse, $request->rules());

        // Assert
        $this->assertFalse($validatorTrue->fails());
        $this->assertFalse($validatorFalse->fails());
    }

    public function test_validation_fails_when_is_active_is_invalid()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'is_active' => 'yes',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('is_active', $validator->errors()->toArray());
        $this->assertContains('The selected is active is invalid.', $validator->errors()->get('is_active'));
    }

    public function test_validation_passes_with_valid_per_page()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'perPage' => 25,
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function test_validation_fails_when_per_page_is_zero()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'perPage' => 0,
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('perPage', $validator->errors()->toArray());
        $this->assertContains('The per page field must be at least 1.', $validator->errors()->get('perPage'));
    }

    public function test_validation_fails_when_per_page_is_negative()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'perPage' => -5,
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('perPage', $validator->errors()->toArray());
        $this->assertContains('The per page field must be at least 1.', $validator->errors()->get('perPage'));
    }

    public function test_validation_fails_when_per_page_is_not_integer()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'perPage' => 'not-a-number',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('perPage', $validator->errors()->toArray());
        $this->assertContains('The per page field must be an integer.', $validator->errors()->get('perPage'));
    }

    public function test_validation_passes_with_valid_columns()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'columns' => ['id', 'name', 'email'],
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function test_validation_fails_when_columns_is_not_array()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'columns' => 'id,name,email',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('columns', $validator->errors()->toArray());
        $this->assertContains('The columns field must be an array.', $validator->errors()->get('columns'));
    }

    public function test_validation_passes_with_valid_page_name()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'pageName' => 'users',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function test_validation_fails_when_page_name_is_not_string()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'pageName' => 123,
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('pageName', $validator->errors()->toArray());
        $this->assertContains('The page name field must be a string.', $validator->errors()->get('pageName'));
    }

    public function test_validation_passes_with_valid_page()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'page' => 2,
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function test_validation_fails_when_page_is_zero()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'page' => 0,
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('page', $validator->errors()->toArray());
        $this->assertContains('The page field must be at least 1.', $validator->errors()->get('page'));
    }

    public function test_validation_fails_when_page_is_negative()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'page' => -1,
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('page', $validator->errors()->toArray());
        $this->assertContains('The page field must be at least 1.', $validator->errors()->get('page'));
    }

    public function test_validation_fails_when_page_is_not_integer()
    {
        // Arrange
        $request = new QueryUserRequest;
        $data = [
            'page' => 'not-a-number',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('page', $validator->errors()->toArray());
        $this->assertContains('The page field must be an integer.', $validator->errors()->get('page'));
    }

    public function test_rules_structure()
    {
        // Arrange
        $request = new QueryUserRequest;

        // Act
        $rules = $request->rules();

        // Assert
        $this->assertIsArray($rules);
        $this->assertArrayHasKey('search', $rules);
        $this->assertArrayHasKey('is_active', $rules);
        $this->assertArrayHasKey('perPage', $rules);
        $this->assertArrayHasKey('columns', $rules);
        $this->assertArrayHasKey('pageName', $rules);
        $this->assertArrayHasKey('page', $rules);

        // Check search rules
        $this->assertContains('string', $rules['search']);
        $this->assertContains('min:3', $rules['search']);
        $this->assertContains('max:20', $rules['search']);

        // Check is_active rules
        $this->assertContains('in:true,false', $rules['is_active']);

        // Check perPage rules
        $this->assertContains('integer', $rules['perPage']);
        $this->assertContains('min:1', $rules['perPage']);

        // Check columns rules
        $this->assertContains('array', $rules['columns']);

        // Check pageName rules
        $this->assertContains('string', $rules['pageName']);

        // Check page rules
        $this->assertContains('integer', $rules['page']);
        $this->assertContains('min:1', $rules['page']);
    }
}
