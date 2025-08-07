<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class UserModelAuthTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
    }

    public function testUserCanCreatePersonalAccessToken()
    {
        // Act
        $token = $this->user->createToken('test-token');

        // Assert
        $this->assertNotNull($token);
        $this->assertInstanceOf(\Laravel\Sanctum\NewAccessToken::class, $token);
        $this->assertEquals('test-token', $token->accessToken->name);
        $this->assertEquals($this->user->id, $token->accessToken->tokenable_id);
        $this->assertEquals(User::class, $token->accessToken->tokenable_type);
    }

    public function testUserCanCreateMultipleTokens()
    {
        // Act
        $token1 = $this->user->createToken('token1');
        $token2 = $this->user->createToken('token2');
        $token3 = $this->user->createToken('token3');

        // Assert
        $this->assertNotEquals($token1->plainTextToken, $token2->plainTextToken);
        $this->assertNotEquals($token2->plainTextToken, $token3->plainTextToken);
        $this->assertEquals(3, $this->user->tokens()->count());
    }

    public function testUserCanDeleteAllTokens()
    {
        // Arrange
        $this->user->createToken('token1');
        $this->user->createToken('token2');
        $this->user->createToken('token3');
        
        $this->assertEquals(3, $this->user->tokens()->count());

        // Act
        $this->user->tokens()->delete();

        // Assert
        $this->assertEquals(0, $this->user->fresh()->tokens()->count());
    }

    public function testUserCanDeleteSpecificToken()
    {
        // Arrange
        $token1 = $this->user->createToken('token1');
        $token2 = $this->user->createToken('token2');
        
        $this->assertEquals(2, $this->user->tokens()->count());

        // Act
        $token1->accessToken->delete();

        // Assert
        $this->assertEquals(1, $this->user->fresh()->tokens()->count());
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token1->accessToken->id,
        ]);
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $token2->accessToken->id,
        ]);
    }

    public function testTokenHasCorrectAttributes()
    {
        // Act
        $token = $this->user->createToken('test-token', ['read', 'write']);

        // Assert
        $accessToken = $token->accessToken;
        $this->assertEquals('test-token', $accessToken->name);
        $this->assertEquals($this->user->id, $accessToken->tokenable_id);
        $this->assertEquals(User::class, $accessToken->tokenable_type);
        $this->assertEquals(['read', 'write'], $accessToken->abilities);
        $this->assertNotNull($accessToken->created_at);
        $this->assertNotNull($accessToken->updated_at);
    }

    public function testTokenCanBeFoundByPlainText()
    {
        // Arrange
        $token = $this->user->createToken('test-token');
        $plainTextToken = $token->plainTextToken;

        // Act
        $foundToken = PersonalAccessToken::findToken($plainTextToken);

        // Assert
        $this->assertNotNull($foundToken);
        $this->assertEquals($token->accessToken->id, $foundToken->id);
        $this->assertEquals($this->user->id, $foundToken->tokenable_id);
    }

    public function testInvalidTokenReturnsNull()
    {
        // Act
        $foundToken = PersonalAccessToken::findToken('invalid-token');

        // Assert
        $this->assertNull($foundToken);
    }

    public function testPasswordIsHashed()
    {
        // Arrange
        $plainPassword = 'newpassword123';
        
        // Act
        $user = User::factory()->create([
            'password' => Hash::make($plainPassword),
        ]);

        // Assert
        $this->assertNotEquals($plainPassword, $user->password);
        $this->assertTrue(Hash::check($plainPassword, $user->password));
    }

    public function testPasswordIsHiddenInSerialization()
    {
        // Act
        $userArray = $this->user->toArray();
        $userJson = $this->user->toJson();

        // Assert
        $this->assertArrayNotHasKey('password', $userArray);
        $this->assertStringNotContainsString('password', $userJson);
    }

    public function testRememberTokenIsHiddenInSerialization()
    {
        // Arrange
        $this->user->remember_token = 'some-remember-token';
        $this->user->save();

        // Act
        $userArray = $this->user->toArray();
        $userJson = $this->user->toJson();

        // Assert
        $this->assertArrayNotHasKey('remember_token', $userArray);
        $this->assertStringNotContainsString('remember_token', $userJson);
    }

    public function testIsActiveCasting()
    {
        // Arrange & Act
        $activeUser = User::factory()->create(['is_active' => 1]);
        $inactiveUser = User::factory()->create(['is_active' => 0]);

        // Assert
        $this->assertTrue($activeUser->is_active);
        $this->assertIsBool($activeUser->is_active);
        $this->assertFalse($inactiveUser->is_active);
        $this->assertIsBool($inactiveUser->is_active);
    }

    public function testFillableAttributes()
    {
        // Arrange
        $attributes = [
            'name' => 'Fillable Test',
            'email' => 'fillable@example.com',
            'password' => 'password123',
            'is_active' => false,
        ];

        // Act
        $user = new User();
        $user->fill($attributes);

        // Assert
        $this->assertEquals('Fillable Test', $user->name);
        $this->assertEquals('fillable@example.com', $user->email);
        // Password is automatically hashed due to casting, so check if it's hashed
        $this->assertNotEquals('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertFalse($user->is_active);
    }

    public function testUserFactoryCreatesValidUser()
    {
        // Act
        $user = User::factory()->create();

        // Assert
        $this->assertInstanceOf(User::class, $user);
        $this->assertNotNull($user->name);
        $this->assertNotNull($user->email);
        $this->assertNotNull($user->password);
        $this->assertIsBool($user->is_active);
        $this->assertTrue(filter_var($user->email, FILTER_VALIDATE_EMAIL) !== false);
    }

    public function testUserFactoryCanOverrideAttributes()
    {
        // Act
        $user = User::factory()->create([
            'name' => 'Custom Name',
            'email' => 'custom@example.com',
            'is_active' => false,
        ]);

        // Assert
        $this->assertEquals('Custom Name', $user->name);
        $this->assertEquals('custom@example.com', $user->email);
        $this->assertFalse($user->is_active);
    }

    public function testUserHasApiTokensTrait()
    {
        // Assert
        $this->assertTrue(method_exists($this->user, 'createToken'));
        $this->assertTrue(method_exists($this->user, 'tokens'));
        $this->assertTrue(method_exists($this->user, 'currentAccessToken'));
    }

    public function testTokensRelationship()
    {
        // Arrange
        $this->user->createToken('token1');
        $this->user->createToken('token2');

        // Act
        $tokens = $this->user->tokens;

        // Assert
        $this->assertCount(2, $tokens);
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $tokens);
        
        foreach ($tokens as $token) {
            $this->assertInstanceOf(PersonalAccessToken::class, $token);
            $this->assertEquals($this->user->id, $token->tokenable_id);
        }
    }

    public function testCurrentAccessTokenInitiallyNull()
    {
        // Act & Assert
        $this->assertNull($this->user->currentAccessToken());
    }

    public function testUserModelImplementsAuthenticatable()
    {
        // Assert
        $this->assertInstanceOf(\Illuminate\Contracts\Auth\Authenticatable::class, $this->user);
        $this->assertTrue(method_exists($this->user, 'getAuthIdentifierName'));
        $this->assertTrue(method_exists($this->user, 'getAuthIdentifier'));
        $this->assertTrue(method_exists($this->user, 'getAuthPassword'));
        $this->assertTrue(method_exists($this->user, 'getRememberToken'));
        $this->assertTrue(method_exists($this->user, 'setRememberToken'));
        $this->assertTrue(method_exists($this->user, 'getRememberTokenName'));
    }

    public function testGetAuthIdentifier()
    {
        // Act & Assert
        $this->assertEquals($this->user->id, $this->user->getAuthIdentifier());
    }

    public function testGetAuthIdentifierName()
    {
        // Act & Assert
        $this->assertEquals('id', $this->user->getAuthIdentifierName());
    }

    public function testGetAuthPassword()
    {
        // Act & Assert
        $this->assertEquals($this->user->password, $this->user->getAuthPassword());
    }
}
