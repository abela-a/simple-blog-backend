<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $testUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable middleware for testing
        $this->withoutMiddleware([
            \App\Http\Middleware\RequestLogMiddleware::class,
        ]);
        
        // Create a test user
        $this->testUser = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
    }

    public function test_login_with_valid_credentials()
    {
        // Arrange
        $credentials = [
            'email' => 'test@example.com',
            'password' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/login', $credentials);

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'token' => [
                        'access_token',
                        'token_type',
                    ],
                    'client_id',
                ],
                'message',
                'success',
            ])
            ->assertJson([
                'message' => 'Login successful',
                'success' => true,
                'data' => [
                    'token' => [
                        'token_type' => 'Bearer',
                    ],
                    'client_id' => $this->testUser->client_id,
                ],
            ]);

        // Verify token was created
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $this->testUser->id,
            'tokenable_type' => User::class,
            'name' => 'access',
        ]);
    }

    public function test_login_with_invalid_email()
    {
        // Arrange
        $credentials = [
            'email' => 'invalid@example.com',
            'password' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/login', $credentials);

        // Assert
        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Invalid credentials',
            ]);
    }

    public function test_login_with_invalid_password()
    {
        // Arrange
        $credentials = [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/login', $credentials);

        // Assert
        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Invalid credentials',
            ]);
    }

    public function test_login_validation_requires_email()
    {
        // Arrange
        $credentials = [
            'password' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/login', $credentials);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_validation_requires_valid_email_format()
    {
        // Arrange
        $credentials = [
            'email' => 'invalid-email',
            'password' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/login', $credentials);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_validation_requires_password()
    {
        // Arrange
        $credentials = [
            'email' => 'test@example.com',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/login', $credentials);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_login_validation_requires_minimum_password_length()
    {
        // Arrange
        $credentials = [
            'email' => 'test@example.com',
            'password' => 'short',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/login', $credentials);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_register_with_valid_data()
    {
        // Arrange
        $userData = [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/register', $userData);

        // Assert
        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'token' => [
                        'access_token',
                        'token_type',
                    ],
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'message',
                'success',
            ])
            ->assertJson([
                'message' => 'User created successfully',
                'success' => true,
                'data' => [
                    'token' => [
                        'token_type' => 'Bearer',
                    ],
                    'user' => [
                        'name' => 'New User',
                        'email' => 'newuser@example.com',
                    ],
                ],
            ]);

        // Verify user was created in database
        $this->assertDatabaseHas('users', [
            'name' => 'New User',
            'email' => 'newuser@example.com',
        ]);

        // Verify password was hashed
        $user = User::where('email', 'newuser@example.com')->first();
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_register_validation_requires_name()
    {
        // Arrange
        $userData = [
            'email' => 'test@example.com',
            'password' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/register', $userData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_register_validation_requires_email()
    {
        // Arrange
        $userData = [
            'name' => 'Test User',
            'password' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/register', $userData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_register_validation_requires_valid_email_format()
    {
        // Arrange
        $userData = [
            'name' => 'Test User',
            'email' => 'invalid-email',
            'password' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/register', $userData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_register_validation_requires_unique_email()
    {
        // Arrange
        $userData = [
            'name' => 'Another User',
            'email' => 'test@example.com', // This email already exists
            'password' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/register', $userData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_register_validation_requires_password()
    {
        // Arrange
        $userData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/register', $userData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_register_validation_requires_minimum_password_length()
    {
        // Arrange
        $userData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'short',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/register', $userData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_me_returns_authenticated_user()
    {
        // Arrange
        Sanctum::actingAs($this->testUser);

        // Act
        $response = $this->getJson('/api/v1/auth/me');

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'email',
                    'created_at',
                    'updated_at',
                ],
                'success',
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $this->testUser->id,
                    'name' => $this->testUser->name,
                    'email' => $this->testUser->email,
                ],
            ]);
    }

    public function test_me_returns_unauthorized_when_not_authenticated()
    {
        // Act
        $response = $this->getJson('/api/v1/auth/me');

        // Assert
        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_logout_successfully_logs_out_user()
    {
        // Arrange
        $token = $this->testUser->createToken('test-token');
        $tokenId = $token->accessToken->id;

        // Verify token exists
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $tokenId,
            'tokenable_id' => $this->testUser->id,
        ]);

        // Act
        $response = $this->withToken($token->plainTextToken)
            ->deleteJson('/api/v1/auth/logout');

        // Assert
        $response->assertStatus(204);

        // Verify token was deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $tokenId,
        ]);
    }

    public function test_logout_returns_unauthorized_when_not_authenticated()
    {
        // Act
        $response = $this->deleteJson('/api/v1/auth/logout');

        // Assert
        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_logout_deletes_all_user_tokens()
    {
        // Arrange
        $token1 = $this->testUser->createToken('token1');
        $token2 = $this->testUser->createToken('token2');
        $token3 = $this->testUser->createToken('token3');

        // Verify all tokens exist
        $this->assertEquals(3, $this->testUser->tokens()->count());

        // Act
        $response = $this->withToken($token1->plainTextToken)
            ->deleteJson('/api/v1/auth/logout');

        // Assert
        $response->assertStatus(204);

        // Verify all tokens were deleted
        $this->assertEquals(0, $this->testUser->fresh()->tokens()->count());
    }

    public function test_authenticated_endpoints_work_with_valid_token()
    {
        // Arrange
        $token = $this->testUser->createToken('test-token');

        // Act & Assert - Test /me endpoint
        $response = $this->withToken($token->plainTextToken)
            ->getJson('/api/v1/auth/me');
        $response->assertStatus(200);

        // Act & Assert - Test logout endpoint
        $response = $this->withToken($token->plainTextToken)
            ->deleteJson('/api/v1/auth/logout');
        $response->assertStatus(204);
    }

    public function test_authenticated_endpoints_fail_with_invalid_token()
    {
        // Act & Assert - Test /me endpoint
        $response = $this->withToken('invalid-token')
            ->getJson('/api/v1/auth/me');
        $response->assertStatus(401);

        // Act & Assert - Test logout endpoint
        $response = $this->withToken('invalid-token')
            ->deleteJson('/api/v1/auth/logout');
        $response->assertStatus(401);
    }

    public function test_register_sets_default_values()
    {
        // Arrange
        $userData = [
            'name' => 'Default User',
            'email' => 'default@example.com',
            'password' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/auth/register', $userData);

        // Assert
        $response->assertStatus(201);
        
        $user = User::where('email', 'default@example.com')->first();
        $this->assertNotNull($user);
        // Add assertions for default values if any are set in the model
        $this->assertTrue($user->is_active); // Assuming is_active defaults to true
    }
}
