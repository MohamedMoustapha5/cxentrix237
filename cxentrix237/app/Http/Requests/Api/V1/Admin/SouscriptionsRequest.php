<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Modules sectoriels activés pour un client (F15).
 */
class SouscriptionsRequest extends FormRequest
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
            'modules' => ['present', 'array'],
            'modules.*' => ['integer', 'distinct', 'exists:module,id_module'],
        ];
    }
}
