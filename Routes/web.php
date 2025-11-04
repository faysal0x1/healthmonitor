<?php

use App\Modules\HealthMonitor\Http\Controllers\HealthMonitorController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/health-monitor')->middleware(['web', 'auth'])->group(function () {
    Route::get('/', [HealthMonitorController::class, 'dashboard'])->name('health-monitor.dashboard');
    Route::get('/status', [HealthMonitorController::class, 'status'])->name('health-monitor.status');
    Route::get('/metrics', [HealthMonitorController::class, 'metrics'])->name('health-monitor.metrics');
    Route::get('/alerts', [HealthMonitorController::class, 'alerts'])->name('health-monitor.alerts');
    Route::post('/test-notification', [HealthMonitorController::class, 'testNotification'])->name('health-monitor.test-notification');
});
