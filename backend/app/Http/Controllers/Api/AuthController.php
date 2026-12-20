<?php

namespace App\Http\Controllers\Api;

use App\Enums\RoleUtilisateur;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

/**
 * Authentification de l'API (06_CONTRAT_API.md, US-01).
 */
class AuthController extends Controller
{
    /**
     * POST /api/register (public).
     * Le rôle attribué est toujours citoyen : un champ role présent dans le body
     * est ignoré (RM-22).
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        // validated() ne contient que name, email et password.
        $user = new User($request->validated());

        // Hors $fillable : assignés explicitement par le serveur.
        $user->role = RoleUtilisateur::Citoyen;
        $user->actif = true;
        $user->save();

        return response()->json([
            'data' => [
                'user' => (new UserResource($user))->resolve(),
                'token' => $user->createToken('mobile')->plainTextToken,
            ],
        ], 201);
    }

    /**
     * POST /api/login (public).
     * Message volontairement générique : il ne révèle ni l'existence du compte
     * ni son statut (RM-23).
     */
    public function login(LoginRequest $request): JsonResponse
    {
        // Comparaison insensible à la casse grâce à utf8mb4_unicode_ci (RM-08).
        // Un compte désactivé (soft delete) est introuvable ici.
        $user = User::where('email', $request->validated('email'))->first();

        if ($user === null
            || ! $user->actif
            || ! Hash::check($request->validated('password'), $user->password)) {
            return response()->json(['message' => 'Identifiants invalides.'], 401);
        }

        $user->last_login_at = now();
        $user->save();

        return response()->json([
            'data' => [
                'user' => (new UserResource($user))->resolve(),
                'token' => $user->createToken('mobile')->plainTextToken,
            ],
        ]);
    }

    /**
     * POST /api/logout (auth:sanctum).
     * Révoque uniquement le jeton courant : les autres appareils restent connectés.
     */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    /**
     * GET /api/me (auth:sanctum).
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
