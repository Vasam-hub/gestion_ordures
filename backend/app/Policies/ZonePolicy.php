<?php

namespace App\Policies;

use App\Enums\RoleUtilisateur;
use App\Models\User;

/**
 * Permissions sur les zones (04_RBAC.md, D6).
 * La lecture (zone.read) est ouverte à tout utilisateur authentifié : elle
 * n'a pas besoin de Policy.
 */
class ZonePolicy
{
    /**
     * zone.manage : créer, modifier et supprimer une zone. Gestionnaire seul.
     */
    public function manage(User $user): bool
    {
        return $user->role === RoleUtilisateur::Gestionnaire;
    }
}
