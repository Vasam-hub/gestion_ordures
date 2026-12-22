<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Enums\RoleUtilisateur;
use App\Models\User;
use Illuminate\Support\Facades\Gate;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

    // Permission dashboard.read (04_RBAC.md, US-07).
    // Seul un gestionnaire peut consulter les statistiques.
    Gate::define('dashboard.read', function (User $user): bool {
        return $user->role === RoleUtilisateur::Gestionnaire;
    });
    }
}
