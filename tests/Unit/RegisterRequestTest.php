<?php

namespace Tests\Unit;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class RegisterRequestTest extends TestCase
{
    use RefreshDatabase;

    public function testAuthorizeReturnsTrue()
    {
        // Arrange
        $request = new RegisterRequest();

        // Act
        $result = $request->authorize();

        // Assert
        $this->assertTrue($result);
    }

    public function testValidationPassesWithValidData()
    {
        // Arrange
        $request = new RegisterRequest();
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
        $this->assertEmpty($validator->errors()->all());
    }

    public function testValidationFailsWhenNameIsMissing()
    {
        // Arrange
        $request = new RegisterRequest();
        $data = [
            'email' => 'john@example.com',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
        $this->assertContains('The name field is required.', $validator->errors()->get('name'));
    }

    public function testValidationFailsWhenNameIsEmpty()
    {
        // Arrange
        $request = new RegisterRequest();
        $data = [
            'name' => '',
            'email' => 'john@example.com',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    public function testValidationFailsWhenNameIsTooLong()
    {
        // Arrange
        $request = new RegisterRequest();
        $data = [
            'name' => str_repeat('a', 256), // 256 characters, exceeds max of 255
            'email' => 'john@example.com',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
        $expectedMessage = 'The name field must not be greater than 255 characters.';
        $this->assertContains($expectedMessage, $validator->errors()->get('name'));
    }

    public function testValidationPassesWithMaximumNameLength()
    {
        // Arrange
        $request = new RegisterRequest();
        $data = [
            'name' => str_repeat('a', 255), // Exactly 255 characters
            'email' => 'john@example.com',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function testValidationFailsWhenEmailIsMissing()
    {
        // Arrange
        $request = new RegisterRequest();
        $data = [
            'name' => 'John Doe',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertContains('The email field is required.', $validator->errors()->get('email'));
    }

    public function testValidationFailsWhenEmailIsInvalidFormat()
    {
        // Arrange
        $request = new RegisterRequest();
        $data = [
            'name' => 'John Doe',
            'email' => 'invalid-email',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $expectedMessage = 'The email field must be a valid email address.';
        $this->assertContains($expectedMessage, $validator->errors()->get('email'));
    }

    public function testValidationFailsWhenEmailAlreadyExists()
    {
        // Arrange
        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $request = new RegisterRequest();
        $data = [
            'name' => 'John Doe',
            'email' => 'existing@example.com',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertContains('The email has already been taken.', $validator->errors()->get('email'));
    }

    public function testValidationPassesWithUniqueEmail()
    {
        // Arrange
        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $request = new RegisterRequest();
        $data = [
            'name' => 'John Doe',
            'email' => 'unique@example.com',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function testValidationFailsWhenPasswordIsMissing()
    {
        // Arrange
        $request = new RegisterRequest();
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

    public function testValidationFailsWhenPasswordIsTooShort()
    {
        // Arrange
        $request = new RegisterRequest();
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'short',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
        $expectedMessage = 'The password field must be at least 8 characters.';
        $this->assertContains($expectedMessage, $validator->errors()->get('password'));
    }

    public function testValidationPassesWithMinimumPasswordLength()
    {
        // Arrange
        $request = new RegisterRequest();
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => '12345678', // Exactly 8 characters
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function testValidationHandlesNonStringName()
    {
        // Arrange
        $request = new RegisterRequest();
        $data = [
            'name' => 12345, // Number instead of string
            'email' => 'john@example.com',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    public function testValidationHandlesNonStringPassword()
    {
        // Arrange
        $request = new RegisterRequest();
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 12345678, // Number instead of string
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
    }

    public function testValidationAcceptsVariousEmailFormats()
    {
        // Arrange
        $request = new RegisterRequest();
        $validEmails = [
            'user@example.com',
            'user.name@example.com',
            'user+tag@example.com',
            'user123@example-domain.com',
            'user@sub.example.com',
        ];

        foreach ($validEmails as $email) {
            $data = [
                'name' => 'John Doe',
                'email' => $email,
                'password' => 'password123',
            ];

            // Act
            $validator = Validator::make($data, $request->rules());

            // Assert
            $this->assertFalse($validator->fails(), "Email {$email} should be valid");
        }
    }

    public function testValidationRejectsInvalidEmailFormats()
    {
        // Arrange
        $request = new RegisterRequest();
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
                'name' => 'John Doe',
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

    public function testRulesStructure()
    {
        // Arrange
        $request = new RegisterRequest();

        // Act
        $rules = $request->rules();

        // Assert
        $this->assertIsArray($rules);
        $this->assertArrayHasKey('name', $rules);
        $this->assertArrayHasKey('email', $rules);
        $this->assertArrayHasKey('password', $rules);
        
        // Check name rules
        $this->assertContains('required', $rules['name']);
        $this->assertContains('string', $rules['name']);
        $this->assertContains('max:255', $rules['name']);
        
        // Check email rules
        $this->assertContains('required', $rules['email']);
        $this->assertContains('email', $rules['email']);
        $this->assertContains('unique:users,email', $rules['email']);
        
        // Check password rules
        $this->assertContains('required', $rules['password']);
        $this->assertContains('string', $rules['password']);
        $this->assertContains('min:8', $rules['password']);
    }

    public function testValidationPassesWithSpecialCharactersInName()
    {
        // Arrange
        $request = new RegisterRequest();
        $data = [
            'name' => "John O'Connor-Smith Jr.",
            'email' => 'john@example.com',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function testValidationHandlesUnicodeCharactersInName()
    {
        // Arrange
        $request = new RegisterRequest();
        $data = [
            'name' => 'José María García-López',
            'email' => 'jose@example.com',
            'password' => 'password123',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }
}
