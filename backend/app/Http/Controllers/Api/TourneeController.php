<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Signalement;
use App\Models\Zone;
use App\Services\ItineraireService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Tournées (US-28 — optimisation d'itinéraire simple).
 *
 * ⚠️ Option A : l'algorithme d'optimisation est UNIQUE et vit dans
 * App\Services\ItineraireService (owner M3). Ce contrôleur CONSOMME le
 * service et ne réécrit PAS l'algorithme.
 */
class TourneeController extends Controller
{
    /**
     * GET /api/tournees/suggestion?zone_id={id} (US-28).
     *
     * Permission : signalement.read.zone (collecteur affecté à la zone, ou
     * gestionnaire). Citoyen → 403. Invité → 401 (auth:sanctum).
     * Zone inexistante → 404. zone_id manquant → 422.
     *
     * ⚠️ Option A : appelle ItineraireService::suggerer($zone) — ne réécrit
     * pas l'algorithme (nearest neighbor + Haversine, RM-26).
     */
    public function suggestion(Request $request, ItineraireService $itineraireService): JsonResponse
    {
        $data = $request->validate([
            'zone_id' => ['required', 'integer'],
        ], [
            'zone_id.required' => 'La zone est obligatoire.',
            'zone_id.integer' => 'La zone est invalide.',
        ]);

        // Zone inexistante ou soft-deleted → 404 (findOrFail).
        $zone = Zone::findOrFail($data['zone_id']);

        // Vérification contextuelle : collecteur affecté à la zone, ou gestionnaire.
        // Citoyen → 403. Collecteur hors zone → 403 (non-divulgation, pas 404).
        Gate::authorize('viewZone', [Signalement::class, $zone]);

        // ⚠️ Option A : on appelle le service, on ne réécrit pas l'algorithme.
        $itineraire = $itineraireService->suggerer($zone);

        return response()->json(['data' => $itineraire]);
    }
}
