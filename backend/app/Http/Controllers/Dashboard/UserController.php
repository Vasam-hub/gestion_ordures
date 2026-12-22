<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\RoleUtilisateur;
use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'role' => ['nullable', Rule::in([
                RoleUtilisateur::Citoyen->value,
                RoleUtilisateur::Collecteur->value,
                RoleUtilisateur::Gestionnaire->value,
            ])],
            'actif' => ['nullable', Rule::in(['true', 'false', '1', '0'])],
        ]);

        $query = User::query()->with('zones');

        if (array_key_exists('role', $filters) && $filters['role'] !== null) {
            $query->where('role', $filters['role']);
        }

        if (array_key_exists('actif', $filters) && $filters['actif'] !== null) {
            $query->where('actif', $request->boolean('actif'));
        } else {
            $query->where('actif', true);
        }

        $users = $query
            ->orderBy('name')
            ->get();

        return view('dashboard.users.index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => [
                RoleUtilisateur::Citoyen->value,
                RoleUtilisateur::Collecteur->value,
                RoleUtilisateur::Gestionnaire->value,
            ],
        ]);
    }

    public function create(): View
    {
        return view('dashboard.users.create', [
            'organisations' => Organisation::query()
                ->where('actif', true)
                ->orderBy('nom')
                ->get(),
            'zones' => Zone::query()
                ->where('actif', true)
                ->orderBy('nom')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! in_array($request->input('role'), [
            RoleUtilisateur::Collecteur->value,
            RoleUtilisateur::Gestionnaire->value,
        ], true)) {
            abort(422, 'Le rôle doit être collecteur ou gestionnaire.');
        }

        $validated = $this->validateStore($request);

        if (
            $validated['role'] === RoleUtilisateur::Gestionnaire->value
            && array_key_exists('zone_ids', $request->all())
        ) {
            abort(422, 'Les zones ne sont pas applicables à un gestionnaire.');
        }

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            $user->forceFill([
                'role' => RoleUtilisateur::from($validated['role']),
                'organisation_id' => $validated['organisation_id'] ?? null,
                'actif' => true,
            ])->save();

            if (
                $validated['role'] === RoleUtilisateur::Collecteur->value
                && isset($validated['zone_ids'])
            ) {
                $user->zones()->sync($validated['zone_ids']);
            }
        });

        return redirect()
            ->route('dashboard.users.index')
            ->with('success', 'Le compte a été créé.');
    }

    public function edit(User $user): View
    {
        return view('dashboard.users.edit', [
            'user' => $user,
            'organisations' => Organisation::query()
                ->where('actif', true)
                ->orderBy('nom')
                ->get(),
            'zones' => Zone::query()
                ->where('actif', true)
                ->orderBy('nom')
                ->get(),
            'selectedZoneIds' => $user->zones()->pluck('zones.id')->all(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if (array_key_exists('role', $request->all())) {
            abort(422, 'Le rôle ne peut pas être modifié.');
        }

        $validated = $this->validateUpdate($request);

        if (
            $user->role === RoleUtilisateur::Gestionnaire
            && array_key_exists('zone_ids', $request->all())
        ) {
            abort(422, 'Les zones ne sont pas applicables à un gestionnaire.');
        }

        $actif = $request->boolean('actif');

        if (
            $user->role === RoleUtilisateur::Gestionnaire
            && $user->actif
            && ! $actif
            && ! $this->hasAnotherActiveManager($user)
        ) {
            abort(422, 'Le dernier gestionnaire actif ne peut pas être désactivé.');
        }

        DB::transaction(function () use ($user, $validated, $actif): void {
            $user->forceFill([
                'name' => $validated['name'],
                'actif' => $actif,
                'organisation_id' => $validated['organisation_id'] ?? null,
            ])->save();

            if ($user->role === RoleUtilisateur::Collecteur) {
                $user->zones()->sync($validated['zone_ids'] ?? []);
            }
        });

        return redirect()
            ->route('dashboard.users.index')
            ->with('success', 'Le compte a été modifié.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if (
            $user->role === RoleUtilisateur::Gestionnaire
            && $user->getKey() === Auth::id()
        ) {
            abort(422, 'Un gestionnaire ne peut pas se désactiver lui-même.');
        }

        if (
            $user->role === RoleUtilisateur::Gestionnaire
            && $user->actif
            && ! $this->hasAnotherActiveManager($user)
        ) {
            abort(422, 'Le dernier gestionnaire actif ne peut pas être désactivé.');
        }

        DB::transaction(function () use ($user): void {
            $user->actif = false;
            $user->save();
            $user->delete();
        });

        return redirect()
            ->route('dashboard.users.index')
            ->with('success', 'Le compte a été désactivé.');
    }

    /**
     * @return array{name: string, email: string, password: string, role: string,
     *     organisation_id?: int|null, zone_ids?: array<int, int>}
     */
    private function validateStore(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email'),
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => [
                'required',
                Rule::in([
                    RoleUtilisateur::Collecteur->value,
                    RoleUtilisateur::Gestionnaire->value,
                ]),
            ],
            'organisation_id' => [
                'nullable',
                'integer',
                Rule::exists('organisations', 'id'),
            ],
            'zone_ids' => ['nullable', 'array'],
            'zone_ids.*' => [
                'integer',
                Rule::exists('zones', 'id'),
            ],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'name.max' => 'Le nom ne peut pas dépasser 100 caractères.',
            'email.email' => 'L’adresse email doit être valide.',
            'email.unique' => 'Cette adresse email est déjà utilisée.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
            'role.in' => 'Le rôle doit être collecteur ou gestionnaire.',
            'organisation_id.exists' => 'Cette organisation n’existe pas.',
            'zone_ids.*.exists' => 'Une zone sélectionnée n’existe pas.',
        ]);
    }

    /**
     * @return array{name: string, actif: bool, organisation_id?: int|null,
     *     zone_ids?: array<int, int>}
     */
    private function validateUpdate(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'actif' => ['required', 'boolean'],
            'organisation_id' => [
                'nullable',
                'integer',
                Rule::exists('organisations', 'id'),
            ],
            'zone_ids' => ['nullable', 'array'],
            'zone_ids.*' => [
                'integer',
                Rule::exists('zones', 'id'),
            ],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'name.max' => 'Le nom ne peut pas dépasser 100 caractères.',
            'actif.boolean' => 'La valeur d’activité est invalide.',
            'organisation_id.exists' => 'Cette organisation n’existe pas.',
            'zone_ids.*.exists' => 'Une zone sélectionnée n’existe pas.',
        ]);
    }

    private function hasAnotherActiveManager(User $user): bool
    {
        return User::query()
            ->where('role', RoleUtilisateur::Gestionnaire->value)
            ->where('actif', true)
            ->where('id', '!=', $user->getKey())
            ->exists();
    }
}
