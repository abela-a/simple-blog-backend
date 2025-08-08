<?php

namespace Tests\Unit;

use App\Models\Post;
use App\Models\User;
use App\Repositories\PostRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class PostRepositoryTest extends TestCase
{
    use RefreshDatabase;

    protected PostRepository $repository;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->repository = new PostRepository(new Post);
    }

    public function test_all_returns_posts_with_user_relationship()
    {
        // Arrange
        Post::factory()->count(3)->create(['user_id' => $this->user->id]);

        // Act
        $posts = $this->repository->all();

        // Assert
        $this->assertCount(3, $posts);
        $this->assertTrue($posts->first()->relationLoaded('user'));
    }

    public function test_all_returns_paginated_results_when_per_page_provided()
    {
        // Arrange
        Post::factory()->count(20)->create(['user_id' => $this->user->id]);

        // Act
        $result = $this->repository->all(['per_page' => 10]);

        // Assert
        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(10, $result->items());
        $this->assertEquals(20, $result->total());
    }

    public function test_all_applies_search_filter()
    {
        // Arrange
        Post::factory()->create(['title' => 'Laravel Tutorial', 'user_id' => $this->user->id]);
        Post::factory()->create(['title' => 'Vue.js Guide', 'user_id' => $this->user->id]);

        // Act
        $posts = $this->repository->all(['search' => 'Laravel']);

        // Assert
        $this->assertCount(1, $posts);
        $this->assertStringContainsString('Laravel', $posts->first()->title);
    }

    public function test_all_applies_status_filter()
    {
        // Arrange
        Post::factory()->create(['status' => 'published', 'user_id' => $this->user->id]);
        Post::factory()->create(['status' => 'draft', 'user_id' => $this->user->id]);

        // Act
        $posts = $this->repository->all(['status' => 'published']);

        // Assert
        $this->assertCount(1, $posts);
        $this->assertEquals('published', $posts->first()->status);
    }

    public function test_all_applies_category_filter()
    {
        // Arrange
        Post::factory()->create(['category_code' => 'tech', 'user_id' => $this->user->id]);
        Post::factory()->create(['category_code' => 'lifestyle', 'user_id' => $this->user->id]);

        // Act
        $posts = $this->repository->all(['category' => 'tech']);

        // Assert
        $this->assertCount(1, $posts);
        $this->assertEquals('tech', $posts->first()->category_code);
    }

    public function test_all_applies_tag_filter()
    {
        // Arrange
        Post::factory()->create(['tags' => ['php', 'laravel'], 'user_id' => $this->user->id]);
        Post::factory()->create(['tags' => ['javascript', 'vue'], 'user_id' => $this->user->id]);

        // Act
        $posts = $this->repository->all(['tag' => 'php']);

        // Assert
        $this->assertCount(1, $posts);
        $this->assertContains('php', $posts->first()->tags);
    }

    public function test_all_applies_published_filter()
    {
        // Arrange
        Post::factory()->create([
            'status' => 'published',
            'is_published' => true,
            'published_at' => now(),
            'user_id' => $this->user->id,
        ]);
        Post::factory()->create([
            'status' => 'draft',
            'is_published' => false,
            'user_id' => $this->user->id,
        ]);

        // Act
        $posts = $this->repository->all(['published' => true]);

        // Assert
        $this->assertCount(1, $posts);
        $this->assertEquals('published', $posts->first()->status);
    }

    public function test_all_applies_user_id_filter()
    {
        // Arrange
        $otherUser = User::factory()->create();
        Post::factory()->create(['user_id' => $this->user->id]);
        Post::factory()->create(['user_id' => $otherUser->id]);

        // Act
        $posts = $this->repository->all(['user_id' => $this->user->id]);

        // Assert
        $this->assertCount(1, $posts);
        $this->assertEquals($this->user->id, $posts->first()->user_id);
    }

    public function test_all_applies_sorting()
    {
        // Arrange
        $oldPost = Post::factory()->create([
            'title' => 'Old Post',
            'created_at' => now()->subDays(2),
            'user_id' => $this->user->id,
        ]);
        $newPost = Post::factory()->create([
            'title' => 'New Post',
            'created_at' => now(),
            'user_id' => $this->user->id,
        ]);

        // Act - Test descending order (default)
        $postsDesc = $this->repository->all(['sort_by' => 'created_at', 'sort_order' => 'desc']);
        $this->assertEquals('New Post', $postsDesc->first()->title);

        // Act - Test ascending order
        $postsAsc = $this->repository->all(['sort_by' => 'created_at', 'sort_order' => 'asc']);
        $this->assertEquals('Old Post', $postsAsc->first()->title);
    }

    public function test_find_by_id_returns_post_with_user()
    {
        // Arrange
        $post = Post::factory()->create(['user_id' => $this->user->id]);

        // Act
        $foundPost = $this->repository->findById($post->id);

        // Assert
        $this->assertEquals($post->id, $foundPost->id);
        $this->assertTrue($foundPost->relationLoaded('user'));
    }

    public function test_find_by_id_throws_exception_for_nonexistent_post()
    {
        // Act & Assert
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->repository->findById(999);
    }

    public function test_find_by_slug_returns_post_with_user()
    {
        // Arrange
        $post = Post::factory()->create(['slug' => 'test-slug', 'user_id' => $this->user->id]);

        // Act
        $foundPost = $this->repository->findBySlug('test-slug');

        // Assert
        $this->assertEquals($post->id, $foundPost->id);
        $this->assertEquals('test-slug', $foundPost->slug);
        $this->assertTrue($foundPost->relationLoaded('user'));
    }

    public function test_find_by_slug_throws_exception_for_nonexistent_slug()
    {
        // Act & Assert
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->repository->findBySlug('nonexistent-slug');
    }

    public function test_create_creates_new_post()
    {
        // Arrange
        $data = [
            'title' => 'Test Post',
            'content' => 'Test content',
            'user_id' => $this->user->id,
        ];

        // Act
        $post = $this->repository->create($data);

        // Assert
        $this->assertInstanceOf(Post::class, $post);
        $this->assertEquals('Test Post', $post->title);
        $this->assertEquals('Test content', $post->content);
        $this->assertEquals($this->user->id, $post->user_id);
        $this->assertDatabaseHas('posts', [
            'title' => 'Test Post',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_update_updates_existing_post()
    {
        // Arrange
        $post = Post::factory()->create(['user_id' => $this->user->id]);
        $updateData = [
            'title' => 'Updated Title',
            'content' => 'Updated content',
        ];

        // Act
        $updatedPost = $this->repository->update($post->id, $updateData);

        // Assert
        $this->assertEquals('Updated Title', $updatedPost->title);
        $this->assertEquals('Updated content', $updatedPost->content);
        $this->assertTrue($updatedPost->relationLoaded('user'));
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Updated Title',
            'content' => 'Updated content',
        ]);
    }

    public function test_update_throws_exception_for_nonexistent_post()
    {
        // Act & Assert
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->repository->update(999, ['title' => 'Updated']);
    }

    public function test_delete_deletes_existing_post()
    {
        // Arrange
        $post = Post::factory()->create(['user_id' => $this->user->id]);

        // Act
        $result = $this->repository->delete($post->id);

        // Assert
        $this->assertTrue($result);
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_delete_throws_exception_for_nonexistent_post()
    {
        // Act & Assert
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->repository->delete(999);
    }

    public function test_publish_publishes_draft_post()
    {
        // Arrange
        $post = Post::factory()->create([
            'status' => 'draft',
            'is_published' => false,
            'published_at' => null,
            'user_id' => $this->user->id,
        ]);

        // Act
        $publishedPost = $this->repository->publish($post->id);

        // Assert
        $this->assertEquals('published', $publishedPost->status);
        $this->assertTrue($publishedPost->is_published);
        $this->assertNotNull($publishedPost->published_at);
        $this->assertTrue($publishedPost->relationLoaded('user'));
    }

    public function test_unpublish_unpublishes_published_post()
    {
        // Arrange
        $post = Post::factory()->create([
            'status' => 'published',
            'is_published' => true,
            'published_at' => now(),
            'user_id' => $this->user->id,
        ]);

        // Act
        $unpublishedPost = $this->repository->unpublish($post->id);

        // Assert
        $this->assertEquals('draft', $unpublishedPost->status);
        $this->assertFalse($unpublishedPost->is_published);
        $this->assertTrue($unpublishedPost->relationLoaded('user'));
    }

    public function test_get_published_returns_only_published_posts()
    {
        // Arrange
        Post::factory()->create([
            'status' => 'published',
            'is_published' => true,
            'published_at' => now(),
            'user_id' => $this->user->id,
        ]);
        Post::factory()->create([
            'status' => 'draft',
            'is_published' => false,
            'user_id' => $this->user->id,
        ]);

        // Act
        $publishedPosts = $this->repository->getPublished();

        // Assert
        $this->assertCount(1, $publishedPosts);
        $this->assertEquals('published', $publishedPosts->first()->status);
        $this->assertTrue($publishedPosts->first()->is_published);
    }

    public function test_get_published_supports_pagination()
    {
        // Arrange
        Post::factory()->count(15)->create([
            'status' => 'published',
            'is_published' => true,
            'published_at' => now(),
            'user_id' => $this->user->id,
        ]);

        // Act
        $result = $this->repository->getPublished(['per_page' => 10]);

        // Assert
        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(10, $result->items());
        $this->assertEquals(15, $result->total());
    }

    public function test_get_by_user_returns_posts_for_specific_user()
    {
        // Arrange
        $otherUser = User::factory()->create();
        Post::factory()->count(3)->create(['user_id' => $this->user->id]);
        Post::factory()->count(2)->create(['user_id' => $otherUser->id]);

        // Act
        $userPosts = $this->repository->getByUser($this->user->id);

        // Assert
        $this->assertCount(3, $userPosts);
        foreach ($userPosts as $post) {
            $this->assertEquals($this->user->id, $post->user_id);
        }
    }

    public function test_get_by_category_returns_posts_for_specific_category()
    {
        // Arrange
        Post::factory()->count(2)->create(['category_code' => 'tech', 'user_id' => $this->user->id]);
        Post::factory()->create(['category_code' => 'lifestyle', 'user_id' => $this->user->id]);

        // Act
        $techPosts = $this->repository->getByCategory('tech');

        // Assert
        $this->assertCount(2, $techPosts);
        foreach ($techPosts as $post) {
            $this->assertEquals('tech', $post->category_code);
        }
    }

    public function test_get_by_tag_returns_posts_with_specific_tag()
    {
        // Arrange
        Post::factory()->count(2)->create(['tags' => ['php', 'laravel'], 'user_id' => $this->user->id]);
        Post::factory()->create(['tags' => ['javascript', 'vue'], 'user_id' => $this->user->id]);

        // Act
        $phpPosts = $this->repository->getByTag('php');

        // Assert
        $this->assertCount(2, $phpPosts);
        foreach ($phpPosts as $post) {
            $this->assertContains('php', $post->tags);
        }
    }

    public function test_search_returns_matching_posts()
    {
        // Arrange
        Post::factory()->create(['title' => 'Laravel Tutorial', 'user_id' => $this->user->id]);
        Post::factory()->create(['content' => 'This is about Laravel framework', 'user_id' => $this->user->id]);
        Post::factory()->create(['title' => 'Vue.js Guide', 'user_id' => $this->user->id]);

        // Act
        $results = $this->repository->search('Laravel');

        // Assert
        $this->assertCount(2, $results);
    }

    public function test_generate_unique_slug_returns_base_slug_when_available()
    {
        // Act
        $slug = $this->repository->generateUniqueSlug('test-post');

        // Assert
        $this->assertEquals('test-post', $slug);
    }

    public function test_generate_unique_slug_appends_number_when_slug_exists()
    {
        // Arrange
        Post::factory()->create(['slug' => 'test-post', 'user_id' => $this->user->id]);

        // Act
        $slug = $this->repository->generateUniqueSlug('test-post');

        // Assert
        $this->assertEquals('test-post-1', $slug);
    }

    public function test_generate_unique_slug_handles_multiple_conflicts()
    {
        // Arrange
        Post::factory()->create(['slug' => 'test-post', 'user_id' => $this->user->id]);
        Post::factory()->create(['slug' => 'test-post-1', 'user_id' => $this->user->id]);
        Post::factory()->create(['slug' => 'test-post-2', 'user_id' => $this->user->id]);

        // Act
        $slug = $this->repository->generateUniqueSlug('test-post');

        // Assert
        $this->assertEquals('test-post-3', $slug);
    }

    public function test_generate_unique_slug_excludes_current_post_when_updating()
    {
        // Arrange
        $post = Post::factory()->create(['slug' => 'test-post', 'user_id' => $this->user->id]);

        // Act - Should return same slug since we're updating the same post
        $slug = $this->repository->generateUniqueSlug('test-post', $post);

        // Assert
        $this->assertEquals('test-post', $slug);
    }

    public function test_generate_unique_slug_converts_title_to_slug_format()
    {
        // Act
        $slug = $this->repository->generateUniqueSlug('This is a Test Post Title');

        // Assert
        $this->assertEquals('this-is-a-test-post-title', $slug);
    }
}
