<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Permission;
use App\Models\Site;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création d'une évaluation (état Brouillon) : une seule par site et par période.
 */
class CreerEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Site $site */
        $site = $this->route('site');

        return $this->user()->can(Permission::RealiserEvaluations->value)
            && $this->user()->peutAccederAuClient($site->id_client);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Site $site */
        $site = $this->route('site');

        return [
            'id_periode' => [
                'required',
                'integer',
                'exists:periode,id_periode',
                Rule::unique('evaluation', 'id_periode')->where('id_site', $site->id_site),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_periode.unique' => 'Une évaluation existe déjà pour ce site sur cette période.',
        ];
    }
}
