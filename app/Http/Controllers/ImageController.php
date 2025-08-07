<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Image',
    description: 'API endpoints for managing images',
)]
class ImageController extends Controller
{
    #[
        OA\Post(
            path: '/images/upload',
            tags: ['Image'],
            summary: 'Upload an image',
            description: 'Upload an image file for posts or other content.',
            operationId: 'image.upload',
            requestBody: new OA\RequestBody(
                required: true,
                content: new OA\MediaType(
                    mediaType: 'multipart/form-data',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['image'],
                        properties: [
                            new OA\Property(
                                property: 'image',
                                type: 'string',
                                format: 'binary',
                                description: 'Image file to upload (max 5MB)'
                            ),
                            new OA\Property(
                                property: 'type',
                                type: 'string',
                                enum: ['featured', 'content'],
                                default: 'content',
                                description: 'Type of image upload'
                            ),
                        ]
                    )
                )
            ),
            responses: [
                new OA\Response(response: Response::HTTP_OK, description: 'Image uploaded successfully'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Validation errors'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
            security: [['sanctum' => []]]
        )
    ]
    public function upload(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120', // 5MB max
            'type' => 'nullable|string|in:featured,content',
        ]);

        try {
            $image = $request->file('image');
            $type = $request->get('type', 'content');

            $filename = Str::uuid().'.'.$image->getClientOriginalExtension();

            $path = "posts/{$type}/".$filename;

            $storedPath = Storage::disk('public')->put($path, file_get_contents($image));

            if (! $storedPath) {
                return ApiResponse::error('Failed to upload image', 500);
            }

            $url = asset('storage/'.$storedPath);

            return ApiResponse::success([
                'filename' => $filename,
                'path' => $storedPath,
                'url' => $url,
                'size' => $image->getSize(),
                'mime_type' => $image->getMimeType(),
                'type' => $type,
            ], 'Image uploaded successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to upload image: '.$e->getMessage(), 500);
        }
    }

    #[
        OA\Delete(
            path: '/images/delete',
            tags: ['Image'],
            summary: 'Delete an image',
            description: 'Delete an uploaded image file.',
            operationId: 'image.delete',
            requestBody: new OA\RequestBody(
                required: true,
                content: new OA\MediaType(
                    mediaType: 'application/json',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['path'],
                        properties: [
                            new OA\Property(
                                property: 'path',
                                type: 'string',
                                description: 'Path of the image to delete'
                            ),
                        ],
                        example: [
                            'path' => 'posts/content/image-uuid.jpg',
                        ]
                    )
                )
            ),
            responses: [
                new OA\Response(response: Response::HTTP_OK, description: 'Image deleted successfully'),
                new OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Image not found'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Validation errors'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
            security: [['sanctum' => []]]
        )
    ]
    public function delete(Request $request)
    {
        $request->validate([
            'path' => 'required|string',
        ]);

        try {
            $path = $request->get('path');

            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);

                return ApiResponse::success(null, 'Image deleted successfully');
            }

            return ApiResponse::error('Image not found', 404);
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to delete image: '.$e->getMessage(), 500);
        }
    }
}
