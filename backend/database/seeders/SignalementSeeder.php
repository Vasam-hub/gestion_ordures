<?php

namespace Database\Seeders;

use App\Enums\StatutSignalement;
use App\Models\Signalement;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * 10 signalements de démonstration répartis sur les 3 zones (Sprint 0).
 *
 * - 5 en_attente (créés par les citoyens)
 * - 3 en_cours (créés par les citoyens)
 * - 2 collecte avec collecte_par et collecte_at renseignés (RM-11)
 *
 * Chaque signalement porte des coordonnées GPS réalistes pour Cotonou (Bénin),
 * ce qui permet de tester US-23 (ouvrir dans Maps) dès le Sprint 2.
 *
 * statut, citoyen_id, collecte_par, collecte_at, latitude et longitude ne sont
 * pas dans $fillable du modèle Signalement (assignés par le serveur) : on les
 * affecte directement.
 */
class SignalementSeeder extends Seeder
{
    public function run(): void
    {
        $zoneA = Zone::where('nom', 'Zone A')->firstOrFail();
        $zoneB = Zone::where('nom', 'Zone B')->firstOrFail();
        $zoneC = Zone::where('nom', 'Zone C')->firstOrFail();

        $citoyen1 = User::where('email', 'citoyen1@test.com')->firstOrFail();
        $citoyen2 = User::where('email', 'citoyen2@test.com')->firstOrFail();
        $citoyen3 = User::where('email', 'citoyen3@test.com')->firstOrFail();
        $collecteur1 = User::where('email', 'collecteur1@test.com')->firstOrFail();
        $collecteur2 = User::where('email', 'collecteur2@test.com')->firstOrFail();

        // --- 5 signalements en_attente ---
        $this->creerSignalement(
            zone: $zoneA,
            citoyen: $citoyen1,
            statut: StatutSignalement::EnAttente,
            description: "Poubelle pleine devant le marché de Zogbo.",
            latitude: 6.3654,
            longitude: 2.4183,
            creeLe: now()->subDays(5),
        );

        $this->creerSignalement(
            zone: $zoneA,
            citoyen: $citoyen2,
            statut: StatutSignalement::EnAttente,
            description: "Dépôt sauvage au bord de la rue 12.5.",
            latitude: 6.3712,
            longitude: 2.4256,
            creeLe: now()->subDays(4),
        );

        $this->creerSignalement(
            zone: $zoneB,
            citoyen: $citoyen3,
            statut: StatutSignalement::EnAttente,
            description: "Poubelle pleine au carrefour de Fidjrossè.",
            latitude: 6.3489,
            longitude: 2.3987,
            creeLe: now()->subDays(4),
        );

        $this->creerSignalement(
            zone: $zoneB,
            citoyen: $citoyen1,
            statut: StatutSignalement::EnAttente,
            description: "Ordures accumulées devant la boutique.",
            latitude: 6.3521,
            longitude: 2.4012,
            creeLe: now()->subDays(3),
        );

        $this->creerSignalement(
            zone: $zoneC,
            citoyen: $citoyen2,
            statut: StatutSignalement::EnAttente,
            description: "Poubelle pleine près du point d'eau.",
            latitude: 6.3845,
            longitude: 2.4389,
            creeLe: now()->subDays(2),
        );

        // --- 3 signalements en_cours ---
        $this->creerSignalement(
            zone: $zoneA,
            citoyen: $citoyen3,
            statut: StatutSignalement::EnCours,
            description: "Poubelle pleine au bord de la voie principale.",
            latitude: 6.3678,
            longitude: 2.4195,
            creeLe: now()->subDays(2),
        );

        $this->creerSignalement(
            zone: $zoneB,
            citoyen: $citoyen2,
            statut: StatutSignalement::EnCours,
            description: "Dépôt sauvage derrière le marché.",
            latitude: 6.3495,
            longitude: 2.4023,
            creeLe: now()->subDays(1),
        );

        $this->creerSignalement(
            zone: $zoneC,
            citoyen: $citoyen1,
            statut: StatutSignalement::EnCours,
            description: "Poubelle pleine à l'entrée du quartier.",
            latitude: 6.3867,
            longitude: 2.4412,
            creeLe: now()->subDays(1),
        );

        // --- 2 signalements collecte (RM-11 : collecte_par et collecte_at) ---
        $this->creerSignalement(
            zone: $zoneA,
            citoyen: $citoyen1,
            statut: StatutSignalement::Collecte,
            description: "Poubelle pleine devant la pharmacie.",
            latitude: 6.3698,
            longitude: 2.4221,
            collectePar: $collecteur1,
            collecteLe: now()->subDay(),
            creeLe: now()->subDays(3),
        );

        $this->creerSignalement(
            zone: $zoneB,
            citoyen: $citoyen3,
            statut: StatutSignalement::Collecte,
            description: "Ordures au niveau de l'arrêt de bus.",
            latitude: 6.3534,
            longitude: 2.4045,
            collectePar: $collecteur2,
            collecteLe: now()->subHours(6),
            creeLe: now()->subDays(2),
        );
    }

    /**
     * Crée un signalement. statut, citoyen_id, collecte_par, collecte_at,
     * latitude et longitude sont affectés directement car ils ne sont pas dans
     * $fillable.
     *
     * created_at est échelonné pour que le tri par ancienneté (US-10) soit
     * démontrable dès le Sprint 1.
     */
    private function creerSignalement(
        Zone $zone,
        User $citoyen,
        StatutSignalement $statut,
        ?string $description = null,
        ?float $latitude = null,
        ?float $longitude = null,
        ?User $collectePar = null,
        ?Carbon $collecteLe = null,
        ?Carbon $creeLe = null,
    ): Signalement {
        $signalement = new Signalement();
        $signalement->zone_id = $zone->id;
        $signalement->citoyen_id = $citoyen->id;
        $signalement->statut = $statut;
        $signalement->description = $description;

        if ($latitude !== null) {
            $signalement->latitude = $latitude;
        }

        if ($longitude !== null) {
            $signalement->longitude = $longitude;
        }

        if ($collectePar !== null) {
            $signalement->collecte_par = $collectePar->id;
        }

        if ($collecteLe !== null) {
            $signalement->collecte_at = $collecteLe;
        }

        if ($creeLe !== null) {
            $signalement->created_at = $creeLe;
            $signalement->updated_at = $creeLe;
        }

        $signalement->save();

        return $signalement;
    }
}