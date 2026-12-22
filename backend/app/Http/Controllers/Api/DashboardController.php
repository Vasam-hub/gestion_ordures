<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatutSignalement;
use App\Http\Controllers\Controller;
use App\Models\Signalement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Statistiques du dashboard (US-07 côté API, 06_CONTRAT_API.md).
 *
 * Note : le dashboard Blade de M3 lit les données via Eloquent (ADR-04).
 * Cet endpoint est prévu par le contrat pour le mobile et la complétude.
 */
class DashboardController extends Controller
{
    /**
     * GET /api/dashboard/stats (permission dashboard.read, gestionnaire).
     *
     * Le paramètre query organisation_id est ignoré silencieusement : la
     * permission Should dashboard.filtrer_organisation (US-11) n'est pas
     * implémentée au MVP. Comportement tolérant, cohérent avec les ajouts
     * non cassants (06_CONTRAT_API.md).
     */
    public function stats(Request $request): JsonResponse
    {
        Gate::authorize('dashboard.read');

        // Total de tous les signalements.
        $total = Signalement::query()->count();

        // Compteurs par statut (les 3 statuts sont toujours présents, même à 0).
        $parStatut = [
            StatutSignalement::EnAttente->value => Signalement::query()
                ->where('statut', StatutSignalement::EnAttente->value)->count(),
            StatutSignalement::EnCours->value => Signalement::query()
                ->where('statut', StatutSignalement::EnCours->value)->count(),
            StatutSignalement::Collecte->value => Signalement::query()
                ->where('statut', StatutSignalement::Collecte->value)->count(),
        ];

        // Compteurs par zone (jointure pour récupérer le nom de la zone).
        $parZone = Signalement::query()
            ->join('zones', 'zones.id', '=', 'signalements.zone_id')
            ->selectRaw('zones.id as zone_id, zones.nom as zone_nom, COUNT(*) as total')
            ->groupBy('zones.id', 'zones.nom')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'zone_id' => (int) $row->zone_id,
                'zone_nom' => $row->zone_nom,
                'total' => (int) $row->total,
            ])
            ->values()
            ->all();

        // Derniers 10 signalements créés (les plus récents).
        $derniers = Signalement::query()
            ->with(['zone' => fn ($q) => $q->withTrashed()])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (Signalement $s) => [
                'id' => $s->id,
                'zone_nom' => $s->zone?->nom,
                'statut' => $s->statut->value,
                'created_at' => $s->created_at,
            ])
            ->values()
            ->all();

        // Taux de collecte : rapport collecte / total. 0 si total = 0.
        $tauxCollecte = $total === 0
            ? 0.0
            : round($parStatut[StatutSignalement::Collecte->value] / $total, 4);

        return response()->json([
            'data' => [
                'total' => $total,
                'par_statut' => $parStatut,
                'par_zone' => $parZone,
                'derniers' => $derniers,
                'taux_collecte' => $tauxCollecte,
            ],
        ]);
    }
}
