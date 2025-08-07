<?php

namespace Tests\Unit;

use App\Models\User;
use App\Repositories\AuthRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\UnauthorizedException;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthRepositoryTest extends TestCase
{
    use RefreshDatabase;

    protected AuthRepository $authRepository;
    protected User $testUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->authRepository = new AuthRepository();
        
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
        $result = $this->authRepository->login($credentials);

        // Assert
        $this->assertArrayHasKey('token', $result);
        $this->assertArrayHasKey('client_id', $result);
        $this->assertArrayHasKey('access_token', $result['token']);
        $this->assertArrayHasKey('token_type', $result['token']);
        $this->assertEquals('Bearer', $result['token']['token_type']);
        $this->assertNotEmpty($result['token']['access_token']);
        $this->assertEquals($this->testUser->client_id, $result['client_id']);
    }

    public function test_login_with_invalid_email()
    {
        // Arrange
        $credentials = [
            'email' => 'invalid@example.com',
            'password' => 'password123',
        ];

        // Act & Assert
        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('Invalid credentials');
        
        $this->authRepository->login($credentials);
    }

    public function test_login_with_invalid_password()
    {
        // Arrange
        $credentials = [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ];

        // Act & Assert
        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('Invalid credentials');
        
        $this->authRepository->login($credentials);
    }

    public function test_login_with_inactive_user()
    {
        // Arrange
        $inactiveUser = User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => Hash::make('password123'),
            'is_active' => false,
        ]);

        $credentials = [
            'email' => 'inactive@example.com',
            'password' => 'password123',
        ];

        // Act
        $result = $this->authRepository->login($credentials);

        // Assert - Laravel auth doesn't check is_active by default, so login should succeed
        // If you want to check is_active, you'd need to add that logic to the repository
        $this->assertArrayHasKey('token', $result);
        $this->assertArrayHasKey('client_id', $result);
    }

    public function test_register_creates_new_user()
    {
        // Arrange
        $userData = [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
        ];

        // Act
        $result = $this->authRepository->register($userData);

        // Assert
        $this->assertArrayHasKey('token', $result);
        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('access_token', $result['token']);
        $this->assertArrayHasKey('token_type', $result['token']);
        $this->assertEquals('Bearer', $result['token']['token_type']);
        
        // Check user was created
        $this->assertInstanceOf(User::class, $result['user']);
        $this->assertEquals('New User', $result['user']->name);
        $this->assertEquals('newuser@example.com', $result['user']->email);
        $this->assertTrue(Hash::check('password123', $result['user']->password));
        
        // Check user exists in database
        $this->assertDatabaseHas('users', [
            'name' => 'New User',
            'email' => 'newuser@example.com',
        ]);
    }

    public function test_register_hashes_password()
    {
        // Arrange
        $userData = [
            'name' => 'Password Test User',
            'email' => 'passwordtest@example.com',
            'password' => 'plainpassword',
        ];

        // Act
        $result = $this->authRepository->register($userData);

        // Assert
        $user = $result['user'];
        $this->assertNotEquals('plainpassword', $user->password);
        $this->assertTrue(Hash::check('plainpassword', $user->password));
    }

    public function test_me_returns_authenticated_user()
    {
        // Arrange
        Auth::login($this->testUser);

        // Act
        $result = $this->authRepository->me();

        // Assert
        $this->assertInstanceOf(User::class, $result);
        $this->assertEquals($this->testUser->id, $result->id);
        $this->assertEquals($this->testUser->email, $result->email);
    }

    public function test_me_returns_null_when_not_authenticated()
    {
        // Arrange - No user logged in

        // Act
        $result = $this->authRepository->me();

        // Assert
        $this->assertNull($result);
    }

    public function test_logout_deletes_user_tokens()
    {
        // Arrange
        Auth::login($this->testUser);
        $token1 = $this->testUser->createToken('token1');
        $token2 = $this->testUser->createToken('token2');
        
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $this->testUser->id,
            'name' => 'token1',
        ]);
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $this->testUser->id,
            'name' => 'token2',
        ]);

        // Act
        $this->authRepository->logout();

        // Assert
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $this->testUser->id,
        ]);
    }

    public function test_login_creates_personal_access_token()
    {
        // Arrange
        $credentials = [
            'email' => 'test@example.com',
            'password' => 'password123',
        ];

        // Act
        $result = $this->authRepository->login($credentials);

        // Assert
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $this->testUser->id,
            'tokenable_type' => User::class,
            'name' => 'access',
        ]);
        
        // Verify token count
        $tokenCount = PersonalAccessToken::where('tokenable_id', $this->testUser->id)->count();
        $this->assertEquals(1, $tokenCount);
    }

    public function test_register_creates_personal_access_token()
    {
        // Arrange
        $userData = [
            'name' => 'Token Test User',
            'email' => 'tokentest@example.com',
            'password' => 'password123',
        ];

        // Act
        $result = $this->authRepository->register($userData);

        // Assert
        $user = $result['user'];
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
            'name' => 'access',
        ]);
    }

    public function test_multiple_logins_create_multiple_tokens()
    {
        // Arrange
        $credentials = [
            'email' => 'test@example.com',
            'password' => 'password123',
        ];

        // Act
        $result1 = $this->authRepository->login($credentials);
        $result2 = $this->authRepository->login($credentials);

        // Assert
        $tokenCount = PersonalAccessToken::where('tokenable_id', $this->testUser->id)->count();
        $this->assertEquals(2, $tokenCount);
        $this->assertNotEquals($result1['token']['access_token'], $result2['token']['access_token']);
    }
}
