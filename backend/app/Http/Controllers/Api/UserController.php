<?php

namespace App\Http\Controllers\Api;

use App\Enums\RoleUtilisateur;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Comptes collecteur et gestionnaire (US-24, US-25, US-26, US-12, RM-21, RM-22).
 * Le citoyen s'inscrit via /api/register — pas via cet endpoint.
 */
class UserController extends Controller
{
    /**
     * GET /api/users (US-25). Filtres query role et actif. Pas de pagination au MVP.
     * Pour un collecteur, la réponse inclut ses zones. Pour les autres, zones = [].
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

                $filters = $request->validate([
            'role' => ['sometimes', 'in:citoyen,collecteur,gestionnaire'],
            'actif' => ['sometimes', 'in:true,false,1,0'],
        ], [
            'role.in' => 'Le rôle doit valoir citoyen, collecteur ou gestionnaire.',
            'actif.in' => 'Le statut actif doit valoir true ou false.',
        ]);

        $query = User::query()->with('zones');

        if (isset($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (isset($filters['actif'])) {
            $query->where('actif', $filters['actif'] === 'true' || $filters['actif'] === '1');
        }
        // Pas de pagination au MVP (06_CONTRAT_API.md).
        return UserResource::collection($query->orderBy('name')->get());
    }

    /**
     * POST /api/users (US-24). Crée un compte collecteur ou gestionnaire.
     * Transaction sur la création + zone_collecteur (ROLLBACK si zone inexistante).
     * forceFill pour role, organisation_id, actif (RM-22).
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            // RM-22 : role, organisation_id, actif hors $fillable -> forceFill.
            $user->forceFill([
                'role' => RoleUtilisateur::from($data['role']),
                'organisation_id' => $data['organisation_id'] ?? null,
                'actif' => true,
            ]);
            $user->save();

            // US-24 / RM-06 : affectation des zones pour un collecteur.
            if ($user->role === RoleUtilisateur::Collecteur && ! empty($data['zone_ids'])) {
                $user->zones()->sync($data['zone_ids']);
            }

            return $user;
        });

        $user->load('zones');

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    /**
     * PATCH /api/users/{user} (US-26, US-12). Modifie name, actif, organisation_id, zone_ids.
     * Refuse role (RM-22, 422). Garde-fou D4 : pas de désactivation du dernier gestionnaire actif,
     * pas d'auto-désactivation.
     */
    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        Gate::authorize('update', $user);

        $data = $request->validated();

        // US-26 : zone_ids fourni pour un non-collecteur -> 422.
        if (array_key_exists('zone_ids', $data) && $user->role !== RoleUtilisateur::Collecteur) {
            throw ValidationException::withMessages([
                'zone_ids' => ['Seul un collecteur peut être affecté à des zones.'],
            ]);
        }

        // HYPOTHÈSE D4 : pas d'auto-désactivation.
        if (array_key_exists('actif', $data) && $data['actif'] === false && $user->id === $request->user()->id) {
            throw ValidationException::withMessages([
                'actif' => ['Un gestionnaire ne peut pas se désactiver lui-même.'],
            ]);
        }

        // HYPOTHÈSE D4 : pas de désactivation du dernier gestionnaire actif.
        if (array_key_exists('actif', $data) && $data['actif'] === false
            && $user->role === RoleUtilisateur::Gestionnaire
            && $this->estDernierGestionnaireActif($user)) {
            throw ValidationException::withMessages([
                'actif' => ['Le dernier gestionnaire actif ne peut pas être désactivé.'],
            ]);
        }

        DB::transaction(function () use ($user, $data) {
            if (array_key_exists('name', $data)) {
                $user->name = $data['name'];
            }
            if (array_key_exists('actif', $data)) {
                $user->actif = (bool) $data['actif'];
            }
            if (array_key_exists('organisation_id', $data)) {
                $user->organisation_id = $data['organisation_id'];
            }
            // RM-22 : role n'est jamais modifiable (déjà refusé par la Request).
            $user->save();

            if (array_key_exists('zone_ids', $data)) {
                // US-12 : zone_ids remplace entièrement la liste.
                $user->zones()->sync($data['zone_ids'] ?? []);
            }
        });

        $user->load('zones');

        return new UserResource($user);
    }

    /**
     * DELETE /api/users/{user} (US-26). Désactivation logique (actif=false, deleted_at=NOW).
     * Garde-fous D4 : pas d'auto-désactivation, pas de désactivation du dernier gestionnaire actif.
     * RM-13 : la désactivation réussit même si l'utilisateur a des signalements.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        Gate::authorize('delete', $user);

        // HYPOTHÈSE D4 : pas d'auto-désactivation.
        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages([
                'user' => ['Un gestionnaire ne peut pas se désactiver lui-même.'],
            ]);
        }

        // HYPOTHÈSE D4 : pas de désactivation du dernier gestionnaire actif.
        if ($user->role === RoleUtilisateur::Gestionnaire && $this->estDernierGestionnaireActif($user)) {
            throw ValidationException::withMessages([
                'user' => ['Le dernier gestionnaire actif ne peut pas être désactivé.'],
            ]);
        }

        $user->forceFill(['actif' => false])->save();
        $user->delete(); // SoftDelete (deleted_at = NOW).

        return response()->json(null, 204);
    }

    private function estDernierGestionnaireActif(User $user): bool
    {
        return User::query()
            ->where('role', RoleUtilisateur::Gestionnaire->value)
            ->where('actif', true)
            ->where('id', '!=', $user->id)
            ->doesntExist();
    }
}
