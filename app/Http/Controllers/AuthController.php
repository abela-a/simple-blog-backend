<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Interfaces\AuthRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\UnauthorizedException;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Auth',
    description: 'Authentication endpoints',
)]
class AuthController extends Controller
{
    private AuthRepositoryInterface $authRepositoryInterface;

    public function __construct(AuthRepositoryInterface $authRepositoryInterface)
    {
        $this->authRepositoryInterface = $authRepositoryInterface;
    }

    #[OA\Post(
        path: '/auth/login',
        tags: ['Auth'],
        summary: 'User login',
        description: 'Log in with email and password to get access token',
        operationId: 'auth.login',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(
                    type: 'object',
                    required: ['email', 'password'],
                    properties: [
                        new OA\Property(property: 'email', type: 'string', format: 'email'),
                        new OA\Property(property: 'password', type: 'string', format: 'password'),
                    ],
                    example: [
                        'email' => 'user@example.com',
                        'password' => 'password',
                    ],
                )
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Login successful'),
            new OA\Response(response: 401, description: 'Invalid credentials'),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(response: 500, description: 'Server error'),
        ],
    )]
    public function login(LoginRequest $request)
    {
        try {
            $auth = $this->authRepositoryInterface->login($request->validated());

            return ApiResponse::sendResponse($auth, 'Login successful', 200);
        } catch (UnauthorizedException $exception) {
            return ApiResponse::throw($exception, $exception->getMessage(), 401);
        } catch (\Exception $exception) {
            return ApiResponse::throw($exception, $exception->getMessage());
        }
    }

    #[OA\Post(
        path: '/auth/register',
        tags: ['Auth'],
        summary: 'User registration',
        description: 'Register a new user account',
        operationId: 'auth.register',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(
                    type: 'object',
                    required: ['name', 'email', 'password'],
                    properties: [
                        new OA\Property(property: 'name', type: 'string'),
                        new OA\Property(property: 'email', type: 'string', format: 'email'),
                        new OA\Property(property: 'password', type: 'string', format: 'password'),
                    ],
                    example: [
                        'name' => 'John Doe',
                        'email' => 'john@example.com',
                        'password' => 'password',
                    ],
                )
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'User created successfully'),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(response: 500, description: 'Server error'),
        ],
    )]
    public function register(RegisterRequest $request)
    {
        $request = $request->validated();

        DB::beginTransaction();

        try {
            $user = $this->authRepositoryInterface->register($request);

            DB::commit();

            return ApiResponse::sendResponse($user, 'User created successfully', 201);
        } catch (\Exception $exception) {
            return ApiResponse::rollback($exception);
        }
    }

    #[OA\Get(
        path: '/auth/me',
        tags: ['Auth'],
        summary: 'Get authenticated user',
        description: 'Get the currently authenticated user\'s information',
        operationId: 'auth.me',
        responses: [
            new OA\Response(
                response: 200,
                description: 'User details returned successfully',
                content: new OA\MediaType(
                    mediaType: 'application/json',
                    schema: new OA\Schema(
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'id', type: 'integer'),
                            new OA\Property(property: 'name', type: 'string'),
                            new OA\Property(property: 'email', type: 'string', format: 'email'),
                            new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
                            new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
                        ]
                    )
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 500, description: 'Server error'),
        ],
        security: [['sanctum' => []]]
    )]
    public function me()
    {
        try {
            $user = $this->authRepositoryInterface->me();

            return ApiResponse::sendResponse($user, '', 200);
        } catch (ModelNotFoundException $exception) {
            return ApiResponse::notFound('User not found');
        } catch (\Exception $exception) {
            return ApiResponse::throw($exception);
        }
    }

    #[OA\Delete(
        path: '/auth/logout',
        tags: ['Auth'],
        summary: 'User logout',
        description: 'Invalidate the current user\'s token',
        operationId: 'auth.logout',
        responses: [
            new OA\Response(response: 204, description: 'Logout successful'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 500, description: 'Server error'),
        ],
        security: [['sanctum' => []]]
    )]
    public function logout()
    {
        try {
            $this->authRepositoryInterface->logout();

            return ApiResponse::sendResponse(null, 'Logout successful', 204);
        } catch (\Exception $exception) {
            return ApiResponse::throw($exception);
        }
    }
}
