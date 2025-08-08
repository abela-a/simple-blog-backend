<?php

namespace Tests\Unit;

use App\Http\Requests\UpdatePostRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UpdatePostRequestTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_authorize_returns_true_when_user_is_authenticated()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $request = new UpdatePostRequest;

        // Act
        $result = $request->authorize();

        // Assert
        $this->assertTrue($result);
    }

    public function test_authorize_returns_false_when_user_is_not_authenticated()
    {
        // Arrange
        Auth::logout();
        $request = new UpdatePostRequest;

        // Act
        $result = $request->authorize();

        // Assert
        $this->assertFalse($result);
    }

    public function test_validation_passes_with_valid_data()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'title' => 'Updated Post Title',
            'content' => 'This is updated content for the post.',
            'excerpt' => 'Updated excerpt',
            'tags' => ['php', 'laravel', 'updated'],
            'category_code' => 'updated-tech',
            'featured_image' => 'https://example.com/updated-image.jpg',
            'meta_title' => 'Updated Meta Title',
            'meta_description' => 'Updated meta description',
            'meta_keywords' => ['updated', 'seo', 'keywords'],
            'status' => 'published',
            'is_published' => true,
            'published_at' => '2024-01-01 00:00:00',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function test_validation_passes_with_partial_data()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'title' => 'Updated Title Only',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function test_validation_passes_when_title_and_content_are_missing()
    {
        // Arrange - Update requests don't require title and content like store requests
        $request = new UpdatePostRequest;
        $data = [
            'excerpt' => 'Just updating excerpt',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function test_validation_fails_when_title_is_empty_but_present()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'title' => '',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('title', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_content_is_empty_but_present()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'content' => '',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('content', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_title_exceeds_max_length()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'title' => str_repeat('a', 256), // 256 characters
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('title', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_slug_exceeds_max_length()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'slug' => str_repeat('a', 256), // 256 characters
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('slug', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_excerpt_exceeds_max_length()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'excerpt' => str_repeat('a', 501), // 501 characters
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('excerpt', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_tags_is_not_array()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'tags' => 'not-an-array',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('tags', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_tag_exceeds_max_length()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'tags' => [str_repeat('a', 51)], // 51 characters
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('tags.0', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_category_code_exceeds_max_length()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'category_code' => str_repeat('a', 51), // 51 characters
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('category_code', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_featured_image_exceeds_max_length()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'featured_image' => str_repeat('a', 256), // 256 characters
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('featured_image', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_meta_title_exceeds_max_length()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'meta_title' => str_repeat('a', 256), // 256 characters
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('meta_title', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_meta_description_exceeds_max_length()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'meta_description' => str_repeat('a', 161), // 161 characters
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('meta_description', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_meta_keywords_is_not_array()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'meta_keywords' => 'not-an-array',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('meta_keywords', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_meta_keyword_exceeds_max_length()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'meta_keywords' => [str_repeat('a', 51)], // 51 characters
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('meta_keywords.0', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_status_is_invalid()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'status' => 'invalid-status',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('status', $validator->errors()->toArray());
    }

    public function test_validation_passes_with_valid_status_values()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $validStatuses = ['draft', 'published', 'archived'];

        foreach ($validStatuses as $status) {
            $data = [
                'status' => $status,
            ];

            // Act
            $validator = Validator::make($data, $request->rules());

            // Assert
            $this->assertFalse($validator->fails(), "Status '{$status}' should be valid");
        }
    }

    public function test_validation_fails_when_is_published_is_not_boolean()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'is_published' => 'not-a-boolean',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('is_published', $validator->errors()->toArray());
    }

    public function test_validation_fails_when_published_at_is_not_valid_date()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'published_at' => 'not-a-date',
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('published_at', $validator->errors()->toArray());
    }

    public function test_validation_passes_with_null_optional_fields()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'slug' => null,
            'excerpt' => null,
            'tags' => null,
            'category_code' => null,
            'featured_image' => null,
            'meta_title' => null,
            'meta_description' => null,
            'meta_keywords' => null,
            'status' => null,
            'is_published' => null,
            'published_at' => null,
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function test_validation_passes_with_empty_arrays()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'tags' => [],
            'meta_keywords' => [],
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());
    }

    public function test_validation_passes_with_boolean_values()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $data = [
            'is_published' => true,
        ];

        // Act
        $validator = Validator::make($data, $request->rules());

        // Assert
        $this->assertFalse($validator->fails());

        // Test with false
        $data['is_published'] = false;
        $validator = Validator::make($data, $request->rules());
        $this->assertFalse($validator->fails());
    }

    public function test_validation_passes_with_valid_date_formats()
    {
        // Arrange
        $request = new UpdatePostRequest;
        $validDates = [
            '2024-01-01',
            '2024-01-01 12:00:00',
            '2024-12-31T23:59:59Z',
        ];

        foreach ($validDates as $date) {
            $data = [
                'published_at' => $date,
            ];

            // Act
            $validator = Validator::make($data, $request->rules());

            // Assert
            $this->assertFalse($validator->fails(), "Date '{$date}' should be valid");
        }
    }
}
