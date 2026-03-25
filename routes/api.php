<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DealController;
use App\Http\Controllers\PipelineController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\Api\V1\DomainController;
use App\Http\Controllers\Api\V1\ProjectController;

// Public routes
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('auth:sanctum');
    Route::get('/user', [AuthController::class, 'user'])->middleware('auth:sanctum');
});

// Protected routes (require authentication)
Route::middleware(['auth:sanctum'])->group(function () {

    // Users (profile)
    Route::get('/users/profile', [UserController::class, 'profile']);
    Route::put('/users/profile', [UserController::class, 'updateProfile']);
    Route::put('/users/password', [UserController::class, 'updatePassword']);

    // Companies (CRM core)
    Route::apiResource('companies', CompanyController::class);

    // Contacts
    Route::apiResource('contacts', ContactController::class);
    Route::get('/contacts/{contact}/activities', [ContactController::class, 'activities']);
    Route::get('/contacts/{contact}/deals', [ContactController::class, 'deals']);

    // Deals
    Route::apiResource('deals', DealController::class);
    Route::post('/deals/{deal}/stage', [DealController::class, 'changeStage']);
    Route::get('/deals/stages', [DealController::class, 'stages']);

    // Pipelines
    Route::apiResource('pipelines', PipelineController::class);
    Route::get('/pipelines/{pipeline}/stages', [PipelineController::class, 'stages']);

    // Tasks
    Route::apiResource('tasks', TaskController::class);
    Route::put('/tasks/{task}/complete', [TaskController::class, 'complete']);

    // Reports
    Route::get('/reports/sales-funnel', [ReportController::class, 'salesFunnel']);
    Route::get('/reports/activity-metrics', [ReportController::class, 'activityMetrics']);
    Route::get('/reports/revenue-forecast', [ReportController::class, 'revenueForecast']);

    // Settings
    Route::get('/settings', [SettingController::class, 'index']);
    Route::put('/settings', [SettingController::class, 'update']);

    // SEO: Domains
    Route::get('/domains/stats', [DomainController::class, 'stats']);
    Route::post('/domains/import', [DomainController::class, 'import']);
    Route::post('/domains/clear', [DomainController::class, 'clearAll']);
    Route::apiResource('domains', DomainController::class);
    Route::post('/domains/{domain}/collect', [DomainController::class, 'collect']);
    Route::get('/domains/{domain}/metrics', [DomainController::class, 'metrics']);
    Route::get('/domains/{domain}/history', [DomainController::class, 'history']);
    Route::post('/domains/collect-all', [DomainController::class, 'collectAll']);

    // SEO: Projects
    Route::apiResource('projects', ProjectController::class);

    // Search (global)
    Route::get('/search', function (Request $request) {
        // Global search across contacts, companies, deals
        $query = $request->query('q');
        // Implement search logic
    });

    // Import/Export
    Route::post('/import', function (Request $request) {
        // Handle file upload and start import job
    });
    Route::get('/export/{entity}', function (string $entity, Request $request) {
        // Export entities to CSV/Excel
    });

});
