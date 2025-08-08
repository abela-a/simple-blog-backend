<?php

namespace Tests\Unit;

use App\Http\Controllers\ImageController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ImageValidationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected ImageController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->controller = new ImageController;
        Storage::fake('public');
    }

    public function test_upload_validation_rules()
    {
        // Arrange
        $validData = [
            'image' => UploadedFile::fake()->image('test.jpg', 600, 400)->size(1024),
            'type' => 'content',
        ];

        $invalidData = [
            'image' => 'not-a-file',
            'type' => 'invalid-type',
        ];

        // Act - Valid data
        $request = Request::create('/upload', 'POST', $validData);
        $request->files->set('image', $validData['image']);

        // Manually validate since we're testing controller logic
        $validator = Validator::make([
            'image' => $validData['image'],
            'type' => $validData['type'],
        ], [
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'type' => 'nullable|string|in:featured,content',
        ]);

        // Assert valid data passes
        $this->assertFalse($validator->fails());

        // Act - Invalid data
        $invalidValidator = Validator::make($invalidData, [
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'type' => 'nullable|string|in:featured,content',
        ]);

        // Assert invalid data fails
        $this->assertTrue($invalidValidator->fails());
        $this->assertArrayHasKey('image', $invalidValidator->errors()->toArray());
        $this->assertArrayHasKey('type', $invalidValidator->errors()->toArray());
    }

    public function test_upload_validates_image_file_types()
    {
        // Arrange
        $validTypes = ['jpeg', 'jpg', 'png', 'gif', 'webp'];
        $invalidFile = UploadedFile::fake()->create('document.pdf', 1024);

        foreach ($validTypes as $type) {
            // Act
            $file = UploadedFile::fake()->image("test.{$type}", 600, 400);
            $validator = Validator::make(['image' => $file], [
                'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            ]);

            // Assert
            $this->assertFalse($validator->fails(), "File type {$type} should be valid");
        }

        // Test invalid file type
        $invalidValidator = Validator::make(['image' => $invalidFile], [
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        $this->assertTrue($invalidValidator->fails());
    }

    public function test_upload_validates_file_size_limit()
    {
        // Arrange - File larger than 5MB (5120KB)
        $largeFile = UploadedFile::fake()->image('large.jpg', 2000, 2000)->size(6000); // 6MB

        // Act
        $validator = Validator::make(['image' => $largeFile], [
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('image', $validator->errors()->toArray());
    }

    public function test_upload_validates_type_enum_values()
    {
        // Arrange
        $validTypes = ['featured', 'content'];
        $invalidType = 'invalid-type';

        foreach ($validTypes as $type) {
            // Act
            $validator = Validator::make(['type' => $type], [
                'type' => 'nullable|string|in:featured,content',
            ]);

            // Assert
            $this->assertFalse($validator->fails(), "Type {$type} should be valid");
        }

        // Test invalid type
        $invalidValidator = Validator::make(['type' => $invalidType], [
            'type' => 'nullable|string|in:featured,content',
        ]);

        $this->assertTrue($invalidValidator->fails());
    }

    public function test_delete_validation_rules()
    {
        // Arrange
        $validData = ['path' => 'posts/content/test-image.jpg'];
        $invalidData = ['path' => 123]; // Not a string

        // Act - Valid data
        $validator = Validator::make($validData, [
            'path' => 'required|string',
        ]);

        // Assert valid data passes
        $this->assertFalse($validator->fails());

        // Act - Invalid data
        $invalidValidator = Validator::make($invalidData, [
            'path' => 'required|string',
        ]);

        // Assert invalid data fails
        $this->assertTrue($invalidValidator->fails());
        $this->assertArrayHasKey('path', $invalidValidator->errors()->toArray());
    }

    public function test_delete_validates_required_path()
    {
        // Arrange
        $emptyData = [];

        // Act
        $validator = Validator::make($emptyData, [
            'path' => 'required|string',
        ]);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('path', $validator->errors()->toArray());
    }

    public function test_upload_response_structure()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $file = UploadedFile::fake()->image('test.jpg', 600, 400)->size(1024);

        // Act
        $response = $this->postJson('/api/v1/images/upload', [
            'image' => $file,
            'type' => 'content',
        ]);

        // Assert
        $response->assertStatus(200);
        $data = $response->json('data');

        // Check all required response fields are present
        $requiredFields = ['filename', 'path', 'url', 'size', 'mime_type', 'type'];
        foreach ($requiredFields as $field) {
            $this->assertArrayHasKey($field, $data, "Response should contain {$field}");
        }

        // Check data types
        $this->assertIsString($data['filename']);
        $this->assertIsString($data['path']);
        $this->assertIsString($data['url']);
        $this->assertIsInt($data['size']);
        $this->assertIsString($data['mime_type']);
        $this->assertIsString($data['type']);

        // Check specific values
        $this->assertEquals('content', $data['type']);
        $this->assertEquals('image/jpeg', $data['mime_type']);
        $this->assertStringStartsWith('http', $data['url']);
        $this->assertStringContainsString('posts/content/', $data['path']);
        $this->assertStringEndsWith('.jpg', $data['filename']);
    }

    public function test_upload_generates_uuid_filename()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $file1 = UploadedFile::fake()->image('same-name.jpg', 600, 400);
        $file2 = UploadedFile::fake()->image('same-name.jpg', 600, 400);

        // Act
        $response1 = $this->postJson('/api/v1/images/upload', ['image' => $file1]);
        $response2 = $this->postJson('/api/v1/images/upload', ['image' => $file2]);

        // Assert
        $filename1 = $response1->json('data.filename');
        $filename2 = $response2->json('data.filename');

        $this->assertNotEquals($filename1, $filename2);

        // Check UUID format (36 characters + extension)
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.jpg$/',
            $filename1
        );
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.jpg$/',
            $filename2
        );
    }

    public function test_upload_preserves_original_extension()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $extensions = ['jpg', 'png', 'gif'];

        foreach ($extensions as $ext) {
            // Act
            $file = UploadedFile::fake()->image("test.{$ext}", 600, 400);
            $response = $this->postJson('/api/v1/images/upload', ['image' => $file]);

            // Assert
            $filename = $response->json('data.filename');
            $this->assertStringEndsWith(".{$ext}", $filename);
        }
    }

    public function test_upload_creates_correct_storage_path()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $contentFile = UploadedFile::fake()->image('content.jpg', 600, 400);
        $featuredFile = UploadedFile::fake()->image('featured.jpg', 600, 400);

        // Act
        $contentResponse = $this->postJson('/api/v1/images/upload', [
            'image' => $contentFile,
            'type' => 'content',
        ]);

        $featuredResponse = $this->postJson('/api/v1/images/upload', [
            'image' => $featuredFile,
            'type' => 'featured',
        ]);

        // Assert
        $contentPath = $contentResponse->json('data.path');
        $featuredPath = $featuredResponse->json('data.path');

        $this->assertStringStartsWith('posts/content/', $contentPath);
        $this->assertStringStartsWith('posts/featured/', $featuredPath);
    }

    public function test_upload_defaults_type_to_content()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $file = UploadedFile::fake()->image('test.jpg', 600, 400);

        // Act - Don't specify type
        $response = $this->postJson('/api/v1/images/upload', [
            'image' => $file,
        ]);

        // Assert
        $response->assertStatus(200);
        $this->assertEquals('content', $response->json('data.type'));
        $this->assertStringContainsString('posts/content/', $response->json('data.path'));
    }

    public function test_delete_response_structure()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $imagePath = 'posts/content/test-image.jpg';
        Storage::disk('public')->put($imagePath, 'fake content');

        // Act
        $response = $this->deleteJson('/api/v1/images/delete', [
            'path' => $imagePath,
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Image deleted successfully',
                'data' => null,
            ]);
    }

    public function test_file_size_validation_with_boundary_values()
    {
        // Test exactly at the limit (5120KB = 5MB)
        $exactLimitFile = UploadedFile::fake()->image('exact.jpg', 2000, 2000)->size(5120);
        $validator = Validator::make(['image' => $exactLimitFile], [
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);
        $this->assertFalse($validator->fails(), 'File at exact size limit should pass');

        // Test just over the limit
        $overLimitFile = UploadedFile::fake()->image('over.jpg', 2000, 2000)->size(5121);
        $validator = Validator::make(['image' => $overLimitFile], [
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);
        $this->assertTrue($validator->fails(), 'File over size limit should fail');
    }
}
