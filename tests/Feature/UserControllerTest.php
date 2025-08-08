<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $testUser;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Disable middleware for testing
        $this->withoutMiddleware([
            \App\Http\Middleware\RequestLogMiddleware::class,
        ]);

        // Create test users
        $this->testUser = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $this->adminUser = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        // Ensure any open transactions are cleaned up
        try {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
        } catch (\Exception $e) {
            // Ignore transaction cleanup errors
        }

        parent::tearDown();
    }

    public function test_index_returns_all_users()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        User::factory()->count(3)->create();

        // Act
        $response = $this->getJson('/api/v1/users');

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'items' => [
                        '*' => [
                            'id',
                            'name',
                            'email',
                            'is_active',
                            'created_at',
                            'updated_at',
                        ],
                    ],
                    'meta' => [
                        'current_page',
                        'per_page',
                        'from',
                        'to',
                        'path',
                    ],
                    'links' => [
                        'first',
                        'prev',
                        'next',
                    ],
                ],
                'success',
            ])
            ->assertJson([
                'success' => true,
            ]);
    }

    public function test_index_with_search_parameter()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        User::factory()->create(['name' => 'John Doe']);
        User::factory()->create(['name' => 'Jane Smith']);

        // Act
        $response = $this->getJson('/api/v1/users?search=John');

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $responseData = $response->json();
        $this->assertEquals(1, count($responseData['data']['items']));
        $this->assertStringContainsString('John', $responseData['data']['items'][0]['name']);
    }

    public function test_index_with_is_active_filter()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        User::factory()->create(['is_active' => false]);

        // Act
        $response = $this->getJson('/api/v1/users?is_active=true');

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $responseData = $response->json();
        foreach ($responseData['data']['items'] as $user) {
            $this->assertTrue($user['is_active']);
        }
    }

    public function test_index_with_pagination()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        User::factory()->count(10)->create();

        // Act
        $response = $this->getJson('/api/v1/users?perPage=5&page=1');

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $responseData = $response->json();
        $this->assertEquals(5, $responseData['data']['meta']['per_page']);
        $this->assertEquals(1, $responseData['data']['meta']['current_page']);
    }

    public function test_index_requires_authentication()
    {
        // Act
        $response = $this->getJson('/api/v1/users');

        // Assert
        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_store_creates_user_successfully()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        $userData = [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => true,
        ];

        // Act
        $response = $this->postJson('/api/v1/users', $userData);

        // Assert
        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'email',
                    'is_active',
                    'created_at',
                    'updated_at',
                ],
                'success',
                'message',
            ])
            ->assertJson([
                'success' => true,
                'message' => 'User created successfully',
                'data' => [
                    'name' => 'New User',
                    'email' => 'newuser@example.com',
                    'is_active' => true,
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'is_active' => true,
        ]);
    }

    public function test_store_validation_fails_with_invalid_data()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        $userData = [
            'name' => '', // Required field empty
            'email' => 'invalid-email', // Invalid email format
            'password' => 'short', // Too short
        ];

        // Act
        $response = $this->postJson('/api/v1/users', $userData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_store_validation_fails_with_duplicate_email()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        $userData = [
            'name' => 'Duplicate User',
            'email' => $this->testUser->email, // Existing email
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/users', $userData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_store_requires_authentication()
    {
        // Arrange
        $userData = [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/users', $userData);

        // Assert
        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_show_returns_user_successfully()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);

        // Act
        $response = $this->getJson('/api/v1/users/'.$this->testUser->id);

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'email',
                    'is_active',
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

    public function test_show_returns_not_found_for_non_existent_user()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        $nonExistentId = 999999;

        // Act
        $response = $this->getJson('/api/v1/users/'.$nonExistentId);

        // Assert
        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'User not found',
            ]);
    }

    public function test_show_requires_authentication()
    {
        // Act
        $response = $this->getJson('/api/v1/users/'.$this->testUser->id);

        // Assert
        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_update_modifies_user_successfully()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        $updateData = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'is_active' => false,
        ];

        // Act
        $response = $this->putJson('/api/v1/users/'.$this->testUser->id, $updateData);

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'email',
                    'is_active',
                    'created_at',
                    'updated_at',
                ],
                'success',
                'message',
            ])
            ->assertJson([
                'success' => true,
                'message' => 'User updated successfully',
                'data' => [
                    'id' => $this->testUser->id,
                    'name' => 'Updated Name',
                    'email' => 'updated@example.com',
                    'is_active' => false,
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $this->testUser->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'is_active' => false,
        ]);
    }

    public function test_update_with_password()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        $updateData = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ];

        // Act
        $response = $this->putJson('/api/v1/users/'.$this->testUser->id, $updateData);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'User updated successfully',
            ]);

        $updatedUser = User::find($this->testUser->id);
        $this->assertTrue(Hash::check('newpassword123', $updatedUser->password));
    }

    public function test_update_validation_fails_with_invalid_data()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        $updateData = [
            'name' => '', // Required field empty
            'email' => 'invalid-email', // Invalid email format
        ];

        // Act
        $response = $this->putJson('/api/v1/users/'.$this->testUser->id, $updateData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_update_returns_not_found_for_non_existent_user()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        $nonExistentId = 999999;
        $updateData = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ];

        // Act
        $response = $this->putJson('/api/v1/users/'.$nonExistentId, $updateData);

        // Assert
        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'User not found',
            ]);
    }

    public function test_update_requires_authentication()
    {
        // Arrange
        $updateData = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ];

        // Act
        $response = $this->putJson('/api/v1/users/'.$this->testUser->id, $updateData);

        // Assert
        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_destroy_deletes_user_successfully()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        $userToDelete = User::factory()->create();

        // Act
        $response = $this->deleteJson('/api/v1/users/'.$userToDelete->id);

        // Assert
        $response->assertStatus(204);

        $this->assertDatabaseMissing('users', [
            'id' => $userToDelete->id,
        ]);
    }

    public function test_destroy_returns_not_found_for_non_existent_user()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        $nonExistentId = 999999;

        // Act
        $response = $this->deleteJson('/api/v1/users/'.$nonExistentId);

        // Assert
        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'User not found',
            ]);
    }

    public function test_destroy_requires_authentication()
    {
        // Act
        $response = $this->deleteJson('/api/v1/users/'.$this->testUser->id);

        // Assert
        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_validation_errors_are_returned_in_correct_format()
    {
        // Arrange
        Sanctum::actingAs($this->adminUser);
        $invalidData = [
            'name' => '',
            'email' => 'not-an-email',
            'password' => '123',
        ];

        // Act
        $response = $this->postJson('/api/v1/users', $invalidData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => [
                    'name',
                    'email',
                    'password',
                ],
            ]);
    }
}
