<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation publique d'un utilisateur (06_CONTRAT_API.md).
 * Le mot de passe n'est jamais retourné.
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'organisation_id' => $this->organisation_id,
            'actif' => $this->actif,
            // US-25 : pour un collecteur, la liste de ses zones { id, nom }.
            // Pour les autres rôles, zones = [] (tableau vide).
            'zones' => $this->whenLoaded('zones', fn () => $this->zones->map(fn ($zone) => [
                'id' => $zone->id,
                'nom' => $zone->nom,
            ])->values()->all(), []),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
