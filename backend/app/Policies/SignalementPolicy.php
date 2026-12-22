<?php

namespace App\Policies;

use App\Enums\RoleUtilisateur;
use App\Models\Signalement;
use App\Models\User;
use App\Models\Zone;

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

        /**
     * signalement.statut.update : collecteur affecté à la zone du signalement,
     * ou gestionnaire (RM-05). Citoyen refusé (RM-09). Collecteur hors zone
     * refusé (RM-05). La liste des zones est lue à chaque appel, jamais mise
     * en cache (04_RBAC.md, niveau 3).
     */
    public function updateStatut(User $user, Signalement $signalement): bool
    {
        return match ($user->role) {
            RoleUtilisateur::Gestionnaire => true,
            RoleUtilisateur::Collecteur => $user->zones()
                ->where('zones.id', $signalement->zone_id)
                ->exists(),
            RoleUtilisateur::Citoyen => false,
        };
    }
        /**
     * signalement.read.zone : collecteur affecté à la zone, ou gestionnaire.
     * Utilisé par TourneeController::suggestion (US-28).
     * Citoyen refusé. Collecteur hors zone refusé (non-divulgation, 403).
     */
    public function viewZone(User $user, Zone $zone): bool
    {
        return match ($user->role) {
            RoleUtilisateur::Gestionnaire => true,
            RoleUtilisateur::Collecteur => $user->zones()
                ->where('zones.id', $zone->id)
                ->exists(),
            RoleUtilisateur::Citoyen => false,
        };
    }
}
