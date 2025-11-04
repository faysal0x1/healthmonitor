<?php

use App\Modules\HealthMonitor\Http\Controllers\Api\HealthMonitorApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('health-monitor')->group(function () {
    Route::get('/status', [HealthMonitorApiController::class, 'status']);
    Route::get('/health', [HealthMonitorApiController::class, 'health']);
    Route::get('/metrics', [HealthMonitorApiController::class, 'metrics']);
    Route::get('/history', [HealthMonitorApiController::class, 'history']);
    Route::get('/alerts', [HealthMonitorApiController::class, 'alerts']);
    Route::post('/test-notification', [HealthMonitorApiController::class, 'testNotification']);
    Route::post('/cleanup', [HealthMonitorApiController::class, 'cleanup']);
});
