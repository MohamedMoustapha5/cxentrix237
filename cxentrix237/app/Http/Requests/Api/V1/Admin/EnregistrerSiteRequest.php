<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création et modification d'un site évalué.
 */
class EnregistrerSiteRequest extends FormRequest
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
            'nom_site' => ['required', 'string', 'max:150'],
            'ville' => ['required', 'string', 'max:80'],
            'adresse' => ['nullable', 'string', 'max:255'],
        ];
    }
}
