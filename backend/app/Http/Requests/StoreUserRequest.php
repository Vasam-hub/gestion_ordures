<?php

namespace App\Http\Requests;

use App\Enums\RoleUtilisateur;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validation de POST /api/users (US-24, RM-08, RM-21, RM-22).
 * Le rôle citoyen est refusé : le citoyen s'inscrit via /api/register.
 */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        // L'autorisation est faite par la Policy (UserPolicy::create) dans le contrôleur.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
            'role' => [
                'required',
                Rule::in([
                    RoleUtilisateur::Collecteur->value,
                    RoleUtilisateur::Gestionnaire->value,
                ]),
            ],
            'organisation_id' => ['nullable', 'integer', 'exists:organisations,id'],
            'zone_ids' => ['nullable', 'array'],
            'zone_ids.*' => ['integer', 'exists:zones,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire.',
            'name.max' => 'Le nom ne peut pas dépasser 100 caractères.',
            'email.required' => 'L\'email est obligatoire.',
            'email.email' => 'L\'email doit être une adresse valide.',
            'email.unique' => 'Cet email est déjà utilisé.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'role.required' => 'Le rôle est obligatoire.',
            'role.in' => 'Le rôle doit valoir collecteur ou gestionnaire.',
            'organisation_id.exists' => 'L\'organisation n\'existe pas.',
            'zone_ids.array' => 'Les zones doivent être un tableau.',
            'zone_ids.*.exists' => 'Une des zones n\'existe pas.',
        ];
    }

    /**
     * Refus explicite de zone_ids pour un gestionnaire (US-24, RM-06).
     * Un gestionnaire n'est affecté à aucune zone.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $role = $this->input('role');
            $zoneIds = $this->input('zone_ids');

            if ($role === RoleUtilisateur::Gestionnaire->value && ! empty($zoneIds)) {
                $validator->errors()->add(
                    'zone_ids',
                    'Un gestionnaire ne peut pas être affecté à des zones.'
                );
            }
        });
    }
}
