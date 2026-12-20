<?php

namespace App\Http\Controllers\Api;

use App\Enums\RoleUtilisateur;
use App\Enums\StatutSignalement;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSignalementRequest;
use App\Http\Resources\SignalementResource;
use App\Models\Poubelle;
use App\Models\Signalement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Signalements (06_CONTRAT_API.md, US-02, US-03, US-04, US-07).
 * Le changement de statut (PATCH /signalements/{id}/statut) est au Sprint 2.
 */
class SignalementController extends Controller
{
    /**
     * Relations chargées avec chaque signalement. Le citoyen est chargé même
     * si son compte a été désactivé : ses signalements restent intacts (RM-13).
     *
     * @return array<string, mixed>
     */
    private function relations(): array
    {
        return [
            'zone' => fn ($query) => $query->withTrashed(),
            'citoyen' => fn ($query) => $query->withTrashed(),
        ];
    }

    /**
     * GET /api/signalements.
     * Périmètre selon le rôle : citoyen (ses signalements), collecteur (ses
     * zones affectées, RM-06), gestionnaire (tous).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'statut' => ['sometimes', Rule::in(array_column(StatutSignalement::cases(), 'value'))],
            'zone_id' => ['sometimes', 'integer'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'sort' => ['sometimes', Rule::in(['created_at_asc', 'created_at_desc'])],
        ], [
            'statut.in' => 'Le statut doit valoir en_attente, en_cours ou collecte.',
            'zone_id.integer' => 'La zone est invalide.',
            'page.integer' => 'La page doit être un entier.',
            'page.min' => 'La page doit valoir au moins 1.',
            'per_page.integer' => 'Le nombre par page doit être un entier.',
            'per_page.min' => 'Le nombre par page doit valoir au moins 1.',
            'per_page.max' => 'Le nombre par page ne peut pas dépasser 100.',
            'sort.in' => 'Le tri doit valoir created_at_asc ou created_at_desc.',
        ]);

        $user = $request->user();
        $query = Signalement::query()->with($this->relations());

        // Périmètre selon le rôle. La liste des zones du collecteur est lue à
        // chaque requête, jamais mise en cache (04_RBAC.md, niveau 3).
        match ($user->role) {
            RoleUtilisateur::Citoyen => $query->where('citoyen_id', $user->id),
            RoleUtilisateur::Collecteur => $query->whereIn('zone_id', $user->zones()->pluck('zones.id')),
            RoleUtilisateur::Gestionnaire => null,
        };

        // Les filtres statut et zone_id se cumulent par ET logique.
        $query
            ->when($filters['statut'] ?? null, fn ($q, $statut) => $q->where('statut', $statut))
            ->when($filters['zone_id'] ?? null, fn ($q, $zoneId) => $q->where('zone_id', $zoneId));

        // Tri par défaut : plus récent d'abord. created_at_asc sert l'itinéraire (D8).
        $direction = ($filters['sort'] ?? 'created_at_desc') === 'created_at_asc' ? 'asc' : 'desc';
        $query->orderBy('created_at', $direction)->orderBy('id', $direction);

        return SignalementResource::collection(
            $query->paginate($filters['per_page'] ?? 20)
        );
    }

    /**
     * POST /api/signalements (permission signalement.create, RM-01, RM-02, RM-15, RM-16, RM-17).
     */
    public function store(StoreSignalementRequest $request): JsonResponse
    {
        Gate::authorize('create', Signalement::class);

        $data = $request->validated();

        // RM-16 : sans coordonnées explicites, on copie celles de la poubelle.
        // La validation a déjà vérifié qu'elle appartient au citoyen (RM-15).
        if (! empty($data['poubelle_id']) && ($data['latitude'] ?? null) === null) {
            $poubelle = Poubelle::findOrFail($data['poubelle_id']);
            $data['latitude'] = $poubelle->latitude;
            $data['longitude'] = $poubelle->longitude;
        }

        $signalement = new Signalement($data);

        // Hors $fillable : assignés par le serveur, jamais depuis le body.
        $signalement->citoyen_id = $request->user()->id;
        $signalement->statut = StatutSignalement::EnAttente;
        $signalement->save();

        $signalement->load($this->relations());

        return (new SignalementResource($signalement))->response()->setStatusCode(201);
    }

    /**
     * GET /api/signalements/{signalement}.
     * 403 si le signalement existe mais est hors périmètre (non-divulgation),
     * 404 s'il n'existe pas.
     */
    public function show(Signalement $signalement): SignalementResource
    {
        Gate::authorize('view', $signalement);

        $signalement->load($this->relations());

        return new SignalementResource($signalement);
    }
}
