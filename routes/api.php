<?php
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PostApiController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TaskAssignmentController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskStatusController;
use Illuminate\Support\Facades\Route;

// Authentication
Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);
});

// Posts Management API (public reads, authenticated + authorized writes)
Route::get('posts', [PostApiController::class, 'index']);
Route::get('posts/{post}', [PostApiController::class, 'show']);
Route::middleware('auth:sanctum')->group(function () {
    Route::post('posts', [PostApiController::class, 'store']);
    Route::match(['put', 'patch'], 'posts/{post}', [PostApiController::class, 'update']);
    Route::delete('posts/{post}', [PostApiController::class, 'destroy']);
});

// Training Tasks API
Route::get('students', [StudentController::class, 'index']);
Route::get('students/{student}', [StudentController::class, 'show']);
Route::get('students/{student}/tasks', [StudentController::class, 'tasks']);
Route::get('categories', [CategoryController::class, 'index']);
Route::get('categories/{category}', [CategoryController::class, 'show']);
Route::get('categories/{category}/tasks', [CategoryController::class, 'tasks']);
Route::apiResource('tasks', TaskController::class);
Route::post('tasks/{task}/students', [TaskAssignmentController::class, 'store']);
Route::put('tasks/{task}/students', [TaskAssignmentController::class, 'update']);
Route::delete('tasks/{task}/students/{student}', [TaskAssignmentController::class, 'destroy']);
Route::patch('tasks/{task}/status', [TaskStatusController::class, 'update']);
