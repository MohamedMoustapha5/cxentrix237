<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création et modification d'un point de collecte QR. Le code QR est généré par le système.
 */
class EnregistrerPointContactRequest extends FormRequest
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
        return [
            'libelle' => [$this->isMethod('post') ? 'required' : 'sometimes', 'string', 'max:120'],
            'actif' => ['sometimes', 'boolean'],
        ];
    }
}
