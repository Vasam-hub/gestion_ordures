<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation d'un signalement (06_CONTRAT_API.md).
 * L'e-mail du citoyen n'est jamais retourné : seuls id et name sont exposés.
 */
class SignalementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'zone' => $this->whenLoaded('zone', fn () => [
                'id' => $this->zone->id,
                'nom' => $this->zone->nom,
            ]),
            'citoyen' => $this->whenLoaded('citoyen', fn () => [
                'id' => $this->citoyen->id,
                'name' => $this->citoyen->name,
            ]),
            'description' => $this->description,
            'statut' => $this->statut?->value,
            // Nombres JSON (et non chaînes) : le cast decimal:7 renvoie du texte.
            'latitude' => $this->latitude === null ? null : (float) $this->latitude,
            'longitude' => $this->longitude === null ? null : (float) $this->longitude,
            'poubelle_id' => $this->poubelle_id,
            'collecte_par' => $this->collecte_par,
            'collecte_at' => $this->collecte_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
