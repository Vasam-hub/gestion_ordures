<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation de POST /api/zones (06_CONTRAT_API.md, RM-07).
 * Le contrôle du rôle est fait par le middleware role:gestionnaire et par
 * ZonePolicy, pas ici.
 */
class StoreZoneRequest extends FormRequest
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
            // Unicité insensible à la casse grâce à utf8mb4_unicode_ci (RM-07).
            'nom' => ['required', 'string', 'max:100', 'unique:zones,nom'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom de la zone est obligatoire.',
            'nom.max' => 'Le nom de la zone ne doit pas dépasser 100 caractères.',
            'nom.unique' => 'Une zone porte déjà ce nom.',
            'description.max' => 'La description ne doit pas dépasser 1000 caractères.',
        ];
    }
}
