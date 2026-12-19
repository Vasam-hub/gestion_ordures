<?php

namespace Database\Seeders;

use App\Enums\RoleUtilisateur;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\Seeder;

/**
 * Comptes de démonstration (Sprint 0).
 *
 * - 1 gestionnaire : admin@test.com, rattaché à la Mairie de Cotonou.
 * 
 * 
 * - 2 collecteurs : collecteur1@test.com (Zone A + Zone B) et
 *   collecteur2@test.com (Zone B + Zone C), affectés via le pivot
 *   zone_collecteur (RM-06).
 * 
 * 
 * - 3 citoyens : citoyen1@test.com et citoyen2@test.com (Mairie de Cotonou),
 *   citoyen3@test.com (PME Collecte Plus).
 * 
 * 
 *
 * Le modèle User porte le cast 'hashed' sur password : on affecte le mot de
 * passe en clair et Laravel le hache automatiquement. Ne PAS utiliser
 * Hash::make() ici (risque de double hashage).
 *
 * role et organisation_id ne sont pas dans $fillable (volonté de M1, RM-22) :
 * on les affecte directement sur le modèle.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $mairie = Organisation::where('nom', 'Mairie de Cotonou')->firstOrFail();
        $pme = Organisation::where('nom', 'PME Collecte Plus')->firstOrFail();

        // --- Gestionnaire ---
        $this->creerUtilisateur(
            name: 'Admin',
            email: 'admin@test.com',
            role: RoleUtilisateur::Gestionnaire,
            organisation: $pme,
        );

        // --- Collecteurs ---
        $collecteur1 = $this->creerUtilisateur(
            name: 'Collecteur Un',
            email: 'collecteur1@test.com',
            role: RoleUtilisateur::Collecteur,
            organisation: $pme,
        );

        $collecteur2 = $this->creerUtilisateur(
            name: 'Collecteur Deux',
            email: 'collecteur2@test.com',
            role: RoleUtilisateur::Collecteur,
            organisation: $pme,
        );

        // --- Citoyens (pas d'organisation : un citoyen est un ménage) ---
        $this->creerUtilisateur(
            name: 'Citoyen Un',
            email: 'citoyen1@test.com',
            role: RoleUtilisateur::Citoyen,
        );

        $this->creerUtilisateur(
            name: 'Citoyen Deux',
            email: 'citoyen2@test.com',
            role: RoleUtilisateur::Citoyen,
        );

        $this->creerUtilisateur(
            name: 'Citoyen Trois',
            email: 'citoyen3@test.com',
            role: RoleUtilisateur::Citoyen,
        );

        
        // --- Affectation des collecteurs aux zones (RM-06, pivot zone_collecteur) ---
        $zoneA = Zone::where('nom', 'Zone A')->firstOrFail();
        $zoneB = Zone::where('nom', 'Zone B')->firstOrFail();
        $zoneC = Zone::where('nom', 'Zone C')->firstOrFail();

        $collecteur1->zones()->attach([$zoneA->id, $zoneB->id]);
        $collecteur2->zones()->attach([$zoneB->id, $zoneC->id]);
    }

    /**
     * Crée un utilisateur 
     * Le mot de passe est haché par le
     * cast 'hashed' du modèle.
     */
    private function creerUtilisateur(
        string $name,
        string $email,
        RoleUtilisateur $role,
        ?Organisation $organisation = null,
    ): User {
        $user = new User();
        $user->name = $name;
        $user->email = $email;
        $user->password = 'password'; // haché par le cast 'hashed'
        $user->role = $role;
        $user->organisation_id = $organisation?->id; // null si pas d'organisation
        $user->save();

        return $user;
    }

}