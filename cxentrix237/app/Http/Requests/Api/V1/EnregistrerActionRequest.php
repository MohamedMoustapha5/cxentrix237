<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Permission;
use App\Enums\Priorite;
use App\Enums\Role;
use App\Models\ActionCorrective;
use App\Models\Evaluation;
use App\Models\Indicateur;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

/**
 * Création (UC10, étape 1 : consultant ou manager) ou modification d'une action du plan d'action.
 * L'action se rattache à une évaluation publiée du client ; le responsable est un utilisateur
 * actif du client.
 */
class EnregistrerActionRequest extends FormRequest
{
    private ?Evaluation $evaluationCible = null;

    public function authorize(): bool
    {
        /** @var ActionCorrective|null $action */
        $action = $this->route('action');

        if ($action !== null) {
            return $this->user()->can('update', $action);
        }

        $evaluation = $this->evaluation();

        return $this->user()->can(Permission::GererPlanAction->value)
            && ($evaluation === null || $this->user()->peutAccederAuClient($evaluation->site->id_client));
    }

    /**
     * Évaluation de rattachement : celle de l'action modifiée, sinon celle choisie à la création.
     */
    public function evaluation(): ?Evaluation
    {
        /** @var ActionCorrective|null $action */
        $action = $this->route('action');

        return $this->evaluationCible ??= $action?->evaluation
            ?? Evaluation::publiees()->with('site')->find($this->integer('id_evaluation'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $creation = $this->route('action') === null;
        $idClient = $this->evaluation()?->site->id_client;

        return [
            'id_evaluation' => $creation ? ['required', 'integer'] : ['prohibited'],
            'description' => ['required', 'string', 'max:1000'],
            'priorite' => ['required', new Enum(Priorite::class)],
            'echeance' => ['required', 'date', 'after_or_equal:today'],
            'id_responsable' => [
                'required',
                'integer',
                Rule::exists('utilisateur', 'id_utilisateur')
                    ->where('id_client', $idClient)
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
                $evaluation = $this->evaluation();

                if ($this->route('action') === null && $this->filled('id_evaluation') && $evaluation === null) {
                    $validator->errors()->add('id_evaluation', 'Choisissez une évaluation publiée (ouverte, en revue ou clôturée).');

                    return;
                }

                if ($evaluation !== null && $this->filled('id_indicateur') && ! $validator->errors()->has('id_indicateur')) {
                    $existe = Indicateur::whereKey($this->integer('id_indicateur'))
                        ->whereIn('id_module', $evaluation->site->client->modules()->select('module.id_module'))
                        ->exists();

                    if (! $existe) {
                        $validator->errors()->add('id_indicateur', 'Cet indicateur ne fait pas partie du référentiel du client.');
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
            'id_evaluation.required' => 'Choisissez l’évaluation dont découle l’action.',
            'id_responsable.required' => 'Choisissez le responsable de l’action.',
            'id_responsable.exists' => 'Le responsable doit être un utilisateur actif du client.',
            'echeance.after_or_equal' => 'L’échéance ne peut pas être dans le passé.',
        ];
    }
}
