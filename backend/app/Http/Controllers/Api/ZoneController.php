<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreZoneRequest;
use App\Http\Requests\UpdateZoneRequest;
use App\Http\Resources\ZoneResource;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Zones de collecte (06_CONTRAT_API.md, D6).
 * Lecture : tout utilisateur authentifié. Écriture : gestionnaire seul.
 */
class ZoneController extends Controller
{
    /**
     * GET /api/zones (permission zone.read).
     * Zones actives et non supprimées, triées par nom croissant.
     */
    public function index(): AnonymousResourceCollection
    {
        $zones = Zone::where('actif', true)->orderBy('nom')->get();

        return ZoneResource::collection($zones);
    }

    /**
     * POST /api/zones (permission zone.manage, RM-07).
     */
    public function store(StoreZoneRequest $request): JsonResponse
    {
        Gate::authorize('manage', Zone::class);

        $zone = Zone::create([...$request->validated(), 'actif' => true]);

        return (new ZoneResource($zone))->response()->setStatusCode(201);
    }

    /**
     * PATCH /api/zones/{zone} (permission zone.manage, RM-07).
     * Une zone supprimée logiquement est introuvable : 404.
     */
    public function update(UpdateZoneRequest $request, Zone $zone): ZoneResource
    {
        Gate::authorize('manage', Zone::class);

        $zone->update($request->validated());

        return new ZoneResource($zone);
    }

    /**
     * DELETE /api/zones/{zone} (permission zone.manage, RM-12).
     * Suppression logique : actif passe à false et deleted_at est renseigné.
     * Refusée si la zone est référencée par un signalement ou un collecteur.
     */
    public function destroy(Zone $zone): Response
    {
        Gate::authorize('manage', Zone::class);

        if ($zone->signalements()->exists() || $zone->collecteurs()->exists()) {
            throw ValidationException::withMessages([
                'zone' => ['Cette zone ne peut pas être supprimée : elle est référencée par des signalements ou des collecteurs.'],
            ]);
        }

        DB::transaction(function () use ($zone) {
            $zone->update(['actif' => false]);
            $zone->delete();
        });

        return response()->noContent();
    }
}
