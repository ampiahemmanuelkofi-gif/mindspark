<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\LessonController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\LessonProgressController;
use App\Http\Controllers\Api\CertificateController;
use App\Http\Controllers\Api\CourseReviewController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\PageController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\HeroSectionController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\GalleryController;
use App\Http\Controllers\Api\ModuleController;
use App\Http\Controllers\Api\MediaController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::get('/courses', [CourseController::class, 'index']);
Route::get('/courses/{slug}', [CourseController::class, 'show']);
Route::get('/courses/{courseId}/lessons', [LessonController::class, 'index']);
Route::get('/courses/{courseId}/lessons/{id}', [LessonController::class, 'show']);
Route::get('/courses/{courseId}/reviews', [CourseReviewController::class, 'index']);
Route::get('/certificates/{certificateNumber}/verify', [CertificateController::class, 'verify']);

// Content routes
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{id}', [CategoryController::class, 'show']);
Route::get('/posts', [PostController::class, 'index']);
Route::get('/posts/{id}', [PostController::class, 'show']);
Route::get('/pages', [PageController::class, 'index']);
Route::get('/pages/{id}', [PageController::class, 'show']);
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{id}', [EventController::class, 'show']);
Route::get('/hero-sections', [HeroSectionController::class, 'index']);
Route::get('/settings', [SettingController::class, 'index']);
Route::get('/gallery', [GalleryController::class, 'index']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // User profile
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Enrollments
    Route::get('/enrollments', [EnrollmentController::class, 'index']);
    Route::post('/enrollments', [EnrollmentController::class, 'store']);
    Route::get('/enrollments/{id}', [EnrollmentController::class, 'show']);
    Route::put('/enrollments/{id}', [EnrollmentController::class, 'update']);
    Route::delete('/enrollments/{id}', [EnrollmentController::class, 'destroy']);

    // Lesson progress
    Route::get('/lessons/{id}/progress', [LessonProgressController::class, 'show']);
    Route::put('/lessons/{id}/progress', [LessonProgressController::class, 'update']);

    // Certificates
    Route::get('/certificates', [CertificateController::class, 'index']);
    Route::post('/certificates', [CertificateController::class, 'store']);
    Route::get('/certificates/{id}', [CertificateController::class, 'show']);

    // Reviews
    Route::post('/reviews', [CourseReviewController::class, 'store']);
    Route::put('/reviews/{id}', [CourseReviewController::class, 'update']);
    Route::delete('/reviews/{id}', [CourseReviewController::class, 'destroy']);

    // Admin routes for course management
    Route::middleware('can:manage-courses')->group(function () {
        Route::post('/courses', [CourseController::class, 'store']);
        Route::put('/courses/{id}', [CourseController::class, 'update']);
        Route::delete('/courses/{id}', [CourseController::class, 'destroy']);

        Route::post('/lessons', [LessonController::class, 'store']);
        Route::put('/lessons/{id}', [LessonController::class, 'update']);
        Route::delete('/lessons/{id}', [LessonController::class, 'destroy']);
    });

    // Admin routes for CMS management
    Route::middleware('can:manage-cms')->group(function () {
        Route::apiResource('categories', CategoryController::class);
        Route::apiResource('pages', PageController::class);
        Route::apiResource('events', EventController::class);
        Route::apiResource('hero-sections', HeroSectionController::class);
        Route::apiResource('settings', SettingController::class);
        Route::apiResource('gallery', GalleryController::class);
        Route::apiResource('modules', ModuleController::class);

        // Blog builder specific routes
        Route::post('/posts/draft', [PostController::class, 'saveDraft']);
        Route::post('/posts/{id}/publish', [PostController::class, 'publish']);
        Route::post('/posts/{id}/schedule', [PostController::class, 'schedule']);
        Route::apiResource('posts', PostController::class);

        // Media management for blog builder
        Route::post('/media/upload', [MediaController::class, 'upload']);
        Route::get('/media', [MediaController::class, 'index']);
        Route::put('/media/{id}', [MediaController::class, 'update']);
        Route::delete('/media/{id}', [MediaController::class, 'destroy']);
    });
});
