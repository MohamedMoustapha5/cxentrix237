<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\Permission;
use App\Models\Client;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création et modification d'un client (F13).
 */
class EnregistrerClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::AdministrerClients->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Client|null $client */
        $client = $this->route('client');

        return [
            'raison_sociale' => ['required', 'string', 'max:150', Rule::unique('client', 'raison_sociale')->ignore($client?->id_client, 'id_client')],
            'secteur' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'actif' => ['sometimes', 'boolean'],
        ];
    }
}
