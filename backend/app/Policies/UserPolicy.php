<?php

namespace App\Policies;

use App\Enums\RoleUtilisateur;
use App\Models\User;

/**
 * Permissions sur les comptes (04_RBAC.md, permission user.manage).
 * Seul un gestionnaire peut créer, lister, modifier ou désactiver un compte
 * collecteur ou gestionnaire (RM-21). Le citoyen s'inscrit via /api/register.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === RoleUtilisateur::Gestionnaire;
    }

    public function create(User $user): bool
    {
        return $user->role === RoleUtilisateur::Gestionnaire;
    }

    public function update(User $user, User $cible): bool
    {
        return $user->role === RoleUtilisateur::Gestionnaire;
    }

    public function delete(User $user, User $cible): bool
    {
        return $user->role === RoleUtilisateur::Gestionnaire;
    }
}
