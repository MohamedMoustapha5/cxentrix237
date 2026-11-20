<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Permission;
use App\Enums\StatutEvaluation;
use App\Enums\TypeObservation;
use App\Models\Evaluation;
use App\Models\Observation;
use App\Services\CalculEvaluationService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

/**
 * Constat, point fort ou recommandation d'une évaluation ouverte (F08, UC06 étape 6),
 * éventuellement rattaché à un indicateur de la grille.
 */
class EnregistrerObservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::RealiserEvaluations->value)
            && $this->user()->peutAccederAuClient($this->evaluation()->site->id_client);
    }

    public function evaluation(): Evaluation
    {
        /** @var Observation|null $observation */
        $observation = $this->route('observation');

        return $observation?->evaluation ?? $this->route('evaluation');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type_obs' => ['required', new Enum(TypeObservation::class)],
            'texte' => ['required', 'string', 'max:2000'],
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

                if ($evaluation->statut !== StatutEvaluation::Ouverte) {
                    $validator->errors()->add('texte', "L'évaluation est « {$evaluation->statut->libelle()} » : les observations ne se modifient que lorsqu'elle est « Ouverte ».");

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
}
