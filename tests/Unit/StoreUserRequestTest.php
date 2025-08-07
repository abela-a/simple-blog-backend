<?php

namespace Tests\Unit;

use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreUserRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorize_returns_true()
    {
        // Arrange
        $request = new StoreUserRequest;

        // Act
        $result = $request->authorize();

        // Assert
        $this->assertTrue($result);
    }

    public function test_validation_passes_with_valid_data()
    {
        // Arrange
        $request = new StoreUserRequest;
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => true,
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
        $this->assertEmpty($validator->errors()->all());
    }

    public function test_validation_fails_when_name_is_missing()
    {
        // Arrange
        $request = new StoreUserRequest;
        $data = [
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
        $this->assertContains('The name field is required.', $validator->errors()->get('name'));
    }

    public function test_validation_fails_when_name_is_empty()
    {
        // Arrange
        $request = new StoreUserRequest;
        $data = [
            'name' => '',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_name_is_too_long()
    {
        // Arrange
        $request = new StoreUserRequest;
        $data = [
            'name' => str_repeat('a', 256), // 256 characters
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
        $this->assertContains('The name field must not be greater than 255 characters.', $validator->errors()->get('name'));
    }

    public function test_validation_fails_when_email_is_missing()
    {
        // Arrange
        $request = new StoreUserRequest;
        $data = [
            'name' => 'John Doe',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertContains('The email field is required.', $validator->errors()->get('email'));
    }

    public function test_validation_fails_when_email_is_invalid()
    {
        // Arrange
        $request = new StoreUserRequest;
        $data = [
            'name' => 'John Doe',
            'email' => 'invalid-email',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertContains('The email field must be a valid email address.', $validator->errors()->get('email'));
    }

    public function test_validation_fails_when_email_is_too_long()
    {
        // Arrange
        $request = new StoreUserRequest;
        $data = [
            'name' => 'John Doe',
            'email' => str_repeat('a', 250).'@example.com', // Over 255 characters
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertContains('The email field must not be greater than 255 characters.', $validator->errors()->get('email'));
    }

    public function test_validation_fails_when_email_already_exists()
    {
        // Arrange
        User::factory()->create(['email' => 'existing@example.com']);

        $request = new StoreUserRequest;
        $data = [
            'name' => 'John Doe',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertContains('The email has already been taken.', $validator->errors()->get('email'));
    }

    public function test_validation_fails_when_password_is_missing()
    {
        // Arrange
        $request = new StoreUserRequest;
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
        $this->assertContains('The password field is required.', $validator->errors()->get('password'));
    }

    public function test_validation_fails_when_password_is_too_short()
    {
        // Arrange
        $request = new StoreUserRequest;
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
        $this->assertContains('The password field must be at least 8 characters.', $validator->errors()->get('password'));
    }

    public function test_validation_fails_when_password_confirmation_does_not_match()
    {
        // Arrange
        $request = new StoreUserRequest;
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
        $this->assertContains('The password field confirmation does not match.', $validator->errors()->get('password'));
    }

    public function test_validation_fails_when_password_confirmation_is_missing()
    {
        // Arrange
        $request = new StoreUserRequest;
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
        $this->assertContains('The password field confirmation does not match.', $validator->errors()->get('password'));
    }

    public function test_validation_passes_when_is_active_is_boolean()
    {
        // Arrange
        $request = new StoreUserRequest;
        $dataTrue = [
            'name' => 'John Doe',
            'email' => 'john1@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => true,
        ];

        $dataFalse = [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => false,
        ];

        // Act
        $validatorTrue = Validator::make($dataTrue, $request->rules());
        $validatorFalse = Validator::make($dataFalse, $request->rules());

        // Assert
        $this->assertFalse($validatorTrue->fails());
        $this->assertFalse($validatorFalse->fails());
    }

    public function test_validation_fails_when_is_active_is_not_boolean()
    {
        // Arrange
        $request = new StoreUserRequest;
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => 'yes',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('is_active', $validator->errors()->toArray());
        $this->assertContains('The is active field must be true or false.', $validator->errors()->get('is_active'));
    }

    public function test_validation_passes_when_is_active_is_omitted()
    {
        // Arrange
        $request = new StoreUserRequest;
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function test_rules_structure()
    {
        // Arrange
        $request = new StoreUserRequest;

        // Act
        $rules = $request->rules();

        // Assert
        $this->assertIsArray($rules);
        $this->assertArrayHasKey('name', $rules);
        $this->assertArrayHasKey('email', $rules);
        $this->assertArrayHasKey('password', $rules);
        $this->assertArrayHasKey('is_active', $rules);

        // Check name rules
        $this->assertContains('required', $rules['name']);
        $this->assertContains('string', $rules['name']);
        $this->assertContains('max:255', $rules['name']);

        // Check email rules
        $this->assertContains('required', $rules['email']);
        $this->assertContains('string', $rules['email']);
        $this->assertContains('email', $rules['email']);
        $this->assertContains('max:255', $rules['email']);
        $this->assertContains('unique:users,email', $rules['email']);

        // Check password rules
        $this->assertContains('required', $rules['password']);
        $this->assertContains('string', $rules['password']);
        $this->assertContains('min:8', $rules['password']);
        $this->assertContains('confirmed', $rules['password']);

        // Check is_active rules
        $this->assertContains('boolean', $rules['is_active']);
    }
}
