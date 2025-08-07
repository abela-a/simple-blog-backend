<?php

namespace Tests\Unit;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserModelTest extends TestCase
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

    public function test_user_has_correct_fillable_attributes()
    {
        // Arrange
        $fillable = ['name', 'email', 'password', 'is_active'];

        // Act
        $userFillable = (new User)->getFillable();

        // Assert
        $this->assertEquals($fillable, $userFillable);
    }

    public function test_user_has_correct_hidden_attributes()
    {
        // Arrange
        $hidden = ['password', 'remember_token'];

        // Act
        $userHidden = (new User)->getHidden();

        // Assert
        $this->assertEquals($hidden, $userHidden);
    }

    public function test_user_casts_password_to_hashed()
    {
        // Arrange
        $plainPassword = 'newpassword123';

        // Act
        $user = User::factory()->create([
            'password' => $plainPassword,
        ]);

        // Assert
        $this->assertNotEquals($plainPassword, $user->password);
        $this->assertTrue(Hash::check($plainPassword, $user->password));
    }

    public function test_user_casts_is_active_to_boolean()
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

    public function test_password_is_hidden_in_serialization()
    {
        // Act
        $userArray = $this->user->toArray();
        $userJson = $this->user->toJson();

        // Assert
        $this->assertArrayNotHasKey('password', $userArray);
        $this->assertStringNotContainsString('password', $userJson);
    }

    public function test_remember_token_is_hidden_in_serialization()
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

    public function test_scope_search_filters_by_name()
    {
        // Arrange
        User::factory()->create(['name' => 'John Doe']);
        User::factory()->create(['name' => 'Jane Smith']);
        User::factory()->create(['name' => 'Bob Johnson']);

        // Act
        $results = User::search('John')->get();

        // Assert
        $this->assertCount(2, $results);
        $this->assertTrue($results->contains('name', 'John Doe'));
        $this->assertTrue($results->contains('name', 'Bob Johnson'));
    }

    public function test_scope_search_filters_by_email()
    {
        // Arrange
        User::factory()->create(['email' => 'john@example.com']);
        User::factory()->create(['email' => 'jane@test.com']);
        User::factory()->create(['email' => 'bob@example.org']);

        // Act
        $results = User::search('example')->get();

        // Assert
        $this->assertCount(3, $results); // Including the test user from setup
        $this->assertTrue($results->contains('email', 'john@example.com'));
        $this->assertTrue($results->contains('email', 'bob@example.org'));
    }

    public function test_scope_search_returns_all_when_filter_is_null()
    {
        // Arrange
        $userCount = User::count();

        // Act
        $results = User::search(null)->get();

        // Assert
        $this->assertCount($userCount, $results);
    }

    public function test_scope_search_returns_all_when_filter_is_empty()
    {
        // Arrange
        $userCount = User::count();

        // Act
        $results = User::search('')->get();

        // Assert
        $this->assertCount($userCount, $results);
    }

    public function test_scope_search_is_case_insensitive()
    {
        // Arrange
        User::factory()->create(['name' => 'John Doe']);

        // Act
        $resultsLower = User::search('john')->get();
        $resultsUpper = User::search('JOHN')->get();
        $resultsMixed = User::search('JoHn')->get();

        // Assert
        $this->assertCount(1, $resultsLower);
        $this->assertCount(1, $resultsUpper);
        $this->assertCount(1, $resultsMixed);
    }

    public function test_user_has_posts_relationship()
    {
        // Act
        $relationship = $this->user->posts();

        // Assert
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $relationship);
        $this->assertEquals(Post::class, $relationship->getRelated()::class);
    }

    public function test_user_can_have_multiple_posts()
    {
        // Arrange
        Post::factory()->count(3)->create(['user_id' => $this->user->id]);

        // Act
        $posts = $this->user->posts;

        // Assert
        $this->assertInstanceOf(Collection::class, $posts);
        $this->assertCount(3, $posts);
        foreach ($posts as $post) {
            $this->assertEquals($this->user->id, $post->user_id);
        }
    }

    public function test_user_has_published_posts_relationship()
    {
        // Act
        $relationship = $this->user->publishedPosts();

        // Assert
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $relationship);
        $this->assertEquals(Post::class, $relationship->getRelated()::class);
    }

    public function test_published_posts_only_returns_published_posts()
    {
        // Arrange
        Post::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'published',
            'is_published' => true,
            'published_at' => now(),
        ]);

        Post::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'draft',
            'is_published' => false,
            'published_at' => null,
        ]);

        // Act
        $publishedPosts = $this->user->publishedPosts;

        // Assert
        $this->assertCount(1, $publishedPosts);
        $this->assertEquals('published', $publishedPosts->first()->status);
        $this->assertTrue($publishedPosts->first()->is_published);
    }

    public function test_user_factory_creates_valid_user()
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
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ]);
    }

    public function test_user_factory_can_override_attributes()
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

    public function test_user_factory_makes_instance_without_saving()
    {
        // Act
        $user = User::factory()->make([
            'name' => 'Unsaved User',
            'email' => 'unsaved@example.com',
        ]);

        // Assert
        $this->assertInstanceOf(User::class, $user);
        $this->assertEquals('Unsaved User', $user->name);
        $this->assertEquals('unsaved@example.com', $user->email);
        $this->assertNull($user->id);
        $this->assertDatabaseMissing('users', [
            'name' => 'Unsaved User',
            'email' => 'unsaved@example.com',
        ]);
    }

    public function test_user_can_be_filled()
    {
        // Arrange
        $attributes = [
            'name' => 'Fillable Test',
            'email' => 'fillable@example.com',
            'password' => 'password123',
            'is_active' => false,
        ];

        // Act
        $user = new User;
        $user->fill($attributes);

        // Assert
        $this->assertEquals('Fillable Test', $user->name);
        $this->assertEquals('fillable@example.com', $user->email);
        $this->assertFalse($user->is_active);
        // Password should be hashed due to casting
        $this->assertNotEquals('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_user_must_have_unique_email()
    {
        // Arrange
        $existingEmail = 'unique@example.com';
        User::factory()->create(['email' => $existingEmail]);

        // Act & Assert
        $this->expectException(\Illuminate\Database\QueryException::class);
        User::factory()->create(['email' => $existingEmail]);
    }

    public function test_user_email_cannot_be_null()
    {
        // Act & Assert
        $this->expectException(\Illuminate\Database\QueryException::class);
        User::factory()->create(['email' => null]);
    }

    public function test_user_name_cannot_be_null()
    {
        // Act & Assert
        $this->expectException(\Illuminate\Database\QueryException::class);
        User::factory()->create(['name' => null]);
    }

    public function test_user_password_cannot_be_null()
    {
        // Act & Assert
        $this->expectException(\Illuminate\Database\QueryException::class);
        User::factory()->create(['password' => null]);
    }

    public function test_is_active_defaults_to_true()
    {
        // Arrange & Act
        $user = new User;
        $user->name = 'Test User Default';
        $user->email = 'test-default-'.time().'@example.com';
        $user->password = 'password123';
        $user->save();

        // Assert
        $this->assertTrue($user->is_active);
    }
}
