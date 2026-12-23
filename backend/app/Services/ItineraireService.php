<?php

namespace App\Services;

use App\Enums\StatutSignalement;
use App\Models\Signalement;
use App\Models\Zone;

class ItineraireService
{
    private const VITESSE_KMH = 15;

    private const RAYON_TERRE_KM = 6371;

    /**
     * @return array{
     *     zone: array{id: int, nom: string},
     *     ordre_visite: array<int, array{
     *         position: int,
     *         signalement_id: int,
     *         description: string|null,
     *         statut: string,
     *         latitude: float,
     *         longitude: float,
     *         distance_depuis_precedent_km: float,
     *         temps_estime_min: float
     *     }>,
     *     distance_totale_km: float,
     *     temps_estime_total_min: float,
     *     signalements_sans_coordonnees: array<int, array{
     *         signalement_id: int,
     *         description: string|null,
     *         created_at: string
     *     }>
     * }
     */
    public function suggerer(Zone $zone): array
    {
        $signalements = $zone->signalements()
            ->where('statut', '!=', StatutSignalement::Collecte->value)
            ->get();

        $localisables = $signalements
            ->filter(fn (Signalement $signalement): bool => $signalement->latitude !== null
                && $signalement->longitude !== null)
            ->sortBy(fn (Signalement $signalement): array => [
                $signalement->created_at->getTimestamp(),
                $signalement->getKey(),
            ])
            ->values();

        $sansCoordonnees = $signalements
            ->filter(fn (Signalement $signalement): bool => $signalement->latitude === null
                || $signalement->longitude === null)
            ->sortBy(fn (Signalement $signalement): array => [
                $signalement->created_at->getTimestamp(),
                $signalement->getKey(),
            ])
            ->values();

        $ordreVisite = [];
        $restants = $localisables;
        $precedent = null;
        $distanceTotale = 0.0;
        $tempsTotal = 0.0;

        while ($restants->isNotEmpty()) {
            $suivant = $precedent === null
                ? $restants->first()
                : $restants
                    ->sortBy(fn (Signalement $signalement): array => [
                        $this->haversine($precedent, $signalement),
                        $signalement->getKey(),
                    ])
                    ->first();

            $restants = $restants
                ->reject(fn (Signalement $signalement): bool => $signalement->getKey() === $suivant->getKey())
                ->values();

            $distance = $precedent === null
                ? 0.0
                : $this->haversine($precedent, $suivant);
            $temps = $precedent === null
                ? 0.0
                : ($distance / self::VITESSE_KMH) * 60;

            $distanceTotale += $distance;
            $tempsTotal += $temps;

            $ordreVisite[] = [
                'position' => count($ordreVisite) + 1,
                'signalement_id' => $suivant->getKey(),
                'description' => $suivant->description,
                'statut' => $suivant->statut->value,
                'latitude' => (float) $suivant->latitude,
                'longitude' => (float) $suivant->longitude,
                'distance_depuis_precedent_km' => $distance,
                'temps_estime_min' => $temps,
            ];

            $precedent = $suivant;
        }

        return [
            'zone' => [
                'id' => $zone->getKey(),
                'nom' => $zone->nom,
            ],
            'ordre_visite' => $ordreVisite,
            'distance_totale_km' => $distanceTotale,
            'temps_estime_total_min' => $tempsTotal,
            'signalements_sans_coordonnees' => $sansCoordonnees
                ->map(fn (Signalement $signalement): array => [
                    'signalement_id' => $signalement->getKey(),
                    'description' => $signalement->description,
                    'created_at' => $signalement->created_at->toISOString(),
                ])
                ->all(),
        ];
    }

    private function haversine(Signalement $depart, Signalement $arrivee): float
    {
        $latitudeDepart = deg2rad((float) $depart->latitude);
        $latitudeArrivee = deg2rad((float) $arrivee->latitude);
        $deltaLatitude = $latitudeArrivee - $latitudeDepart;
        $deltaLongitude = deg2rad(
            (float) $arrivee->longitude - (float) $depart->longitude
        );

        $a = sin($deltaLatitude / 2) ** 2
            + cos($latitudeDepart)
            * cos($latitudeArrivee)
            * sin($deltaLongitude / 2) ** 2;

        return 2 * self::RAYON_TERRE_KM * asin(sqrt($a));
    }
}
