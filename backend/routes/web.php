<?php

use App\Http\Controllers\Dashboard\AuthController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\UserController;
use App\Http\Controllers\Dashboard\ZoneController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login.show');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'role:gestionnaire'])
    ->name('dashboard');

Route::middleware(['auth', 'role:gestionnaire'])->group(function (): void {
    Route::get('/dashboard/zones', [ZoneController::class, 'index'])
        ->name('dashboard.zones.index');

    Route::get('/dashboard/zones/create', [ZoneController::class, 'create'])
        ->name('dashboard.zones.create');

    Route::post('/dashboard/zones', [ZoneController::class, 'store'])
        ->name('dashboard.zones.store');

    Route::get('/dashboard/zones/{zone}', [ZoneController::class, 'show'])
        ->name('dashboard.zones.show');

    Route::get('/dashboard/zones/{zone}/edit', [ZoneController::class, 'edit'])
        ->name('dashboard.zones.edit');

    Route::patch('/dashboard/zones/{zone}', [ZoneController::class, 'update'])
        ->name('dashboard.zones.update');

    Route::delete('/dashboard/zones/{zone}', [ZoneController::class, 'destroy'])
        ->name('dashboard.zones.destroy');

    Route::get('/dashboard/users', [UserController::class, 'index'])
        ->name('dashboard.users.index');

    Route::get('/dashboard/users/create', [UserController::class, 'create'])
        ->name('dashboard.users.create');

    Route::post('/dashboard/users', [UserController::class, 'store'])
        ->name('dashboard.users.store');

    Route::get('/dashboard/users/{user}/edit', [UserController::class, 'edit'])
        ->name('dashboard.users.edit');

    Route::patch('/dashboard/users/{user}', [UserController::class, 'update'])
        ->name('dashboard.users.update');

    Route::delete('/dashboard/users/{user}', [UserController::class, 'destroy'])
        ->name('dashboard.users.destroy');
});
