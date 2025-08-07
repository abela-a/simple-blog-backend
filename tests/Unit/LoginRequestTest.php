<?php

namespace Tests\Unit;

use App\Http\Requests\LoginRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LoginRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorize_returns_true()
    {
        // Arrange
        $request = new LoginRequest();

        // Act
        $result = $request->authorize();

        // Assert
        $this->assertTrue($result);
    }

    public function test_validation_passes_with_valid_data()
    {
        // Arrange
        $request = new LoginRequest();
        $data = [
            'email' => 'test@example.com',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
        $this->assertEmpty($validator->errors()->all());
    }

    public function test_validation_fails_when_email_is_missing()
    {
        // Arrange
        $request = new LoginRequest();
        $data = [
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertContains('The email field is required.', $validator->errors()->get('email'));
    }

    public function test_validation_fails_when_email_is_empty()
    {
        // Arrange
        $request = new LoginRequest();
        $data = [
            'email' => '',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_email_is_invalid_format()
    {
        // Arrange
        $request = new LoginRequest();
        $data = [
            'email' => 'invalid-email',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertContains('The email field must be a valid email address.', $validator->errors()->get('email'));
    }

    public function test_validation_fails_when_password_is_missing()
    {
        // Arrange
        $request = new LoginRequest();
        $data = [
            'email' => 'test@example.com',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
        $this->assertContains('The password field is required.', $validator->errors()->get('password'));
    }

    public function test_validation_fails_when_password_is_empty()
    {
        // Arrange
        $request = new LoginRequest();
        $data = [
            'email' => 'test@example.com',
            'password' => '',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_password_is_too_short()
    {
        // Arrange
        $request = new LoginRequest();
        $data = [
            'email' => 'test@example.com',
            'password' => 'short',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
        $this->assertContains('The password field must be at least 8 characters.', $validator->errors()->get('password'));
    }

    public function test_validation_passes_with_minimum_password_length()
    {
        // Arrange
        $request = new LoginRequest();
        $data = [
            'email' => 'test@example.com',
            'password' => '12345678', // Exactly 8 characters
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function test_validation_passes_with_long_password()
    {
        // Arrange
        $request = new LoginRequest();
        $data = [
            'email' => 'test@example.com',
            'password' => 'this-is-a-very-long-password-that-should-pass-validation',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function test_validation_accepts_various_email_formats()
    {
        // Arrange
        $request = new LoginRequest();
        $validEmails = [
            'user@example.com',
            'user.name@example.com',
            'user+tag@example.com',
            'user123@example-domain.com',
            'user@sub.example.com',
        ];

        foreach ($validEmails as $email) {
            $data = [
                'email' => $email,
                'password' => 'password123',
            ];

            // Act
            $validator = Validator::make($data, $request->rules());

            // Assert
            $this->assertFalse($validator->fails(), "Email {$email} should be valid");
        }
    }

    public function test_validation_rejects_invalid_email_formats()
    {
        // Arrange
        $request = new LoginRequest();
        $invalidEmails = [
            'invalid-email',
            '@example.com',
            'user@',
            'user.example.com',
            'user..name@example.com',
            'user@.example.com',
        ];

        foreach ($invalidEmails as $email) {
            $data = [
                'email' => $email,
                'password' => 'password123',
            ];

            // Act
            $validator = Validator::make($data, $request->rules());

            // Assert
            $this->assertTrue($validator->fails(), "Email {$email} should be invalid");
            $this->assertArrayHasKey('email', $validator->errors()->toArray());
        }
    }

    public function test_validation_handles_non_string_password()
    {
        // Arrange
        $request = new LoginRequest();
        $data = [
            'email' => 'test@example.com',
            'password' => 12345678, // Number instead of string
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
    }

    public function test_rules_structure()
    {
        // Arrange
        $request = new LoginRequest();

        // Act
        $rules = $request->rules();

        // Assert
        $this->assertIsArray($rules);
        $this->assertArrayHasKey('email', $rules);
        $this->assertArrayHasKey('password', $rules);
        
        // Check email rules
        $this->assertContains('required', $rules['email']);
        $this->assertContains('email', $rules['email']);
        
        // Check password rules
        $this->assertContains('required', $rules['password']);
        $this->assertContains('string', $rules['password']);
        $this->assertContains('min:8', $rules['password']);
    }
}
