<?php

namespace App\Policies;

use App\Enums\RoleUtilisateur;
use App\Models\Signalement;
use App\Models\User;

/**
 * Permissions sur les signalements (04_RBAC.md, niveau 2).
 * updateStatut sera ajoutée au Sprint 2.
 */
class SignalementPolicy
{
    /**
     * signalement.create : réservé au citoyen (RM-02).
     */
    public function create(User $user): bool
    {
        return $user->role === RoleUtilisateur::Citoyen;
    }

    /**
     * Lecture d'un signalement : auteur, collecteur affecté à la zone, ou
     * gestionnaire. La liste des zones du collecteur est lue au moment de
     * l'action, jamais mise en cache (04_RBAC.md, niveau 3).
     */
    public function view(User $user, Signalement $signalement): bool
    {
        return match ($user->role) {
            RoleUtilisateur::Gestionnaire => true,
            RoleUtilisateur::Citoyen => (int) $signalement->citoyen_id === (int) $user->id,
            RoleUtilisateur::Collecteur => $user->zones()
                ->where('zones.id', $signalement->zone_id)
                ->exists(),
        };
    }
}
