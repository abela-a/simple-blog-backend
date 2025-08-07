<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Http\Resources\PostCollection;
use App\Http\Resources\PostResource;
use App\Interfaces\PostRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Post',
    description: 'API endpoints for managing blog posts',
)]
class PostController extends Controller
{
    protected $postRepository;

    public function __construct(PostRepositoryInterface $postRepository)
    {
        $this->postRepository = $postRepository;
    }

    #[
        OA\Get(
            path: '/posts',
            tags: ['Post'],
            summary: 'Get all posts',
            description: 'Get all posts with optional query parameters to filter, sort, and search posts.',
            operationId: 'post.index',
            parameters: [
                new OA\Parameter(
                    name: 'search',
                    in: 'query',
                    description: 'Search posts by title, content, or excerpt',
                    required: false,
                    schema: new OA\Schema(type: 'string'),
                ),
                new OA\Parameter(
                    name: 'category',
                    in: 'query',
                    description: 'Filter posts by category code',
                    required: false,
                    schema: new OA\Schema(type: 'string'),
                ),
                new OA\Parameter(
                    name: 'tag',
                    in: 'query',
                    description: 'Filter posts by tag',
                    required: false,
                    schema: new OA\Schema(type: 'string'),
                ),
                new OA\Parameter(
                    name: 'status',
                    in: 'query',
                    description: 'Filter posts by status',
                    required: false,
                    schema: new OA\Schema(type: 'string', enum: ['draft', 'published', 'archived']),
                ),
                new OA\Parameter(
                    name: 'user_id',
                    in: 'query',
                    description: 'Filter posts by user ID',
                    required: false,
                    schema: new OA\Schema(type: 'integer'),
                ),
                new OA\Parameter(
                    name: 'published',
                    in: 'query',
                    description: 'Filter only published posts',
                    required: false,
                    schema: new OA\Schema(type: 'boolean'),
                ),
                new OA\Parameter(
                    name: 'sort_by',
                    in: 'query',
                    description: 'Sort posts by field',
                    required: false,
                    schema: new OA\Schema(type: 'string', default: 'created_at'),
                ),
                new OA\Parameter(
                    name: 'sort_order',
                    in: 'query',
                    description: 'Sort order',
                    required: false,
                    schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'desc'),
                ),
                new OA\Parameter(
                    name: 'per_page',
                    in: 'query',
                    description: 'Number of posts per page',
                    required: false,
                    schema: new OA\Schema(type: 'integer', default: 15),
                ),
            ],
            responses: [
                new OA\Response(response: Response::HTTP_OK, description: 'Posts retrieved successfully'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
            security: [['sanctum' => []]]
        ),
    ]
    public function index(Request $request)
    {
        try {
            $filters = [
                'search' => $request->get('search'),
                'category' => $request->get('category'),
                'tag' => $request->get('tag'),
                'status' => $request->get('status'),
                'user_id' => $request->get('user_id'),
                'published' => $request->boolean('published'),
                'sort_by' => $request->get('sort_by', 'created_at'),
                'sort_order' => $request->get('sort_order', 'desc'),
                'per_page' => $request->get('per_page', 15),
            ];

            $posts = $this->postRepository->all($filters);

            return ApiResponse::success(new PostCollection($posts), 'Posts retrieved successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve posts', 500);
        }
    }

    #[
        OA\Post(
            path: '/posts',
            tags: ['Post'],
            summary: 'Create a new post',
            description: 'Create a new blog post with the provided data.',
            operationId: 'post.store',
            requestBody: new OA\RequestBody(
                required: true,
                content: new OA\MediaType(
                    mediaType: 'application/json',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['title', 'content'],
                        properties: [
                            new OA\Property(property: 'title', type: 'string', maxLength: 255),
                            new OA\Property(property: 'slug', type: 'string', maxLength: 255, nullable: true),
                            new OA\Property(property: 'content', type: 'string'),
                            new OA\Property(property: 'excerpt', type: 'string', maxLength: 500, nullable: true),
                            new OA\Property(property: 'tags', type: 'array', items: new OA\Items(type: 'string'), nullable: true),
                            new OA\Property(property: 'category_code', type: 'string', maxLength: 50, nullable: true),
                            new OA\Property(property: 'featured_image', type: 'string', maxLength: 255, nullable: true),
                            new OA\Property(property: 'meta_title', type: 'string', maxLength: 255, nullable: true),
                            new OA\Property(property: 'meta_description', type: 'string', maxLength: 160, nullable: true),
                            new OA\Property(property: 'meta_keywords', type: 'array', items: new OA\Items(type: 'string'), nullable: true),
                            new OA\Property(property: 'status', type: 'string', enum: ['draft', 'published', 'archived'], nullable: true),
                            new OA\Property(property: 'is_published', type: 'boolean', nullable: true),
                            new OA\Property(property: 'published_at', type: 'string', format: 'date-time', nullable: true),
                        ],
                        example: [
                            'title' => 'My First Blog Post',
                            'content' => 'This is the content of my first blog post...',
                            'excerpt' => 'A brief excerpt of the post',
                            'tags' => ['laravel', 'php', 'backend'],
                            'category_code' => 'tech',
                            'featured_image' => 'https://example.com/image.jpg',
                            'status' => 'draft',
                        ],
                    )
                )
            ),
            responses: [
                new OA\Response(response: Response::HTTP_CREATED, description: 'Post created successfully'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Validation errors'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
            security: [['sanctum' => []]]
        )
    ]
    public function store(StorePostRequest $request)
    {
        try {
            $data = $request->validated();

            $data['user_id'] = Auth::id();
            $data['slug'] = $this->postRepository->generateUniqueSlug($data['title']);

            $post = $this->postRepository->create($data);

            return ApiResponse::success(new PostResource($post), 'Post created successfully', 201);
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to create post: '.$e->getMessage(), 500);
        }
    }

    #[
        OA\Get(
            path: '/posts/{slugOrId}',
            tags: ['Post'],
            summary: 'Get post by slug or ID',
            description: 'Get a specific post by its slug or ID.',
            operationId: 'post.show',
            parameters: [
                new OA\Parameter(
                    name: 'slugOrId',
                    in: 'path',
                    description: 'Post slug or ID',
                    required: true,
                    schema: new OA\Schema(type: 'string'),
                ),
            ],
            responses: [
                new OA\Response(response: Response::HTTP_OK, description: 'Post retrieved successfully'),
                new OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Post not found'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
        ),
    ]
    public function show($slugOrId)
    {
        try {
            if (is_numeric($slugOrId)) {
                $post = $this->postRepository->findById($slugOrId);
            } else {
                $post = $this->postRepository->findBySlug($slugOrId);
            }

            return ApiResponse::success(new PostResource($post), 'Post retrieved successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Post not found', 404);
        }
    }

    #[
        OA\Get(
            path: '/posts/{slugOrId}/public',
            tags: ['Post'],
            summary: 'Get published post (public)',
            description: 'Get a specific published post by its slug or ID. This is a public endpoint.',
            operationId: 'post.showPublic',
            parameters: [
                new OA\Parameter(
                    name: 'slugOrId',
                    in: 'path',
                    description: 'Post slug or ID',
                    required: true,
                    schema: new OA\Schema(type: 'string'),
                ),
            ],
            responses: [
                new OA\Response(response: Response::HTTP_OK, description: 'Post retrieved successfully'),
                new OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Post not found'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ]
        ),
    ]
    public function showPublic($slugOrId)
    {
        try {
            if (is_numeric($slugOrId)) {
                $post = $this->postRepository->findById($slugOrId);
            } else {
                $post = $this->postRepository->findBySlug($slugOrId);
            }

            if (! $post->is_published || $post->status !== 'published') {
                return ApiResponse::error('Post not found', 404);
            }

            return ApiResponse::success(new PostResource($post), 'Post retrieved successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Post not found', 404);
        }
    }

    #[
        OA\Put(
            path: '/posts/{id}',
            tags: ['Post'],
            summary: 'Update post by ID',
            description: 'Update a post by ID with the provided data. Only the post author can update.',
            operationId: 'post.update',
            parameters: [
                new OA\Parameter(
                    name: 'id',
                    in: 'path',
                    description: 'Post ID',
                    required: true,
                    schema: new OA\Schema(type: 'integer'),
                ),
            ],
            requestBody: new OA\RequestBody(
                required: true,
                content: new OA\MediaType(
                    mediaType: 'application/json',
                    schema: new OA\Schema(
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'title', type: 'string', maxLength: 255),
                            new OA\Property(property: 'slug', type: 'string', maxLength: 255, nullable: true),
                            new OA\Property(property: 'content', type: 'string'),
                            new OA\Property(property: 'excerpt', type: 'string', maxLength: 500, nullable: true),
                            new OA\Property(
                                property: 'tags',
                                type: 'array',
                                items: new OA\Items(type: 'string'),
                                nullable: true
                            ),
                            new OA\Property(property: 'category_code', type: 'string', maxLength: 50, nullable: true),
                            new OA\Property(property: 'featured_image', type: 'string', maxLength: 255, nullable: true),
                            new OA\Property(property: 'meta_title', type: 'string', maxLength: 255, nullable: true),
                            new OA\Property(
                                property: 'meta_description',
                                type: 'string',
                                maxLength: 160,
                                nullable: true
                            ),
                            new OA\Property(
                                property: 'meta_keywords',
                                type: 'array',
                                items: new OA\Items(type: 'string'),
                                nullable: true
                            ),
                            new OA\Property(
                                property: 'status',
                                type: 'string',
                                enum: ['draft', 'published', 'archived'],
                                nullable: true
                            ),
                            new OA\Property(property: 'is_published', type: 'boolean', nullable: true),
                            new OA\Property(
                                property: 'published_at',
                                type: 'string',
                                format: 'date-time',
                                nullable: true
                            ),
                        ],
                        example: [
                            'title' => 'Updated Blog Post Title',
                            'content' => 'Updated content...',
                            'status' => 'published',
                        ],
                    )
                )
            ),
            responses: [
                new OA\Response(response: Response::HTTP_OK, description: 'Post updated successfully'),
                new OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Post not found'),
                new OA\Response(response: Response::HTTP_FORBIDDEN, description: 'Unauthorized to update this post'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Validation errors'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
            security: [['sanctum' => []]]
        )
    ]
    public function update(UpdatePostRequest $request, $id)
    {
        try {
            $post = $this->postRepository->findById($id);

            if ($post->user_id !== Auth::id()) {
                return ApiResponse::error('Unauthorized to update this post', 403);
            }

            $data = $request->validated();

            if (isset($data['slug'])) {
                $data['slug'] = $this->postRepository->generateUniqueSlug($data['slug'], $post);
            } elseif (isset($data['title'])) {
                $data['slug'] = $this->postRepository->generateUniqueSlug(Str::slug($data['title']), $post);
            }

            $updatedPost = $this->postRepository->update($id, $data);

            return ApiResponse::success(new PostResource($updatedPost), 'Post updated successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to update post: '.$e->getMessage(), 500);
        }
    }

    #[
        OA\Delete(
            path: '/posts/{id}',
            tags: ['Post'],
            summary: 'Delete post by ID',
            description: 'Delete a post by ID. Only the post author can delete.',
            operationId: 'post.destroy',
            parameters: [
                new OA\Parameter(
                    name: 'id',
                    in: 'path',
                    description: 'Post ID',
                    required: true,
                    schema: new OA\Schema(type: 'integer'),
                ),
            ],
            responses: [
                new OA\Response(response: Response::HTTP_NO_CONTENT, description: 'Post deleted successfully'),
                new OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Post not found'),
                new OA\Response(response: Response::HTTP_FORBIDDEN, description: 'Unauthorized to delete this post'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
            security: [['sanctum' => []]]
        )
    ]
    public function destroy($id)
    {
        try {
            $post = $this->postRepository->findById($id);

            if ($post->user_id !== Auth::id()) {
                return ApiResponse::error('Unauthorized to delete this post', 403);
            }

            $this->postRepository->delete($id);

            return ApiResponse::success(null, 'Post deleted successfully', 204);
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to delete post', 500);
        }
    }

    #[
        OA\Post(
            path: '/posts/{id}/publish',
            tags: ['Post'],
            summary: 'Publish a post',
            description: 'Publish a draft post. Only the post author can publish.',
            operationId: 'post.publish',
            parameters: [
                new OA\Parameter(
                    name: 'id',
                    in: 'path',
                    description: 'Post ID',
                    required: true,
                    schema: new OA\Schema(type: 'integer'),
                ),
            ],
            responses: [
                new OA\Response(response: Response::HTTP_OK, description: 'Post published successfully'),
                new OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Post not found'),
                new OA\Response(response: Response::HTTP_FORBIDDEN, description: 'Unauthorized to publish this post'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
            security: [['sanctum' => []]]
        )
    ]
    public function publish($id)
    {
        try {
            $post = $this->postRepository->findById($id);

            if ($post->user_id !== Auth::id()) {
                return ApiResponse::error('Unauthorized to publish this post', 403);
            }

            $publishedPost = $this->postRepository->publish($id);

            return ApiResponse::success(new PostResource($publishedPost), 'Post published successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to publish post', 500);
        }
    }

    #[
        OA\Post(
            path: '/posts/{id}/unpublish',
            tags: ['Post'],
            summary: 'Unpublish a post',
            description: 'Unpublish a published post (convert to draft). Only the post author can unpublish.',
            operationId: 'post.unpublish',
            parameters: [
                new OA\Parameter(
                    name: 'id',
                    in: 'path',
                    description: 'Post ID',
                    required: true,
                    schema: new OA\Schema(type: 'integer'),
                ),
            ],
            responses: [
                new OA\Response(response: Response::HTTP_OK, description: 'Post unpublished successfully'),
                new OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Post not found'),
                new OA\Response(response: Response::HTTP_FORBIDDEN, description: 'Unauthorized to unpublish this post'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
            security: [['sanctum' => []]]
        )
    ]
    public function unpublish($id)
    {
        try {
            $post = $this->postRepository->findById($id);

            if ($post->user_id !== Auth::id()) {
                return ApiResponse::error('Unauthorized to unpublish this post', 403);
            }

            $unpublishedPost = $this->postRepository->unpublish($id);

            return ApiResponse::success(new PostResource($unpublishedPost), 'Post unpublished successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to unpublish post', 500);
        }
    }

    #[
        OA\Get(
            path: '/posts/published',
            tags: ['Post'],
            summary: 'Get published posts',
            description: 'Get all published posts with optional filtering. This is a public endpoint.',
            operationId: 'post.published',
            parameters: [
                new OA\Parameter(
                    name: 'search',
                    in: 'query',
                    description: 'Search posts by title, content, or excerpt',
                    required: false,
                    schema: new OA\Schema(type: 'string'),
                ),
                new OA\Parameter(
                    name: 'category',
                    in: 'query',
                    description: 'Filter posts by category code',
                    required: false,
                    schema: new OA\Schema(type: 'string'),
                ),
                new OA\Parameter(
                    name: 'tag',
                    in: 'query',
                    description: 'Filter posts by tag',
                    required: false,
                    schema: new OA\Schema(type: 'string'),
                ),
                new OA\Parameter(
                    name: 'sort_by',
                    in: 'query',
                    description: 'Sort posts by field',
                    required: false,
                    schema: new OA\Schema(type: 'string', default: 'published_at'),
                ),
                new OA\Parameter(
                    name: 'sort_order',
                    in: 'query',
                    description: 'Sort order',
                    required: false,
                    schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'desc'),
                ),
                new OA\Parameter(
                    name: 'per_page',
                    in: 'query',
                    description: 'Number of posts per page',
                    required: false,
                    schema: new OA\Schema(type: 'integer', default: 15),
                ),
            ],
            responses: [
                new OA\Response(response: Response::HTTP_OK, description: 'Published posts retrieved successfully'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ]
        ),
    ]
    public function published(Request $request)
    {
        try {
            $filters = [
                'search' => $request->get('search'),
                'category' => $request->get('category'),
                'tag' => $request->get('tag'),
                'sort_by' => $request->get('sort_by', 'published_at'),
                'sort_order' => $request->get('sort_order', 'desc'),
                'per_page' => $request->get('per_page', 15),
            ];

            $posts = $this->postRepository->getPublished($filters);

            return ApiResponse::success(new PostCollection($posts), 'Published posts retrieved successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve published posts', 500);
        }
    }

    #[
        OA\Get(
            path: '/users/{id}/posts',
            tags: ['User'],
            summary: 'Get posts by user',
            description: 'Get all posts created by a specific user with optional filtering.',
            operationId: 'post.byUser',
            parameters: [
                new OA\Parameter(
                    name: 'id',
                    in: 'path',
                    description: 'User ID',
                    required: true,
                    schema: new OA\Schema(type: 'integer'),
                ),
                new OA\Parameter(
                    name: 'search',
                    in: 'query',
                    description: 'Search posts by title, content, or excerpt',
                    required: false,
                    schema: new OA\Schema(type: 'string'),
                ),
                new OA\Parameter(
                    name: 'category',
                    in: 'query',
                    description: 'Filter posts by category code',
                    required: false,
                    schema: new OA\Schema(type: 'string'),
                ),
                new OA\Parameter(
                    name: 'tag',
                    in: 'query',
                    description: 'Filter posts by tag',
                    required: false,
                    schema: new OA\Schema(type: 'string'),
                ),
                new OA\Parameter(
                    name: 'status',
                    in: 'query',
                    description: 'Filter posts by status',
                    required: false,
                    schema: new OA\Schema(type: 'string', enum: ['draft', 'published', 'archived']),
                ),
                new OA\Parameter(
                    name: 'sort_by',
                    in: 'query',
                    description: 'Sort posts by field',
                    required: false,
                    schema: new OA\Schema(type: 'string', default: 'created_at'),
                ),
                new OA\Parameter(
                    name: 'sort_order',
                    in: 'query',
                    description: 'Sort order',
                    required: false,
                    schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'desc'),
                ),
                new OA\Parameter(
                    name: 'per_page',
                    in: 'query',
                    description: 'Number of posts per page',
                    required: false,
                    schema: new OA\Schema(type: 'integer', default: 15),
                ),
            ],
            responses: [
                new OA\Response(response: Response::HTTP_OK, description: 'User posts retrieved successfully'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
            security: [['sanctum' => []]]
        ),
    ]
    public function byUser(Request $request, $userId)
    {
        try {
            $filters = [
                'search' => $request->get('search'),
                'category' => $request->get('category'),
                'tag' => $request->get('tag'),
                'status' => $request->get('status'),
                'sort_by' => $request->get('sort_by', 'created_at'),
                'sort_order' => $request->get('sort_order', 'desc'),
                'per_page' => $request->get('per_page', 15),
            ];

            $posts = $this->postRepository->getByUser($userId, $filters);

            return ApiResponse::success(new PostCollection($posts), 'User posts retrieved successfully');
        } catch (\Exception $e) {
            return ApiResponse::error('Failed to retrieve user posts', 500);
        }
    }
}
