<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ImageControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Disable middleware for testing
        $this->withoutMiddleware([
            \App\Http\Middleware\RequestLogMiddleware::class,
        ]);

        $this->user = User::factory()->create();

        // Use fake storage for testing
        Storage::fake('public');
    }

    public function test_upload_uploads_image_successfully()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $file = UploadedFile::fake()->image('test-image.jpg', 800, 600)->size(1024); // 1MB

        // Act
        $response = $this->postJson('/api/v1/images/upload', [
            'image' => $file,
            'type' => 'content',
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'filename',
                    'path',
                    'url',
                    'size',
                    'mime_type',
                    'type',
                ],
                'message',
                'success',
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Image uploaded successfully',
                'data' => [
                    'type' => 'content',
                    'mime_type' => 'image/jpeg',
                ],
            ]);

        // Verify file was stored
        $responseData = $response->json('data');
        $this->assertTrue(Storage::disk('public')->exists($responseData['path']));
    }

    public function test_upload_uploads_featured_image_successfully()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $file = UploadedFile::fake()->image('featured.jpg', 1200, 800)->size(2048); // 2MB

        // Act
        $response = $this->postJson('/api/v1/images/upload', [
            'image' => $file,
            'type' => 'featured',
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Image uploaded successfully',
                'data' => [
                    'type' => 'featured',
                ],
            ]);

        // Verify file path includes featured type
        $responseData = $response->json('data');
        $this->assertStringContainsString('posts/featured/', $responseData['path']);
        $this->assertTrue(Storage::disk('public')->exists($responseData['path']));
    }

    public function test_upload_defaults_to_content_type_when_type_not_specified()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $file = UploadedFile::fake()->image('default-type.jpg', 600, 400);

        // Act
        $response = $this->postJson('/api/v1/images/upload', [
            'image' => $file,
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'type' => 'content',
                ],
            ]);

        $responseData = $response->json('data');
        $this->assertStringContainsString('posts/content/', $responseData['path']);
    }

    public function test_upload_generates_unique_filename()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $file1 = UploadedFile::fake()->image('same-name.jpg', 600, 400);
        $file2 = UploadedFile::fake()->image('same-name.jpg', 600, 400);

        // Act
        $response1 = $this->postJson('/api/v1/images/upload', ['image' => $file1]);
        $response2 = $this->postJson('/api/v1/images/upload', ['image' => $file2]);

        // Assert
        $response1->assertStatus(200);
        $response2->assertStatus(200);

        $filename1 = $response1->json('data.filename');
        $filename2 = $response2->json('data.filename');

        $this->assertNotEquals($filename1, $filename2);
    }

    public function test_upload_preserves_file_extension()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $jpgFile = UploadedFile::fake()->image('test.jpg', 600, 400);
        $pngFile = UploadedFile::fake()->image('test.png', 600, 400);

        // Act
        $jpgResponse = $this->postJson('/api/v1/images/upload', ['image' => $jpgFile]);
        $pngResponse = $this->postJson('/api/v1/images/upload', ['image' => $pngFile]);

        // Assert
        $jpgFilename = $jpgResponse->json('data.filename');
        $pngFilename = $pngResponse->json('data.filename');

        $this->assertStringEndsWith('.jpg', $jpgFilename);
        $this->assertStringEndsWith('.png', $pngFilename);
    }

    public function test_upload_returns_correct_file_information()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $file = UploadedFile::fake()->image('info-test.jpg', 800, 600)->size(1500); // ~1.5MB

        // Act
        $response = $this->postJson('/api/v1/images/upload', [
            'image' => $file,
            'type' => 'content',
        ]);

        // Assert
        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertArrayHasKey('filename', $data);
        $this->assertArrayHasKey('path', $data);
        $this->assertArrayHasKey('url', $data);
        $this->assertArrayHasKey('size', $data);
        $this->assertArrayHasKey('mime_type', $data);
        $this->assertArrayHasKey('type', $data);

        $this->assertEquals('content', $data['type']);
        $this->assertEquals('image/jpeg', $data['mime_type']);
        $this->assertIsInt($data['size']);
        $this->assertGreaterThan(0, $data['size']);
        $this->assertStringStartsWith('http', $data['url']);
    }

    public function test_upload_validates_required_image_field()
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Act
        $response = $this->postJson('/api/v1/images/upload', [
            'type' => 'content',
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['image']);
    }

    public function test_upload_validates_image_file_type()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $file = UploadedFile::fake()->create('document.pdf', 1024); // PDF file

        // Act
        $response = $this->postJson('/api/v1/images/upload', [
            'image' => $file,
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['image']);
    }

    public function test_upload_validates_image_mime_types()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $txtFile = UploadedFile::fake()->create('test.txt', 1024, 'text/plain');

        // Act
        $response = $this->postJson('/api/v1/images/upload', [
            'image' => $txtFile,
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['image']);
    }

    public function test_upload_validates_max_file_size()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $largeFile = UploadedFile::fake()->image('large.jpg', 2000, 2000)->size(6144); // 6MB

        // Act
        $response = $this->postJson('/api/v1/images/upload', [
            'image' => $largeFile,
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['image']);
    }

    public function test_upload_validates_type_field()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $file = UploadedFile::fake()->image('test.jpg', 600, 400);

        // Act
        $response = $this->postJson('/api/v1/images/upload', [
            'image' => $file,
            'type' => 'invalid-type',
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['type']);
    }

    public function test_upload_accepts_valid_image_formats()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $formats = [
            'jpeg' => UploadedFile::fake()->image('test.jpeg', 600, 400),
            'jpg' => UploadedFile::fake()->image('test.jpg', 600, 400),
            'png' => UploadedFile::fake()->image('test.png', 600, 400),
            'gif' => UploadedFile::fake()->image('test.gif', 600, 400),
        ];

        foreach ($formats as $format => $file) {
            // Act
            $response = $this->postJson('/api/v1/images/upload', [
                'image' => $file,
            ]);

            // Assert
            $response->assertStatus(200, "Format {$format} should be accepted");
        }
    }

    public function test_upload_requires_authentication()
    {
        // Arrange
        $file = UploadedFile::fake()->image('test.jpg', 600, 400);

        // Act
        $response = $this->postJson('/api/v1/images/upload', [
            'image' => $file,
        ]);

        // Assert
        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_delete_deletes_existing_image()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $imagePath = 'posts/content/test-image.jpg';
        Storage::disk('public')->put($imagePath, 'fake image content');

        // Verify file exists
        $this->assertTrue(Storage::disk('public')->exists($imagePath));

        // Act
        $response = $this->deleteJson('/api/v1/images/delete', [
            'path' => $imagePath,
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Image deleted successfully',
            ]);

        // Verify file was deleted
        $this->assertFalse(Storage::disk('public')->exists($imagePath));
    }

    public function test_delete_returns_404_for_nonexistent_image()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $imagePath = 'posts/content/nonexistent-image.jpg';

        // Act
        $response = $this->deleteJson('/api/v1/images/delete', [
            'path' => $imagePath,
        ]);

        // Assert
        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Image not found',
            ]);
    }

    public function test_delete_validates_required_path_field()
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Act
        $response = $this->deleteJson('/api/v1/images/delete', []);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['path']);
    }

    public function test_delete_validates_path_as_string()
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Act
        $response = $this->deleteJson('/api/v1/images/delete', [
            'path' => 123, // Not a string
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['path']);
    }

    public function test_delete_requires_authentication()
    {
        // Act
        $response = $this->deleteJson('/api/v1/images/delete', [
            'path' => 'posts/content/test.jpg',
        ]);

        // Assert
        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_upload_and_delete_integration()
    {
        // Arrange
        Sanctum::actingAs($this->user);
        $file = UploadedFile::fake()->image('integration-test.jpg', 600, 400);

        // Act - Upload
        $uploadResponse = $this->postJson('/api/v1/images/upload', [
            'image' => $file,
        ]);

        // Assert upload successful
        $uploadResponse->assertStatus(200);
        $imagePath = $uploadResponse->json('data.path');
        $this->assertTrue(Storage::disk('public')->exists($imagePath));

        // Act - Delete
        $deleteResponse = $this->deleteJson('/api/v1/images/delete', [
            'path' => $imagePath,
        ]);

        // Assert delete successful
        $deleteResponse->assertStatus(200);
        $this->assertFalse(Storage::disk('public')->exists($imagePath));
    }

    public function test_upload_handles_storage_failure_gracefully()
    {
        // This test would require mocking Storage to fail,
        // which is complex with Laravel's testing framework
        // In a real scenario, you might want to test this with a custom storage driver
        $this->markTestSkipped('Storage failure testing requires complex mocking setup');
    }

    public function test_upload_creates_correct_directory_structure()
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

        $this->assertTrue(Storage::disk('public')->exists($contentPath));
        $this->assertTrue(Storage::disk('public')->exists($featuredPath));
    }
}
