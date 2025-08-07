<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/api/up');

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login']);
        Route::post('register', [AuthController::class, 'register']);

        Route::group(['middleware' => 'auth:sanctum'], function () {
            Route::get('me', [AuthController::class, 'me']);
            Route::delete('logout', [AuthController::class, 'logout']);
        });
    });

    Route::get('posts/published', [PostController::class, 'published']);
    Route::get('posts/{slugOrId}/public', [PostController::class, 'showPublic']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('users', UserController::class);
        Route::get('users/{userId}/posts', [PostController::class, 'byUser']);

        Route::apiResource('posts', PostController::class);
        Route::post('posts/{id}/publish', [PostController::class, 'publish']);
        Route::post('posts/{id}/unpublish', [PostController::class, 'unpublish']);

        Route::post('images/upload', [ImageController::class, 'upload']);
        Route::delete('images/delete', [ImageController::class, 'delete']);
    });
});
