<?php

use App\Http\Controllers\Api\V1\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ComplaintController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\PasswordController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\ComplaintReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function (): void {
    Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:api-login')
        ->name('auth.login');
    Route::post('/auth/password/email', [PasswordController::class, 'sendResetLink'])
        ->middleware('throttle:api-password-reset')
        ->name('auth.password.email');
    Route::post('/auth/password/reset', [PasswordController::class, 'reset'])
        ->middleware('throttle:api-password-reset')
        ->name('auth.password.reset');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');

        Route::get('/complaints/submission-status', [ComplaintController::class, 'submissionStatus'])
            ->name('complaints.submission-status');
        Route::post('/complaints', [ComplaintController::class, 'store'])
            ->middleware(['turnstile', 'throttle:complaint-create-ip'])
            ->name('complaints.store');
        Route::apiResource('complaints', ComplaintController::class)
            ->only(['index', 'show', 'update', 'destroy']);
        Route::patch('/complaints/{complaint}/status', [ComplaintController::class, 'updateStatus'])
            ->middleware('can:admin-area')
            ->name('complaints.update-status');

        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::get('/profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');
        Route::put('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
        Route::put('/profile/password', [PasswordController::class, 'updateAuthenticated'])
            ->name('profile.password.update');

        Route::prefix('admin')->name('admin.')->middleware('can:admin-area')->group(function (): void {
            Route::apiResource('users', AdminUserController::class)
                ->only(['index', 'show', 'update', 'destroy']);
            Route::get('/complaints/export', [ComplaintReportController::class, 'export'])
                ->name('complaints.export');
            Route::get('/complaints/export/pdf', [ComplaintReportController::class, 'exportPdf'])
                ->name('complaints.export-pdf');
        });
    });
});
