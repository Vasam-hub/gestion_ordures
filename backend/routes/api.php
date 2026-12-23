<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SignalementController;
use App\Http\Controllers\Api\ZoneController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\TourneeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes de l'API (préfixe /api, 06_CONTRAT_API.md)
|--------------------------------------------------------------------------
*/

// Routes publiques : inscription et connexion (US-01).
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Routes qui exigent un jeton Sanctum valide (sinon 401).
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Zones : lecture ouverte à tous les rôles (zone.read).
    Route::get('/zones', [ZoneController::class, 'index']);

    // Zones : écriture réservée au gestionnaire (zone.manage).
    Route::middleware('role:gestionnaire')->group(function () {
        Route::post('/zones', [ZoneController::class, 'store']);
        Route::patch('/zones/{zone}', [ZoneController::class, 'update']);
        Route::delete('/zones/{zone}', [ZoneController::class, 'destroy']);
    });

    // Signalements : lecture selon le périmètre du rôle.
    Route::get('/signalements', [SignalementController::class, 'index']);
    Route::get('/signalements/{signalement}', [SignalementController::class, 'show']);

    // Signalements : création réservée au citoyen (signalement.create, RM-02).
    Route::post('/signalements', [SignalementController::class, 'store'])
        ->middleware('role:citoyen');

    // Signalements : changement de statut (collecteur affecté ou gestionnaire,
    // RM-05, RM-09). Le middleware filtre le rôle (niveau 1), la Policy le
    // confirme (niveau 2).
    Route::patch('/signalements/{signalement}/statut', [SignalementController::class, 'updateStatut'])
        ->middleware('role:collecteur,gestionnaire');

    // Comptes collecteur et gestionnaire (US-24, US-25, US-26, US-12, RM-21).
    // Le middleware filtre le rôle (niveau 1), la Policy le confirme (niveau 2).
    Route::middleware('role:gestionnaire')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::patch('/users/{user}', [UserController::class, 'update']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);
    });

    // Dashboard : statistiques (US-07, permission dashboard.read).
    Route::middleware('role:gestionnaire')->group(function () {
        Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
    });

    // Tournées : suggestion d'itinéraire (US-28, signalement.read.zone).
    // Option A : le contrôleur consomme ItineraireService (owner M3).
    Route::middleware('role:collecteur,gestionnaire')->group(function () {
        Route::get('/tournees/suggestion', [TourneeController::class, 'suggestion'])
            ->name('api.tournees.suggestion');
    });
});
