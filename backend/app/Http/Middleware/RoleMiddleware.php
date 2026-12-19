<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Niveau 1 du contrôle d'accès (04_RBAC.md) : vérifie que l'utilisateur
 * authentifié possède l'un des rôles requis par la route.
 *
 * Usage : ->middleware(['auth:sanctum', 'role:collecteur,gestionnaire'])
 *
 * Il ne connaît pas l'objet manipulé : c'est le rôle des Policies (niveau 2)
 * et du contrôleur (niveau 3).
 */
class RoleMiddleware
{
    /**
     * @param  string  ...$roles  Rôles autorisés (citoyen, collecteur, gestionnaire).
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Normalement impossible : auth:sanctum doit précéder ce middleware.
        if ($user === null) {
            return response()->json(['message' => 'Non authentifié.'], 401);
        }

        // Comparaison sur la valeur de l'enum. Un rôle inconnu dans $roles
        // ne correspond à aucun utilisateur : la requête est refusée.
        if (! in_array($user->role?->value, $roles, true)) {
            return response()->json(
                ['message' => "Vous n'avez pas le droit d'effectuer cette action."],
                403
            );
        }

        return $next($request);
    }
}
