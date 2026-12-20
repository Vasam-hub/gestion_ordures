<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation de POST /api/login (06_CONTRAT_API.md).
 * Seule la présence des champs est vérifiée ici : les identifiants et le
 * statut du compte (RM-23) sont contrôlés dans le contrôleur, avec un message
 * générique.
 */
class LoginRequest extends FormRequest
{
    /**
     * Route publique : aucune autorisation à vérifier.
     */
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
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => "L'adresse e-mail est obligatoire.",
            'password.required' => 'Le mot de passe est obligatoire.',
        ];
    }
}
