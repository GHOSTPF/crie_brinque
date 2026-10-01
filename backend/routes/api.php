<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\MaterialController;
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

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
});
