<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\Permission;
use App\Models\ReponseClient;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Écart d'une réponse abusive (doublon, champs incohérents) : le motif est obligatoire (CDC §7.6).
 */
class EcarterReponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ReponseClient $reponse */
        $reponse = $this->route('reponse');

        return $this->user()->can(Permission::AdministrerClients->value)
            && $this->user()->peutAccederAuClient($reponse->pointContact->site->id_client);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'motif' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motif.required' => 'Indiquez pourquoi cette réponse est écartée.',
        ];
    }
}
