<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\BlogPostController;
use App\Http\Controllers\API\BlogCategoryController;

Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::post('/login', [AuthController::class, 'login'])->name('login');

// PUBLIC: Anyone can view the list of categories
Route::get('/categories', [BlogCategoryController::class, 'index']);
Route::get('/posts', [BlogPostController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/me', [AuthController::class, 'profile']);
    Route::patch('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // PROTECTED: Only logged-in users (admins) can create/update/delete
    Route::apiResource('categories', BlogCategoryController::class)
        ->except(['index']); // We already have public index above

    Route::apiResource('posts', BlogPostController::class)
        ->except(['index']); // We already have public index above
    // UPDATE
    Route::patch('/posts/{post}', [BlogPostController::class, 'update']);
});