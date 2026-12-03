<?php

use App\Http\Controllers\AgentInstallerController;
use App\Http\Controllers\Ajax\AlertAjaxController;
use App\Http\Controllers\Ajax\CommandAjaxController;
use App\Http\Controllers\Ajax\DashboardAjaxController;
use App\Http\Controllers\Ajax\DeviceAjaxController;
use App\Http\Controllers\Ajax\InventoryAjaxController;
use App\Http\Controllers\Ajax\MasterAjaxController;
use App\Http\Controllers\Ajax\MonitoringAjaxController;
use App\Http\Controllers\Ajax\SettingsAjaxController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Public agent bootstrapper & file download (served directly from this server)
Route::get('/agent/download/{file}', [AgentInstallerController::class, 'download'])
    ->where('file', '[A-Za-z0-9._-]+');
Route::get('/agent/manifest', [AgentInstallerController::class, 'manifest']);
Route::get('/agent/run.ps1', [AgentInstallerController::class, 'runScript']);

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [PageController::class, 'dashboard'])->name('dashboard');
    Route::get('/devices', [PageController::class, 'devices'])->name('devices.index');
    Route::get('/monitoring/realtime', [PageController::class, 'monitoringRealtime'])->name('monitoring.realtime');
    Route::get('/monitoring/history', [PageController::class, 'monitoringHistory'])->name('monitoring.history');
    Route::get('/monitoring/map', [PageController::class, 'monitoringMap'])->name('monitoring.map');
    Route::get('/monitoring/screenshot/{screenshot}', [MonitoringAjaxController::class, 'serveScreenshot'])
        ->whereNumber('screenshot')
        ->name('monitoring.screenshot.file');
    Route::get('/hardware', [PageController::class, 'hardware'])->name('hardware.index');
    Route::get('/software', [PageController::class, 'software'])->name('software.index');
    Route::get('/alerts', [PageController::class, 'alerts'])->name('alerts.index');
    Route::get('/reports', [PageController::class, 'reports'])->name('reports.index');
    Route::get('/settings', [PageController::class, 'settings'])->name('settings.index');

    Route::middleware('role:super_admin,admin')->group(function () {
        Route::get('/commands', [PageController::class, 'commands'])->name('commands.index');
        Route::get('/divisions', [PageController::class, 'divisions'])->name('divisions.index');
        Route::get('/employees', [PageController::class, 'employees'])->name('employees.index');
    });

    Route::middleware('role:super_admin')->group(function () {
        Route::get('/users', [PageController::class, 'users'])->name('users.index');
    });

    // Internal AJAX endpoints
    Route::prefix('ajax')->group(function () {
        Route::get('/dashboard', [DashboardAjaxController::class, 'handle']);
        Route::get('/devices', [DeviceAjaxController::class, 'handle']);
        Route::post('/devices', [DeviceAjaxController::class, 'handle']);
        Route::get('/monitoring', [MonitoringAjaxController::class, 'handle']);
        Route::post('/monitoring', [MonitoringAjaxController::class, 'handle']);
        Route::get('/hardware', [InventoryAjaxController::class, 'hardware']);
        Route::get('/software', [InventoryAjaxController::class, 'software']);
        Route::get('/alerts', [AlertAjaxController::class, 'handle']);
        Route::post('/alerts', [AlertAjaxController::class, 'handle']);
        Route::get('/commands', [CommandAjaxController::class, 'handle'])->middleware('role:super_admin,admin');
        Route::post('/commands', [CommandAjaxController::class, 'handle'])->middleware('role:super_admin,admin');
        Route::get('/master', [MasterAjaxController::class, 'handle'])->middleware('role:super_admin,admin');
        Route::post('/master', [MasterAjaxController::class, 'handle'])->middleware('role:super_admin,admin');
        Route::post('/settings', [SettingsAjaxController::class, 'updatePassword']);
    });
});

require __DIR__.'/auth.php';
