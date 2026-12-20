<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de POST /api/signalements (06_CONTRAT_API.md).
 * Le contrôle du rôle est fait par le middleware role:citoyen et par
 * SignalementPolicy::create, pas ici.
 * Ne sont jamais lus depuis le body : citoyen_id, statut, collecte_par et
 * collecte_at (assignés par le serveur).
 */
class StoreSignalementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // RM-01 : une zone existante, active et non supprimée.
            'zone_id' => [
                'required',
                'integer',
                Rule::exists('zones', 'id')->where(
                    fn ($query) => $query->where('actif', true)->whereNull('deleted_at')
                ),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            // RM-17 : les deux coordonnées ou aucune, dans les bornes.
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            // RM-15 : la poubelle référencée appartient au citoyen connecté.
            'poubelle_id' => [
                'nullable',
                'integer',
                Rule::exists('poubelles', 'id')->where(
                    fn ($query) => $query
                        ->where('user_id', $this->user()->id)
                        ->where('actif', true)
                        ->whereNull('deleted_at')
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'zone_id.required' => 'La zone est obligatoire.',
            'zone_id.integer' => 'La zone est invalide.',
            'zone_id.exists' => "Cette zone n'existe pas ou n'est plus active.",
            'description.max' => 'La description ne doit pas dépasser 1000 caractères.',
            'latitude.numeric' => 'La latitude doit être un nombre.',
            'latitude.between' => 'La latitude doit être comprise entre -90 et 90.',
            'latitude.required_with' => 'La latitude est obligatoire quand la longitude est fournie.',
            'longitude.numeric' => 'La longitude doit être un nombre.',
            'longitude.between' => 'La longitude doit être comprise entre -180 et 180.',
            'longitude.required_with' => 'La longitude est obligatoire quand la latitude est fournie.',
            'poubelle_id.integer' => 'La poubelle est invalide.',
            'poubelle_id.exists' => "Cette poubelle n'existe pas ou ne vous appartient pas.",
        ];
    }
}
