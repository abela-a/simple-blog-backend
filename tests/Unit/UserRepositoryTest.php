<?php

namespace Tests\Unit;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserRepositoryTest extends TestCase
{
    use RefreshDatabase;

    protected UserRepository $userRepository;

    protected User $testUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userRepository = new UserRepository;

        // Create test users
        $this->testUser = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'is_active' => true,
        ]);

        User::factory()->create([
            'name' => 'Another User',
            'email' => 'another@example.com',
            'is_active' => false,
        ]);

        User::factory()->create([
            'name' => 'Search User',
            'email' => 'search@example.com',
            'is_active' => true,
        ]);
    }

    public function test_index_returns_paginated_users()
    {
        // Arrange
        $query = [];

        // Act
        $result = $this->userRepository->index($query);

        // Assert
        $this->assertInstanceOf(Paginator::class, $result);
        $this->assertGreaterThanOrEqual(3, $result->count());
    }

    public function test_index_filters_by_search()
    {
        // Arrange
        $query = ['search' => 'Test'];

        // Act
        $result = $this->userRepository->index($query);

        // Assert
        $this->assertInstanceOf(Paginator::class, $result);
        $this->assertEquals(1, $result->count());
        $this->assertEquals('Test User', $result->items()[0]->name);
    }

    public function test_index_filters_by_email_search()
    {
        // Arrange
        $query = ['search' => 'search@'];

        // Act
        $result = $this->userRepository->index($query);

        // Assert
        $this->assertInstanceOf(Paginator::class, $result);
        $this->assertEquals(1, $result->count());
        $this->assertEquals('search@example.com', $result->items()[0]->email);
    }

    public function test_index_filters_by_is_active_true()
    {
        // Arrange
        $query = ['is_active' => true];

        // Act
        $result = $this->userRepository->index($query);

        // Assert
        $this->assertInstanceOf(Paginator::class, $result);
        $this->assertEquals(2, $result->count());
        foreach ($result->items() as $user) {
            $this->assertTrue($user->is_active);
        }
    }

    public function test_index_filters_by_is_active_false()
    {
        // Arrange
        $query = ['is_active' => false];

        // Act
        $result = $this->userRepository->index($query);

        // Assert
        $this->assertInstanceOf(Paginator::class, $result);
        $this->assertEquals(1, $result->count());
        $this->assertFalse($result->items()[0]->is_active);
    }

    public function test_index_respects_per_page_parameter()
    {
        // Arrange
        User::factory()->count(10)->create(); // Create more users
        $query = ['perPage' => 5];

        // Act
        $result = $this->userRepository->index($query);

        // Assert
        $this->assertInstanceOf(Paginator::class, $result);
        $this->assertEquals(5, $result->perPage());
    }

    public function test_index_uses_caching()
    {
        // Arrange
        Cache::flush();
        $query = ['search' => 'Test'];

        // Act
        $result1 = $this->userRepository->index($query);
        $result2 = $this->userRepository->index($query);

        // Assert
        $this->assertEquals($result1->count(), $result2->count());
        $this->assertTrue(Cache::has('users:index|'.serialize([
            'search' => 'Test',
            'is_active' => null,
            'paginate' => [
                'perPage' => 15,
                'columns' => ['*'],
                'pageName' => 'page',
                'page' => null,
            ],
        ])));
    }

    public function test_show_returns_user_by_id()
    {
        // Act
        $result = $this->userRepository->show($this->testUser->id);

        // Assert
        $this->assertInstanceOf(User::class, $result);
        $this->assertEquals($this->testUser->id, $result->id);
        $this->assertEquals($this->testUser->name, $result->name);
        $this->assertEquals($this->testUser->email, $result->email);
    }

    public function test_show_throws_exception_for_non_existent_user()
    {
        // Arrange
        $nonExistentId = 999999;

        // Act & Assert
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->userRepository->show($nonExistentId);
    }

    public function test_show_uses_caching()
    {
        // Arrange
        Cache::flush();

        // Act
        $result1 = $this->userRepository->show($this->testUser->id);
        $result2 = $this->userRepository->show($this->testUser->id);

        // Assert
        $this->assertEquals($result1->id, $result2->id);
        $this->assertTrue(Cache::has('users:'.$this->testUser->id));
    }

    public function test_store_creates_new_user()
    {
        // Arrange
        $userData = [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'is_active' => true,
        ];

        // Act
        $result = $this->userRepository->store($userData);

        // Assert
        $this->assertInstanceOf(User::class, $result);
        $this->assertEquals('New User', $result->name);
        $this->assertEquals('newuser@example.com', $result->email);
        $this->assertTrue($result->is_active);
        $this->assertDatabaseHas('users', [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'is_active' => true,
        ]);
    }

    public function test_store_hashes_password()
    {
        // Arrange
        $userData = [
            'name' => 'Password User',
            'email' => 'password@example.com',
            'password' => 'plainpassword',
            'is_active' => true,
        ];

        // Act
        $result = $this->userRepository->store($userData);

        // Assert
        $this->assertNotEquals('plainpassword', $result->password);
        $this->assertTrue(Hash::check('plainpassword', $result->password));
    }

    public function test_update_modifies_existing_user()
    {
        // Arrange
        $updateData = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'is_active' => false,
        ];

        // Act
        $result = $this->userRepository->update($updateData, $this->testUser->id);

        // Assert
        $this->assertInstanceOf(User::class, $result);
        $this->assertEquals('Updated Name', $result->name);
        $this->assertEquals('updated@example.com', $result->email);
        $this->assertFalse($result->is_active);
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
        $updateData = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'password' => 'newpassword123',
        ];

        // Act
        $result = $this->userRepository->update($updateData, $this->testUser->id);

        // Assert
        $this->assertTrue(Hash::check('newpassword123', $result->password));
    }

    public function test_update_removes_empty_password()
    {
        // Arrange
        $originalPassword = $this->testUser->password;
        $updateData = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'password' => '',
        ];

        // Act
        $result = $this->userRepository->update($updateData, $this->testUser->id);

        // Assert
        $this->assertEquals($originalPassword, $result->fresh()->password);
    }

    public function test_update_throws_exception_for_non_existent_user()
    {
        // Arrange
        $nonExistentId = 999999;
        $updateData = ['name' => 'Test'];

        // Act & Assert
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->userRepository->update($updateData, $nonExistentId);
    }

    public function test_update_clears_cache()
    {
        // Arrange
        Cache::put('users:'.$this->testUser->id, $this->testUser, 60);
        $this->assertTrue(Cache::has('users:'.$this->testUser->id));

        $updateData = ['name' => 'Updated Name'];

        // Act
        $this->userRepository->update($updateData, $this->testUser->id);

        // Assert
        $this->assertFalse(Cache::has('users:'.$this->testUser->id));
    }

    public function test_delete_removes_user()
    {
        // Arrange
        $userId = $this->testUser->id;

        // Act
        $this->userRepository->delete($userId);

        // Assert
        $this->assertDatabaseMissing('users', [
            'id' => $userId,
        ]);
    }

    public function test_delete_throws_exception_for_non_existent_user()
    {
        // Arrange
        $nonExistentId = 999999;

        // Act & Assert
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->userRepository->delete($nonExistentId);
    }

    public function test_delete_clears_cache()
    {
        // Arrange
        Cache::put('users:'.$this->testUser->id, $this->testUser, 60);
        $this->assertTrue(Cache::has('users:'.$this->testUser->id));

        // Act
        $this->userRepository->delete($this->testUser->id);

        // Assert
        $this->assertFalse(Cache::has('users:'.$this->testUser->id));
    }
}
