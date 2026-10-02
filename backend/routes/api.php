<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FilamentController;
use App\Http\Controllers\Api\MaterialController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PrinterController;
use App\Http\Controllers\Api\PrintJobController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\SettingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API — PrintCost 3D
|--------------------------------------------------------------------------
|
| Todas as rotas abaixo recebem o prefixo /api e o grupo de middleware "api".
| Somente /login é pública; o restante exige token Sanctum (Bearer).
|
*/

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/user', [AuthController::class, 'user'])->name('user');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::post('/projects/preview', [ProjectController::class, 'preview'])->name('projects.preview');
    Route::apiResource('projects', ProjectController::class);

    Route::apiResource('materials', MaterialController::class);

    Route::post('/products/{product}/photo', [ProductController::class, 'uploadPhoto'])->name('products.photo.store');
    Route::delete('/products/{product}/photo', [ProductController::class, 'deletePhoto'])->name('products.photo.destroy');
    Route::post('/products/{product}/stock', [ProductController::class, 'adjustStock'])->name('products.stock.adjust');
    Route::get('/products/{product}/stock-movements', [ProductController::class, 'stockMovements'])->name('products.stock.movements');
    Route::apiResource('products', ProductController::class);

    Route::post('/filaments/{filament}/adjust', [FilamentController::class, 'adjust'])->name('filaments.adjust');
    Route::get('/filaments/{filament}/movements', [FilamentController::class, 'movements'])->name('filaments.movements');
    Route::apiResource('filaments', FilamentController::class);

    Route::get('/printers/models', [PrinterController::class, 'models'])->name('printers.models');
    Route::get('/printers/connection-types', [PrinterController::class, 'connectionTypes'])->name('printers.connection-types');
    // Cada chamada abre conexão com a impressora: limite próprio.
    Route::post('/printers/probe', [PrinterController::class, 'probe'])->middleware('throttle:20,1')->name('printers.probe');
    Route::get('/printers/{printer}/status', [PrinterController::class, 'status'])->middleware('throttle:60,1')->name('printers.status');
    Route::post('/printers/{printer}/capacity', [PrinterController::class, 'capacity'])->name('printers.capacity');
    Route::apiResource('printers', PrinterController::class);

    Route::post('/print-jobs/preview', [PrintJobController::class, 'preview'])->name('print-jobs.preview');
    Route::apiResource('print-jobs', PrintJobController::class)->parameters(['print-jobs' => 'printJob']);

    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    Route::apiResource('orders', OrderController::class);

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
});
