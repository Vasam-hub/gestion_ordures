<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation de PATCH /api/users/{id} (US-26, US-12, RM-22).
 * Tous les champs sont facultatifs. Le champ role est refusé (RM-22).
 */
class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:100'],
            'actif' => ['sometimes', 'boolean'],
            'organisation_id' => ['sometimes', 'nullable', 'integer', 'exists:organisations,id'],
            'zone_ids' => ['sometimes', 'nullable', 'array'],
            'zone_ids.*' => ['integer', 'exists:zones,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.string' => 'Le nom doit être une chaîne.',
            'name.max' => 'Le nom ne peut pas dépasser 100 caractères.',
            'actif.boolean' => 'Le statut actif doit être un booléen.',
            'organisation_id.exists' => 'L\'organisation n\'existe pas.',
            'zone_ids.array' => 'Les zones doivent être un tableau.',
            'zone_ids.*.exists' => 'Une des zones n\'existe pas.',
        ];
    }

    /**
     * RM-22 : le champ role n'est jamais accepté en modification.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->has('role')) {
                $validator->errors()->add('role', 'Le rôle ne peut pas être modifié.');
            }
        });
    }
}
