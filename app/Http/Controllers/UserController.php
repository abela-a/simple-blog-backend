<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Requests\QueryUserRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserCollection;
use App\Http\Resources\UserResource;
use App\Interfaces\UserRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'User',
    description: 'API endpoints for managing users',
)]
class UserController extends Controller
{
    private UserRepositoryInterface $userRepositoryInterface;

    public function __construct(UserRepositoryInterface $userRepositoryInterface)
    {
        $this->userRepositoryInterface = $userRepositoryInterface;
    }

    #[
        OA\Get(
            path: '/users',
            tags: ['User'],
            summary: 'Get all users',
            description: 'Get all users with optional query parameters to filter, sort, and search users.',
            operationId: 'user.index',
            parameters: [
                new OA\Parameter(
                    name: 'search',
                    in: 'query',
                    description: 'Search users by name or email',
                    required: false,
                    schema: new OA\Schema(type: 'string'),
                ),
                new OA\Parameter(
                    name: 'is_active',
                    in: 'query',
                    description: 'Filter users by active status',
                    required: false,
                    schema: new OA\Schema(type: 'boolean'),
                ),
                new OA\Parameter(
                    name: 'perPage',
                    in: 'query',
                    description: 'Number of users per page',
                    required: false,
                    schema: new OA\Schema(type: 'integer'),
                ),
                new OA\Parameter(
                    name: 'page',
                    in: 'query',
                    description: 'Page number',
                    required: false,
                    schema: new OA\Schema(type: 'integer'),
                ),
            ],
            responses: [
                new OA\Response(response: Response::HTTP_OK, description: 'The request has succeeded'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Validation errors'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
            security: [['sanctum' => []]]
        ),
    ]
    public function index(QueryUserRequest $request)
    {
        $users = $this->userRepositoryInterface->index($request->validated());

        return ApiResponse::sendResponse(new UserCollection($users), '', 200);
    }

    #[
        OA\Post(
            path: '/users',
            tags: ['User'],
            summary: 'Create a new user',
            description: 'Create a new user with the provided data.',
            operationId: 'user.store',
            requestBody: new OA\RequestBody(
                required: true,
                content: new OA\MediaType(
                    mediaType: 'application/json',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['name', 'email', 'password'],
                        properties: [
                            new OA\Property(property: 'name', type: 'string'),
                            new OA\Property(property: 'email', type: 'string'),
                            new OA\Property(property: 'password', type: 'string'),
                            new OA\Property(property: 'password_confirmation', type: 'string'),
                            new OA\Property(property: 'is_active', type: 'boolean'),
                        ],
                        example: [
                            'name' => 'John Doe',
                            'email' => 'johndoe@example.com',
                            'password' => 'password123',
                            'password_confirmation' => 'password123',
                            'is_active' => true,
                        ],
                    )
                )
            ),
            responses: [
                new OA\Response(response: Response::HTTP_CREATED, description: 'The resource has been created'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Validation errors'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
            security: [['sanctum' => []]]
        )
    ]
    public function store(StoreUserRequest $request)
    {
        $request = $request->validated();

        DB::beginTransaction();

        try {
            $user = $this->userRepositoryInterface->store($request);

            DB::commit();

            return ApiResponse::sendResponse(new UserResource($user), 'User created successfully', 201);
        } catch (\Exception $exception) {
            return ApiResponse::rollback($exception);
        }
    }

    #[
        OA\Get(
            path: '/users/{id}',
            tags: ['User'],
            summary: 'Get user by ID',
            description: 'Get user by ID.',
            operationId: 'user.show',
            parameters: [
                new OA\Parameter(
                    name: 'id',
                    in: 'path',
                    description: 'User ID',
                    required: true,
                    schema: new OA\Schema(type: 'integer'),
                ),
            ],
            responses: [
                new OA\Response(response: Response::HTTP_OK, description: 'The request has succeeded'),
                new OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Resource not found'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Validation errors'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
            security: [['sanctum' => []]]
        )
    ]
    public function show($id)
    {
        try {
            $user = $this->userRepositoryInterface->show($id);

            return ApiResponse::sendResponse(new UserResource($user), '', 200);
        } catch (ModelNotFoundException $exception) {
            return ApiResponse::notFound('User not found');
        } catch (\Exception $exception) {
            return ApiResponse::throw($exception);
        }
    }

    #[
        OA\Put(
            path: '/users/{id}',
            tags: ['User'],
            summary: 'Update user by ID',
            description: 'Update user by ID with the provided data.',
            operationId: 'user.update',
            parameters: [
                new OA\Parameter(
                    name: 'id',
                    in: 'path',
                    description: 'User ID',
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
                        required: ['name', 'email'],
                        properties: [
                            new OA\Property(property: 'name', type: 'string'),
                            new OA\Property(property: 'email', type: 'string'),
                            new OA\Property(property: 'password', type: 'string', nullable: true),
                            new OA\Property(property: 'password_confirmation', type: 'string', nullable: true),
                            new OA\Property(property: 'is_active', type: 'boolean'),
                        ],
                        example: [
                            'name' => 'John Doe Updated',
                            'email' => 'johndoe@example.com',
                            'password' => 'newpassword123',
                            'password_confirmation' => 'newpassword123',
                            'is_active' => false,
                        ],
                    )
                )
            ),
            responses: [
                new OA\Response(response: Response::HTTP_OK, description: 'The request has succeeded'),
                new OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Resource not found'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Validation errors'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
            security: [['sanctum' => []]]
        )
    ]
    public function update(UpdateUserRequest $request, $id)
    {
        $request = $request->validated();

        DB::beginTransaction();

        try {
            $user = $this->userRepositoryInterface->update($request, $id);

            DB::commit();

            return ApiResponse::sendResponse(new UserResource($user), 'User updated successfully', 200);
        } catch (ModelNotFoundException $exception) {
            return ApiResponse::notFound('User not found');
        } catch (\Exception $exception) {
            return ApiResponse::rollback($exception);
        }
    }

    #[
        OA\Delete(
            path: '/users/{id}',
            tags: ['User'],
            summary: 'Delete user by ID',
            description: 'Delete user by ID.',
            operationId: 'user.destroy',
            parameters: [
                new OA\Parameter(
                    name: 'id',
                    in: 'path',
                    description: 'User ID',
                    required: true,
                    schema: new OA\Schema(type: 'integer'),
                ),
            ],
            responses: [
                new OA\Response(response: Response::HTTP_NO_CONTENT, description: 'Resource deleted successfully'),
                new OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Resource not found'),
                new OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'Bad request'),
                new OA\Response(response: Response::HTTP_INTERNAL_SERVER_ERROR, description: 'Server error'),
            ],
            security: [['sanctum' => []]]
        )
    ]
    public function destroy($id)
    {
        try {
            $this->userRepositoryInterface->delete($id);

            return ApiResponse::sendResponse([], 'User deleted successfully', 204);
        } catch (ModelNotFoundException $exception) {
            return ApiResponse::notFound('User not found');
        } catch (\Exception $exception) {
            return ApiResponse::throw($exception);
        }
    }
}
