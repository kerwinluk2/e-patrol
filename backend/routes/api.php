<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PatrolInstanceController;
use App\Http\Controllers\Api\PatrolPointController;
use App\Http\Controllers\Api\PatrolRouteController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

// Public auth routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Patrol Routes (setup - tenant admin)
    Route::apiResource('patrol-routes', PatrolRouteController::class);
    Route::get('/patrol-routes/{id}/points', [PatrolRouteController::class, 'points']);

    // Patrol Points (setup - tenant admin)
    Route::apiResource('patrol-points', PatrolPointController::class)->except(['index', 'show']);
    Route::post('/patrol-points/{id}/bind-nfc', [PatrolPointController::class, 'bindNfc']);
    Route::post('/patrol-points/{id}/qr', [PatrolPointController::class, 'createQr']);

    // Patrol Instances (execution - patroller)
    Route::apiResource('patrol-instances', PatrolInstanceController::class)->only(['index', 'store', 'show']);
    Route::post('/checkpoints/verify', [PatrolInstanceController::class, 'verify']);
    Route::post('/patrol-points/{id}/skip', [PatrolInstanceController::class, 'skip']);

    // Reports (supervisor)
    Route::get('/reports/routes', [ReportController::class, 'routeSummary']);
    Route::get('/reports/routes/{id}', [ReportController::class, 'routeDetail']);
    Route::get('/reports/analytics', [ReportController::class, 'analytics']);
});