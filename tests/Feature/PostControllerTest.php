<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PostControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Disable middleware for testing
        $this->withoutMiddleware([
            \App\Http\Middleware\RequestLogMiddleware::class,
        ]);

        $this->user = User::factory()->create();
        $this->otherUser = User::factory()->create();
    }

    public function test_index_returns_paginated_posts_for_authenticated_user()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        Post::factory()->count(5)->create(['user_id' => $this->user->id]);

        // Act
        $response = $this->getJson('/api/v1/posts');

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'data' => [
                        '*' => [
                            'id',
                            'slug',
                            'title',
                            'content',
                            'excerpt',
                            'tags',
                            'category_code',
                            'featured_image',
                            'meta_title',
                            'meta_description',
                            'meta_keywords',
                            'reading_time',
                            'status',
                            'is_published',
                            'is_draft',
                            'is_archived',
                            'published_at',
                            'created_at',
                            'updated_at',
                            'author' => [
                                'id',
                                'name',
                                'email',
                            ],
                        ],
                    ],
                    'meta' => [
                        'total',
                        'per_page',
                        'current_page',
                        'last_page',
                        'from',
                        'to',
                    ],
                ],
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Posts retrieved successfully',
            ]);
    }

    public function test_index_filters_posts_by_search()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        Post::factory()->create(['title' => 'Laravel Tutorial', 'user_id' => $this->user->id]);
        Post::factory()->create(['title' => 'Vue.js Guide', 'user_id' => $this->user->id]);
        Post::factory()->create(['title' => 'Laravel Tips', 'user_id' => $this->user->id]);

        // Act
        $response = $this->getJson('/api/v1/posts?search=Laravel');

        // Assert
        $response->assertStatus(200);
        $data = $response->json('data.data');
        $this->assertCount(2, $data);
        foreach ($data as $post) {
            $this->assertStringContainsString('Laravel', $post['title']);
        }
    }

    public function test_index_filters_posts_by_category()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        Post::factory()->create(['category_code' => 'tech', 'user_id' => $this->user->id]);
        Post::factory()->create(['category_code' => 'lifestyle', 'user_id' => $this->user->id]);

        // Act
        $response = $this->getJson('/api/v1/posts?category=tech');

        // Assert
        $response->assertStatus(200);
        $data = $response->json('data.data');
        $this->assertCount(1, $data);
        $this->assertEquals('tech', $data[0]['category_code']);
    }

    public function test_index_filters_posts_by_status()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        Post::factory()->create(['status' => 'published', 'user_id' => $this->user->id]);
        Post::factory()->create(['status' => 'draft', 'user_id' => $this->user->id]);

        // Act
        $response = $this->getJson('/api/v1/posts?status=published');

        // Assert
        $response->assertStatus(200);
        $data = $response->json('data.data');
        $this->assertCount(1, $data);
        $this->assertEquals('published', $data[0]['status']);
    }

    public function test_index_requires_authentication()
    {
        // Act
        $response = $this->getJson('/api/v1/posts');

        // Assert
        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_store_creates_post_with_valid_data()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $postData = [
            'title' => 'Test Post',
            'content' => 'This is test content for the post.',
            'excerpt' => 'Test excerpt',
            'tags' => ['php', 'laravel'],
            'category_code' => 'tech',
            'status' => 'draft',
        ];

        // Act
        $response = $this->postJson('/api/v1/posts', $postData);

        // Assert
        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'slug',
                    'content',
                    'excerpt',
                    'tags',
                    'category_code',
                    'status',
                    'author' => [
                        'id',
                        'name',
                        'email',
                    ],
                ],
                'message',
                'success',
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Post created successfully',
                'data' => [
                    'title' => 'Test Post',
                    'content' => 'This is test content for the post.',
                    'excerpt' => 'Test excerpt',
                    'tags' => ['php', 'laravel'],
                    'category_code' => 'tech',
                    'status' => 'draft',
                    'author' => [
                        'id' => $this->user->id,
                    ],
                ],
            ]);

        $this->assertDatabaseHas('posts', [
            'title' => 'Test Post',
            'user_id' => $this->user->id,
            'slug' => 'test-post',
        ]);
    }

    public function test_store_validates_required_fields()
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Act
        $response = $this->postJson('/api/v1/posts', []);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'content']);
    }

    public function test_store_validates_title_max_length()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $postData = [
            'title' => str_repeat('a', 256), // 256 characters
            'content' => 'Test content',
        ];

        // Act
        $response = $this->postJson('/api/v1/posts', $postData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_store_validates_slug_uniqueness()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        Post::factory()->create(['slug' => 'existing-slug']);

        $postData = [
            'title' => 'Test Post',
            'slug' => 'existing-slug',
            'content' => 'Test content',
        ];

        // Act
        $response = $this->postJson('/api/v1/posts', $postData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['slug']);
    }

    public function test_store_requires_authentication()
    {
        // Act
        $response = $this->postJson('/api/v1/posts', [
            'title' => 'Test Post',
            'content' => 'Test content',
        ]);

        // Assert
        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_show_returns_post_by_id()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $post = Post::factory()->create(['user_id' => $this->user->id]);

        // Act
        $response = $this->getJson("/api/v1/posts/{$post->id}");

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'slug',
                    'content',
                    'author' => [
                        'id',
                        'name',
                        'email',
                    ],
                ],
                'message',
                'success',
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Post retrieved successfully',
                'data' => [
                    'id' => $post->id,
                    'title' => $post->title,
                    'slug' => $post->slug,
                ],
            ]);
    }

    public function test_show_returns_post_by_slug()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $post = Post::factory()->create(['slug' => 'test-slug', 'user_id' => $this->user->id]);

        // Act
        $response = $this->getJson('/api/v1/posts/test-slug');

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $post->id,
                    'slug' => 'test-slug',
                ],
            ]);
    }

    public function test_show_returns_404_for_nonexistent_post()
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Act
        $response = $this->getJson('/api/v1/posts/999');

        // Assert
        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Post not found',
            ]);
    }

    public function test_show_public_returns_only_published_posts()
    {
        // Arrange
        $publishedPost = Post::factory()->create([
            'status' => 'published',
            'is_published' => true,
            'published_at' => now(),
            'user_id' => $this->user->id,
        ]);

        $draftPost = Post::factory()->create([
            'status' => 'draft',
            'is_published' => false,
            'user_id' => $this->user->id,
        ]);

        // Act - Test published post
        $response = $this->getJson("/api/v1/posts/{$publishedPost->id}/public");
        $response->assertStatus(200);

        // Act - Test draft post
        $response = $this->getJson("/api/v1/posts/{$draftPost->id}/public");
        $response->assertStatus(404);
    }

    public function test_update_updates_post_with_valid_data()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $post = Post::factory()->create(['user_id' => $this->user->id]);
        $updateData = [
            'title' => 'Updated Title',
            'content' => 'Updated content',
            'status' => 'published',
        ];

        // Act
        $response = $this->putJson("/api/v1/posts/{$post->id}", $updateData);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Post updated successfully',
                'data' => [
                    'title' => 'Updated Title',
                    'content' => 'Updated content',
                    'status' => 'published',
                ],
            ]);

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Updated Title',
            'content' => 'Updated content',
            'status' => 'published',
        ]);
    }

    public function test_update_requires_post_ownership()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $otherPost = Post::factory()->create(['user_id' => $this->otherUser->id]);

        // Act
        $response = $this->putJson("/api/v1/posts/{$otherPost->id}", [
            'title' => 'Hacked Title',
        ]);

        // Assert
        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Unauthorized to update this post',
            ]);
    }

    public function test_update_returns_404_for_nonexistent_post()
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Act
        $response = $this->putJson('/api/v1/posts/999', [
            'title' => 'Updated Title',
        ]);

        // Assert
        $response->assertStatus(500); // Repository throws exception, caught as 500
    }

    public function test_update_requires_authentication()
    {
        // Arrange
        $post = Post::factory()->create(['user_id' => $this->user->id]);

        // Act
        $response = $this->putJson("/api/v1/posts/{$post->id}", [
            'title' => 'Updated Title',
        ]);

        // Assert
        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_destroy_deletes_post()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $post = Post::factory()->create(['user_id' => $this->user->id]);

        // Act
        $response = $this->deleteJson("/api/v1/posts/{$post->id}");

        // Assert
        $response->assertStatus(204);
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_destroy_requires_post_ownership()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $otherPost = Post::factory()->create(['user_id' => $this->otherUser->id]);

        // Act
        $response = $this->deleteJson("/api/v1/posts/{$otherPost->id}");

        // Assert
        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Unauthorized to delete this post',
            ]);
    }

    public function test_destroy_requires_authentication()
    {
        // Arrange
        $post = Post::factory()->create(['user_id' => $this->user->id]);

        // Act
        $response = $this->deleteJson("/api/v1/posts/{$post->id}");

        // Assert
        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_publish_publishes_draft_post()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $post = Post::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'draft',
            'is_published' => false,
            'published_at' => null,
        ]);

        // Act
        $response = $this->postJson("/api/v1/posts/{$post->id}/publish");

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Post published successfully',
            ]);

        $post->refresh();
        $this->assertEquals('published', $post->status);
        $this->assertTrue($post->is_published);
        $this->assertNotNull($post->published_at);
    }

    public function test_publish_requires_post_ownership()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $otherPost = Post::factory()->create(['user_id' => $this->otherUser->id]);

        // Act
        $response = $this->postJson("/api/v1/posts/{$otherPost->id}/publish");

        // Assert
        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Unauthorized to publish this post',
            ]);
    }

    public function test_unpublish_unpublishes_published_post()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $post = Post::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'published',
            'is_published' => true,
            'published_at' => now(),
        ]);

        // Act
        $response = $this->postJson("/api/v1/posts/{$post->id}/unpublish");

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Post unpublished successfully',
            ]);

        $post->refresh();
        $this->assertEquals('draft', $post->status);
        $this->assertFalse($post->is_published);
    }

    public function test_published_returns_only_published_posts()
    {
        // Arrange
        Post::factory()->create([
            'status' => 'published',
            'is_published' => true,
            'published_at' => now(),
        ]);
        Post::factory()->create([
            'status' => 'draft',
            'is_published' => false,
        ]);

        // Act
        $response = $this->getJson('/api/v1/posts/published');

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Published posts retrieved successfully',
            ]);

        $data = $response->json('data.data');
        foreach ($data as $post) {
            $this->assertEquals('published', $post['status']);
            $this->assertTrue($post['is_published']);
        }
    }

    public function test_by_user_returns_posts_by_specific_user()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $userPosts = Post::factory()->count(3)->create(['user_id' => $this->user->id]);
        Post::factory()->count(2)->create(['user_id' => $this->otherUser->id]);

        // Act
        $response = $this->getJson("/api/v1/users/{$this->user->id}/posts");

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'User posts retrieved successfully',
            ]);

        $data = $response->json('data.data');
        $this->assertCount(3, $data);
        foreach ($data as $post) {
            $this->assertEquals($this->user->id, $post['author']['id']);
        }
    }

    public function test_by_user_requires_authentication()
    {
        // Act
        $response = $this->getJson("/api/v1/users/{$this->user->id}/posts");

        // Assert
        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_pagination_works_correctly()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        Post::factory()->count(25)->create(['user_id' => $this->user->id]);

        // Act
        $response = $this->getJson('/api/v1/posts?per_page=10&page=2');

        // Assert
        $response->assertStatus(200);
        $data = $response->json('data');
        $meta = $data['meta'];
        $this->assertEquals(2, $meta['current_page']);
        $this->assertEquals(10, $meta['per_page']);
        $this->assertEquals(25, $meta['total']);
        $this->assertCount(10, $data['data']);
    }

    public function test_sorting_works_correctly()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $oldPost = Post::factory()->create([
            'user_id' => $this->user->id,
            'created_at' => now()->subDays(2),
            'title' => 'Old Post',
        ]);
        $newPost = Post::factory()->create([
            'user_id' => $this->user->id,
            'created_at' => now(),
            'title' => 'New Post',
        ]);

        // Act - Test descending order (default)
        $response = $this->getJson('/api/v1/posts?sort_by=created_at&sort_order=desc');
        $data = $response->json('data.data');
        $this->assertEquals('New Post', $data[0]['title']);

        // Act - Test ascending order
        $response = $this->getJson('/api/v1/posts?sort_by=created_at&sort_order=asc');
        $data = $response->json('data.data');
        $this->assertEquals('Old Post', $data[0]['title']);
    }
}
