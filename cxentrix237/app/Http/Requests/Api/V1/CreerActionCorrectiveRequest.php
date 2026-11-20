<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Permission;
use App\Enums\Priorite;
use App\Enums\Role;
use App\Enums\StatutEvaluation;
use App\Models\Evaluation;
use App\Services\CalculEvaluationService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

/**
 * Action corrective proposée depuis une non-conformité de l'évaluation (UC06 étape 5, CDC §7.5) :
 * description, responsable du client, échéance et priorité. Le suivi complet arrive à l'étape 8.
 */
class CreerActionCorrectiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Evaluation $evaluation */
        $evaluation = $this->route('evaluation');

        return $this->user()->can(Permission::RealiserEvaluations->value)
            && $this->user()->peutAccederAuClient($evaluation->site->id_client);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Evaluation $evaluation */
        $evaluation = $this->route('evaluation');

        return [
            'description' => ['required', 'string', 'max:1000'],
            'priorite' => ['required', new Enum(Priorite::class)],
            'echeance' => ['required', 'date', 'after_or_equal:today'],
            'id_responsable' => [
                'required',
                'integer',
                Rule::exists('utilisateur', 'id_utilisateur')
                    ->where('id_client', $evaluation->site->id_client)
                    ->where('actif', true)
                    ->whereNotIn('role', [Role::SuperAdmin->value, Role::Consultant->value]),
            ],
            'id_indicateur' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Evaluation $evaluation */
                $evaluation = $this->route('evaluation');

                if ($evaluation->statut !== StatutEvaluation::Ouverte) {
                    $validator->errors()->add('description', "L'évaluation est « {$evaluation->statut->libelle()} » : les actions se créent depuis une évaluation « Ouverte ».");

                    return;
                }

                if ($this->filled('id_indicateur') && ! $validator->errors()->has('id_indicateur')) {
                    $existe = app(CalculEvaluationService::class)->moduleEvalue($evaluation)
                        ->indicateurs()->where('id_indicateur', $this->integer('id_indicateur'))->exists();

                    if (! $existe) {
                        $validator->errors()->add('id_indicateur', "Cet indicateur ne fait pas partie de la grille de l'évaluation.");
                    }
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
            'id_responsable.required' => 'Choisissez le responsable de l’action.',
            'id_responsable.exists' => 'Le responsable doit être un utilisateur actif du client.',
            'echeance.after_or_equal' => 'L’échéance ne peut pas être dans le passé.',
        ];
    }
}
