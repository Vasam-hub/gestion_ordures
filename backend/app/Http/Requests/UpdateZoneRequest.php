<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de PATCH /api/zones/{zone} (06_CONTRAT_API.md, RM-07).
 */
class UpdateZoneRequest extends FormRequest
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
            // Facultatif, mais s'il est présent il ne peut pas être vide.
            // La zone en cours est exclue du contrôle d'unicité.
            'nom' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('zones', 'nom')->ignore($this->route('zone')),
            ],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom de la zone ne peut pas être vide.',
            'nom.max' => 'Le nom de la zone ne doit pas dépasser 100 caractères.',
            'nom.unique' => 'Une zone porte déjà ce nom.',
            'description.max' => 'La description ne doit pas dépasser 1000 caractères.',
        ];
    }
}
