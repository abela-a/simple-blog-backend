<?php

namespace Tests\Unit;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PostModelTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->post = Post::factory()->create([
            'user_id' => $this->user->id,
            'title' => 'Test Post',
            'content' => 'This is a test post content with enough words to test reading time calculation.',
            'status' => 'draft',
        ]);
    }

    public function test_post_has_correct_fillable_attributes()
    {
        // Arrange
        $fillable = [
            'slug',
            'title',
            'content',
            'excerpt',
            'tags',
            'category_code',
            'user_id',
            'is_published',
            'published_at',
            'featured_image',
            'meta_title',
            'meta_description',
            'meta_keywords',
            'reading_time',
            'status',
        ];

        // Act
        $postFillable = (new Post)->getFillable();

        // Assert
        $this->assertEquals($fillable, $postFillable);
    }

    public function test_post_has_correct_casts()
    {
        // Arrange
        $expectedCasts = [
            'tags' => 'array',
            'meta_keywords' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'reading_time' => 'integer',
        ];

        // Act
        $postCasts = (new Post)->getCasts();

        // Assert
        foreach ($expectedCasts as $key => $expectedCast) {
            $this->assertArrayHasKey($key, $postCasts);
            $this->assertEquals($expectedCast, $postCasts[$key]);
        }
    }

    public function test_post_belongs_to_user()
    {
        // Act
        $relationship = $this->post->user();

        // Assert
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $relationship);
        $this->assertEquals(User::class, $relationship->getRelated()::class);
        $this->assertEquals($this->user->id, $this->post->user->id);
    }

    public function test_post_automatically_generates_slug_from_title_when_creating()
    {
        // Arrange
        $title = 'This is a Test Post Title';
        $expectedSlug = 'this-is-a-test-post-title';

        // Act
        $post = Post::create([
            'title' => $title,
            'content' => 'Test content',
            'user_id' => $this->user->id,
        ]);

        // Assert
        $this->assertEquals($expectedSlug, $post->slug);
    }

    public function test_post_uses_provided_slug_when_creating()
    {
        // Arrange
        $title = 'Test Post';
        $customSlug = 'custom-slug';

        // Act
        $post = Post::create([
            'title' => $title,
            'slug' => $customSlug,
            'content' => 'Test content',
            'user_id' => $this->user->id,
        ]);

        // Assert
        $this->assertEquals($customSlug, $post->slug);
    }

    public function test_post_automatically_generates_excerpt_from_content_when_creating()
    {
        // Arrange
        $content = 'This is a very long content that should be truncated to create an excerpt. '.
                  'This content has more than 150 characters so it should be cut off at some point.';

        // Act
        $post = Post::create([
            'title' => 'Test Post',
            'content' => $content,
            'user_id' => $this->user->id,
        ]);

        // Assert
        $this->assertNotNull($post->excerpt);
        $this->assertTrue(strlen($post->excerpt) <= 153); // Str::limit adds "..." which makes it 153
        $this->assertStringStartsWith('This is a very long content', $post->excerpt);
    }

    public function test_post_uses_provided_excerpt_when_creating()
    {
        // Arrange
        $content = 'This is the full content';
        $customExcerpt = 'This is a custom excerpt';

        // Act
        $post = Post::create([
            'title' => 'Test Post',
            'content' => $content,
            'excerpt' => $customExcerpt,
            'user_id' => $this->user->id,
        ]);

        // Assert
        $this->assertEquals($customExcerpt, $post->excerpt);
    }

    public function test_post_calculates_reading_time_when_creating()
    {
        // Arrange
        $words = str_repeat('word ', 400); // 400 words
        $expectedReadingTime = 2; // 400 words / 200 wpm = 2 minutes

        // Act
        $post = Post::create([
            'title' => 'Test Post',
            'content' => $words,
            'user_id' => $this->user->id,
        ]);

        // Assert
        $this->assertEquals($expectedReadingTime, $post->reading_time);
    }

    public function test_post_reading_time_minimum_is_one_minute()
    {
        // Arrange
        $shortContent = 'Short content';

        // Act
        $post = Post::create([
            'title' => 'Test Post',
            'content' => $shortContent,
            'user_id' => $this->user->id,
        ]);

        // Assert
        $this->assertEquals(1, $post->reading_time);
    }

    public function test_post_updates_excerpt_when_content_changes_and_excerpt_is_empty()
    {
        // Arrange
        $newContent = 'This is updated content that should generate a new excerpt automatically.';
        $this->post->excerpt = null;
        $this->post->save();

        // Act
        $this->post->update(['content' => $newContent]);

        // Assert
        $this->assertNotNull($this->post->excerpt);
        $this->assertStringStartsWith('This is updated content', $this->post->excerpt ?? '');
    }

    public function test_post_does_not_update_excerpt_when_content_changes_and_excerpt_exists()
    {
        // Arrange
        $originalExcerpt = 'Original excerpt';
        $this->post->excerpt = $originalExcerpt;
        $this->post->save();

        // Act
        $this->post->update(['content' => 'New content']);

        // Assert
        $this->assertEquals($originalExcerpt, $this->post->excerpt);
    }

    public function test_post_updates_reading_time_when_content_changes()
    {
        // Arrange
        $originalReadingTime = $this->post->reading_time;
        $longContent = str_repeat('word ', 600); // 600 words = 3 minutes

        // Act
        $this->post->update(['content' => $longContent]);

        // Assert
        $this->assertNotEquals($originalReadingTime, $this->post->reading_time);
        $this->assertEquals(3, $this->post->reading_time);
    }

    public function test_scope_published_filters_published_posts()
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
            'published_at' => null,
        ]);

        // Act
        $publishedPosts = Post::published()->get();

        // Assert
        $this->assertCount(1, $publishedPosts);
        $this->assertEquals('published', $publishedPosts->first()->status);
        $this->assertTrue($publishedPosts->first()->is_published);
        $this->assertNotNull($publishedPosts->first()->published_at);
    }

    public function test_scope_draft_filters_draft_posts()
    {
        // Arrange
        Post::factory()->create(['status' => 'draft']);
        Post::factory()->create(['status' => 'published']);

        // Act
        $draftPosts = Post::draft()->get();

        // Assert
        $this->assertCount(2, $draftPosts); // Including the post from setUp
        foreach ($draftPosts as $post) {
            $this->assertEquals('draft', $post->status);
        }
    }

    public function test_scope_by_category_filters_by_category_code()
    {
        // Arrange - Create fresh posts for this test to avoid interference from setUp post
        Post::query()->delete(); // Clear all posts first

        Post::factory()->create(['category_code' => 'tech']);
        Post::factory()->create(['category_code' => 'lifestyle']);
        Post::factory()->create(['category_code' => 'tech']);

        // Act
        $techPosts = Post::byCategory('tech')->get();

        // Assert
        $this->assertCount(2, $techPosts);
        foreach ($techPosts as $post) {
            $this->assertEquals('tech', $post->category_code);
        }
    }

    public function test_scope_by_tag_filters_by_tag()
    {
        // Arrange - Create fresh posts for this test to avoid interference from setUp post
        Post::query()->delete(); // Clear all posts first

        Post::factory()->create(['tags' => ['php', 'laravel']]);
        Post::factory()->create(['tags' => ['javascript', 'vue']]);
        Post::factory()->create(['tags' => ['php', 'symfony']]);

        // Act
        $phpPosts = Post::byTag('php')->get();

        // Assert
        $this->assertCount(2, $phpPosts);
        foreach ($phpPosts as $post) {
            $this->assertContains('php', $post->tags);
        }
    }

    public function test_scope_search_filters_by_title()
    {
        // Arrange
        Post::factory()->create(['title' => 'Laravel Tutorial']);
        Post::factory()->create(['title' => 'Vue.js Guide']);
        Post::factory()->create(['title' => 'Laravel Tips']);

        // Act
        $results = Post::search('Laravel')->get();

        // Assert
        $this->assertCount(2, $results);
        foreach ($results as $post) {
            $this->assertStringContainsString('Laravel', $post->title);
        }
    }

    public function test_scope_search_filters_by_content()
    {
        // Arrange
        Post::factory()->create(['content' => 'This post is about Laravel framework']);
        Post::factory()->create(['content' => 'This post is about Vue.js framework']);

        // Act
        $results = Post::search('Laravel')->get();

        // Assert
        $this->assertCount(1, $results);
        $this->assertStringContainsString('Laravel', $results->first()->content);
    }

    public function test_scope_search_filters_by_excerpt()
    {
        // Arrange
        Post::factory()->create(['excerpt' => 'Laravel is a PHP framework']);
        Post::factory()->create(['excerpt' => 'Vue.js is a JavaScript framework']);

        // Act
        $results = Post::search('Laravel')->get();

        // Assert
        $this->assertCount(1, $results);
        $this->assertStringContainsString('Laravel', $results->first()->excerpt);
    }

    public function test_is_published_accessor_returns_correct_value()
    {
        // Arrange
        $publishedPost = Post::factory()->create([
            'status' => 'published',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $draftPost = Post::factory()->create([
            'status' => 'draft',
            'is_published' => false,
            'published_at' => null,
        ]);

        // Act & Assert
        $this->assertTrue($publishedPost->is_published);
        $this->assertFalse($draftPost->is_published);
    }

    public function test_route_key_name_is_slug()
    {
        // Act
        $routeKeyName = $this->post->getRouteKeyName();

        // Assert
        $this->assertEquals('slug', $routeKeyName);
    }

    public function test_title_mutator_sets_meta_title_when_empty()
    {
        // Arrange
        $title = 'New Post Title';

        // Act
        $post = new Post;
        $post->setAttribute('title', $title);

        // Assert
        $this->assertEquals($title, $post->title);
        $this->assertEquals($title, $post->meta_title);
    }

    public function test_title_mutator_does_not_override_existing_meta_title()
    {
        // Arrange
        $title = 'New Post Title';
        $existingMetaTitle = 'Existing Meta Title';

        // Act
        $post = new Post;
        $post->setAttribute('meta_title', $existingMetaTitle);
        $post->setAttribute('title', $title);

        // Assert
        $this->assertEquals($title, $post->title);
        $this->assertEquals($existingMetaTitle, $post->meta_title);
    }

    public function test_status_mutator_sets_published_fields_when_published()
    {
        // Arrange
        $post = Post::factory()->create([
            'status' => 'draft',
            'is_published' => false,
            'published_at' => null,
        ]);

        // Act
        $post->status = 'published';
        $post->save();

        // Assert
        $this->assertEquals('published', $post->status);
        $this->assertTrue($post->is_published);
        $this->assertNotNull($post->published_at);
    }

    public function test_tags_are_cast_to_array()
    {
        // Arrange
        $tags = ['php', 'laravel', 'backend'];

        // Act
        $post = Post::factory()->create(['tags' => $tags]);

        // Assert
        $this->assertIsArray($post->tags);
        $this->assertEquals($tags, $post->tags);
    }

    public function test_meta_keywords_are_cast_to_array()
    {
        // Arrange
        $keywords = ['web development', 'php', 'tutorial'];

        // Act
        $post = Post::factory()->create(['meta_keywords' => $keywords]);

        // Assert
        $this->assertIsArray($post->meta_keywords);
        $this->assertEquals($keywords, $post->meta_keywords);
    }

    public function test_published_at_is_cast_to_datetime()
    {
        // Arrange
        $publishedAt = now();

        // Act
        $post = Post::factory()->create(['published_at' => $publishedAt]);

        // Assert
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $post->published_at);
    }

    public function test_is_published_is_cast_to_boolean()
    {
        // Arrange & Act - For a post to be truly published, it needs status='published' AND published_at set
        $publishedPost = Post::factory()->create([
            'is_published' => 1,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $unpublishedPost = Post::factory()->create([
            'is_published' => 0,
            'status' => 'draft',
            'published_at' => null,
        ]);

        // Assert
        $this->assertTrue($publishedPost->is_published);
        $this->assertIsBool($publishedPost->is_published);
        $this->assertFalse($unpublishedPost->is_published);
        $this->assertIsBool($unpublishedPost->is_published);
    }

    public function test_reading_time_is_cast_to_integer()
    {
        // Act - Test that reading_time is cast to integer
        $post = Post::create([
            'title' => 'Test Post',
            'content' => 'Some basic content here.',
            'user_id' => $this->user->id,
        ]);

        // Assert
        $this->assertIsInt($post->reading_time);
        $this->assertGreaterThan(0, $post->reading_time);
    }

    public function test_post_factory_creates_valid_post()
    {
        // Act
        $post = Post::factory()->create();

        // Assert
        $this->assertInstanceOf(Post::class, $post);
        $this->assertNotNull($post->title);
        $this->assertNotNull($post->content);
        $this->assertNotNull($post->slug);
        $this->assertNotNull($post->user_id);
        $this->assertIsInt($post->reading_time);
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
        ]);
    }

    public function test_post_factory_can_override_attributes()
    {
        // Act
        $post = Post::factory()->create([
            'title' => 'Custom Title',
            'status' => 'published',
            'is_published' => true,
        ]);

        // Assert
        $this->assertEquals('Custom Title', $post->title);
        $this->assertEquals('published', $post->status);
        $this->assertTrue($post->is_published);
    }

    public function test_post_can_be_filled()
    {
        // Arrange
        $attributes = [
            'title' => 'Fillable Test',
            'content' => 'Fillable content',
            'slug' => 'fillable-test',
            'status' => 'draft',
            'user_id' => $this->user->id,
        ];

        // Act
        $post = new Post;
        $post->fill($attributes);

        // Assert
        $this->assertEquals('Fillable Test', $post->title);
        $this->assertEquals('Fillable content', $post->content);
        $this->assertEquals('fillable-test', $post->slug);
        $this->assertEquals('draft', $post->status);
        $this->assertEquals($this->user->id, $post->user_id);
    }
}
