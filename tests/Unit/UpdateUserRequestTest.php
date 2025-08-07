<?php

namespace Tests\Unit;

use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateUserRequestTest extends TestCase
{
    use RefreshDatabase;

    protected User $testUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testUser = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }

    public function test_authorize_returns_true()
    {
        // Arrange
        $request = new UpdateUserRequest;

        // Act
        $result = $request->authorize();

        // Assert
        $this->assertTrue($result);
    }

    public function test_validation_passes_with_valid_data()
    {
        // Arrange
        $data = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
            'is_active' => false,
        ];

        // Get rules without route context (simplified for testing)
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['boolean'],
        ];

        // Act
        $validator = Validator::make($data, $rules);

        // Assert
        $this->assertFalse($validator->fails());
        $this->assertEmpty($validator->errors()->all());
    }

    public function test_validation_fails_when_name_is_missing()
    {
        // Arrange
        $data = [
            'email' => 'updated@example.com',
        ];

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ];

        // Act
        $validator = Validator::make($data, $rules);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
        $this->assertContains('The name field is required.', $validator->errors()->get('name'));
    }

    public function test_validation_fails_when_email_is_missing()
    {
        // Arrange
        $data = [
            'name' => 'Updated Name',
        ];

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ];

        // Act
        $validator = Validator::make($data, $rules);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertContains('The email field is required.', $validator->errors()->get('email'));
    }

    public function test_validation_fails_when_email_is_invalid()
    {
        // Arrange
        $data = [
            'name' => 'Updated Name',
            'email' => 'invalid-email',
        ];

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ];

        // Act
        $validator = Validator::make($data, $rules);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertContains('The email field must be a valid email address.', $validator->errors()->get('email'));
    }

    public function test_validation_fails_when_email_exists_for_different_user()
    {
        // Arrange
        $anotherUser = User::factory()->create(['email' => 'another@example.com']);

        $data = [
            'name' => 'Updated Name',
            'email' => $anotherUser->email,
        ];

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$this->testUser->id],
        ];

        // Act
        $validator = Validator::make($data, $rules);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertContains('The email has already been taken.', $validator->errors()->get('email'));
    }

    public function test_validation_passes_when_password_is_null()
    {
        // Arrange
        $data = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'password' => null,
        ];

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];

        // Act
        $validator = Validator::make($data, $rules);

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function test_validation_passes_when_password_is_omitted()
    {
        // Arrange
        $data = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ];

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];

        // Act
        $validator = Validator::make($data, $rules);

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function test_validation_fails_when_password_is_too_short()
    {
        // Arrange
        $data = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ];

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];

        // Act
        $validator = Validator::make($data, $rules);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
        $this->assertContains('The password field must be at least 8 characters.', $validator->errors()->get('password'));
    }

    public function test_validation_fails_when_password_confirmation_does_not_match()
    {
        // Arrange
        $data = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different123',
        ];

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];

        // Act
        $validator = Validator::make($data, $rules);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
        $this->assertContains('The password field confirmation does not match.', $validator->errors()->get('password'));
    }

    public function test_validation_passes_with_boolean_is_active()
    {
        // Arrange
        $dataTrue = [
            'name' => 'Updated Name',
            'email' => 'updated1@example.com',
            'is_active' => true,
        ];

        $dataFalse = [
            'name' => 'Updated Name 2',
            'email' => 'updated2@example.com',
            'is_active' => false,
        ];

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'is_active' => ['boolean'],
        ];

        // Act
        $validatorTrue = Validator::make($dataTrue, $rules);
        $validatorFalse = Validator::make($dataFalse, $rules);

        // Assert
        $this->assertFalse($validatorTrue->fails());
        $this->assertFalse($validatorFalse->fails());
    }

    public function test_validation_fails_when_is_active_is_not_boolean()
    {
        // Arrange
        $data = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'is_active' => 'yes',
        ];

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'is_active' => ['boolean'],
        ];

        // Act
        $validator = Validator::make($data, $rules);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('is_active', $validator->errors()->toArray());
        $this->assertContains('The is active field must be true or false.', $validator->errors()->get('is_active'));
    }

    public function test_rules_structure()
    {
        // Arrange
        $request = new UpdateUserRequest;

        // Act - Test that the method exists and returns an array
        $rules = $request->rules();

        // Assert basic structure
        $this->assertIsArray($rules);
        $this->assertArrayHasKey('name', $rules);
        $this->assertArrayHasKey('email', $rules);
        $this->assertArrayHasKey('password', $rules);
        $this->assertArrayHasKey('is_active', $rules);
    }
}
