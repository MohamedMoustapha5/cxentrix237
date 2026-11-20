<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Utilisateur;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Création et modification d'un compte (F14). Le personnel RTA n'a pas de client ;
 * les autres rôles sont obligatoirement rattachés à un client.
 */
class EnregistrerUtilisateurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::AdministrerClients->value);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Utilisateur|null $utilisateur */
        $utilisateur = $this->route('utilisateur');
        $creation = $utilisateur === null;
        $rolesRta = array_map(fn (Role $role): string => $role->value, array_filter(Role::cases(), fn (Role $role): bool => $role->estInterneRta()));

        return [
            'nom' => ['required', 'string', 'max:80'],
            'prenom' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', Rule::unique('utilisateur', 'email')->ignore($utilisateur?->id_utilisateur, 'id_utilisateur')],
            'role' => ['required', new Enum(Role::class)],
            'id_client' => [
                Rule::requiredIf(fn (): bool => ! in_array($this->input('role'), $rolesRta, true)),
                Rule::prohibitedIf(fn (): bool => in_array($this->input('role'), $rolesRta, true) && $this->filled('id_client')),
                'nullable',
                'integer',
                'exists:client,id_client',
            ],
            'actif' => ['sometimes', 'boolean'],
            'mot_de_passe' => [$creation ? 'required' : 'nullable', 'string', Password::min(8)->letters()->numbers()],
        ];
    }

    /**
     * Le super administrateur ne peut pas se retirer ses propres droits ni désactiver son compte.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Utilisateur|null $utilisateur */
                $utilisateur = $this->route('utilisateur');

                if ($utilisateur === null || ! $utilisateur->is($this->user())) {
                    return;
                }

                if ($this->input('role') !== $utilisateur->role->value) {
                    $validator->errors()->add('role', 'Vous ne pouvez pas modifier votre propre rôle.');
                }

                if ($this->has('actif') && ! $this->boolean('actif')) {
                    $validator->errors()->add('actif', 'Vous ne pouvez pas désactiver votre propre compte.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_client.required' => 'Choisissez le client de cet utilisateur.',
            'id_client.prohibited' => 'Le personnel RTA ne doit être rattaché à aucun client.',
            'mot_de_passe.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
        ];
    }
}
