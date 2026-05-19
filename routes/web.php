<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\AIReviewController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/', [HomeController::class, 'index'])->name('home');

// Book browsing (public)
Route::get('/books', [BookController::class, 'index'])->name('books.index');
Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');

// Category browsing (public)
Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
Route::get('/categories/{category}', [CategoryController::class, 'show'])->name('categories.show');

// Dashboard route
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Two-Factor Authentication routes (challenge/verify/resend for guest)
Route::get('/two-factor/challenge', [TwoFactorController::class, 'showChallenge'])->name('two-factor.challenge');
Route::post('/two-factor/verify', [TwoFactorController::class, 'verify'])->name('two-factor.verify');
Route::post('/two-factor/resend', [TwoFactorController::class, 'resend'])->name('two-factor.resend');

// Two-Factor Authentication routes (auth required)
Route::middleware('auth')->group(function () {
    Route::post('/two-factor/enable', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::post('/two-factor/disable', [TwoFactorController::class, 'disable'])->name('two-factor.disable');
});

// Authenticated routes
Route::middleware('auth')->group(function () {
    // Profile routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/picture', [ProfileController::class, 'updatePicture'])->name('profile.picture.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Review routes (must have verified email)
    Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])->name('reviews.store')->middleware('verified');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
    
    // Review approval/rejection (admin only)
    Route::post('/reviews/{review}/approve', [ReviewController::class, 'approve'])->name('reviews.approve')->middleware('admin');
    Route::post('/reviews/{review}/reject', [ReviewController::class, 'reject'])->name('reviews.reject')->middleware('admin');

    // Order routes (must have verified email to place orders, admin cannot place orders)
    Route::get('/my-orders', [OrderController::class, 'index'])->name('user.orders.index');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store')->middleware(['verified', \App\Http\Middleware\AdminMiddleware::class]);
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
});

// Admin-only routes (Category & Book management)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'adminDashboard'])->name('dashboard');
    
    // Category management
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Book management
    Route::get('/books', [BookController::class, 'index'])->name('books.index');
    Route::get('/books/create', [BookController::class, 'create'])->name('books.create');
    Route::post('/books', [BookController::class, 'store'])->name('books.store');
    Route::get('/books/{book}/edit', [BookController::class, 'edit'])->name('books.edit');
    Route::put('/books/{book}', [BookController::class, 'update'])->name('books.update');
    Route::delete('/books/{book}', [BookController::class, 'destroy'])->name('books.destroy');

    // Data portability (import/export)
    Route::get('/books/import', [\App\Http\Controllers\AdminBookImportExportController::class, 'importForm'])->name('book-import.index');
    Route::post('/books/import', [\App\Http\Controllers\AdminBookImportExportController::class, 'import'])->name('book-import.store');
    Route::get('/books/import/template', [\App\Http\Controllers\AdminBookImportExportController::class, 'downloadTemplate'])->name('book-import.template');

    Route::get('/books/export', [\App\Http\Controllers\AdminBookImportExportController::class, 'exportForm'])->name('book-export.index');
    Route::post('/books/export', [\App\Http\Controllers\AdminBookImportExportController::class, 'export'])->name('book-export.store');

    Route::get('/books/import-logs', [\App\Http\Controllers\AdminBookImportExportController::class, 'importLogs'])->name('book-import.logs');
    Route::get('/books/export-logs', [\App\Http\Controllers\AdminBookImportExportController::class, 'exportLogs'])->name('book-export.logs');
    Route::get('/books/exports/{exportLog}/download', [\App\Http\Controllers\AdminBookImportExportController::class, 'downloadExport'])->name('book-export.download');

    Route::get('/audit-logs', [\App\Http\Controllers\AdminAuditLogController::class, 'index'])->name('audit.logs');
    Route::get('/audit-logs/export', [\App\Http\Controllers\AdminAuditLogController::class, 'export'])->name('audit.logs.export');

    Route::post('/maintenance/cleanup', [\App\Http\Controllers\AdminMaintenanceController::class, 'cleanupData'])->name('maintenance.cleanup');
    Route::post('/maintenance/report', [\App\Http\Controllers\AdminMaintenanceController::class, 'generateReport'])->name('maintenance.report');
    Route::post('/maintenance/health', [\App\Http\Controllers\AdminMaintenanceController::class, 'healthCheck'])->name('maintenance.health');

    // Order management (admin only)
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');
});

Route::prefix('api')->middleware(['api.transform'])->group(function () {
    Route::get('/books', [\App\Http\Controllers\Api\BookApiController::class, 'index'])
        ->middleware('throttle:api')
        ->name('api.books.index');

    Route::middleware(['auth', 'throttle:api'])->group(function () {
        Route::get('/user/data/export', [\App\Http\Controllers\Api\UserDataExportController::class, 'export'])
            ->name('api.user.data.export');
    });
});

// AI Review Analysis Routes (Lab Activity 8)
Route::middleware(['auth'])->group(function () {
    Route::post('/reviews/{review}/analyze', [AIReviewController::class, 'analyzeReview'])
        ->name('reviews.analyze');
    
    Route::get('/books/{book}/sentiment', [AIReviewController::class, 'bookSentimentDashboard'])
        ->name('books.sentiment');
    
    Route::post('/books/{book}/analyze-reviews', [AIReviewController::class, 'analyzeBookReviews'])
        ->name('books.analyze-reviews');
    
    Route::get('/admin/moderation-queue', [AIReviewController::class, 'moderationQueue'])
        ->name('admin.moderation-queue')
        ->middleware('admin');
});

require __DIR__.'/auth.php';