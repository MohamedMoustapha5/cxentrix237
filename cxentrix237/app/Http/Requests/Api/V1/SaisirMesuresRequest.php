<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Permission;
use App\Enums\StatutEvaluation;
use App\Enums\TypeIndicateur;
use App\Models\Evaluation;
use App\Models\Indicateur;
use App\Services\CalculEvaluationService;
use App\Services\SatisfactionService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Saisie des valeurs, notes 0-4 et N/A d'une évaluation ouverte (UC06, étape 3).
 * Une valeur hors limites est refusée avec un message (scénario 3a). D5 et les indicateurs
 * alimentés par les réponses QR sont calculés automatiquement et ne se saisissent pas.
 */
class SaisirMesuresRequest extends FormRequest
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
        return [
            'mesures' => ['required', 'array', 'min:1'],
            'mesures.*.id_indicateur' => ['required', 'integer', 'distinct'],
            'mesures.*.valeur' => ['nullable', 'numeric'],
            'mesures.*.note' => ['nullable', 'integer'],
            'mesures.*.non_applicable' => ['sometimes', 'boolean'],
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
                    $validator->errors()->add('mesures', "L'évaluation est « {$evaluation->statut->libelle()} » : la saisie n'est possible que lorsqu'elle est « Ouverte ».");

                    return;
                }

                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->verifierMesures($validator, $evaluation);
            },
        ];
    }

    private function verifierMesures(Validator $validator, Evaluation $evaluation): void
    {
        $module = app(CalculEvaluationService::class)->moduleEvalue($evaluation);
        $indicateurs = $module->indicateurs()->actifs()->with('dimension')
            ->whereIn('id_indicateur', collect($this->input('mesures'))->pluck('id_indicateur'))
            ->get()
            ->keyBy('id_indicateur');
        $satisfaction = $indicateurs->contains(fn (Indicateur $indicateur): bool => $indicateur->cle_satisfaction !== null)
            ? app(SatisfactionService::class)->resume($evaluation->site, $evaluation->periode)
            : [];

        foreach ($this->input('mesures') as $index => $mesure) {
            $champ = "mesures.{$index}";
            $indicateur = $indicateurs->get((int) $mesure['id_indicateur']);

            if ($indicateur === null) {
                $validator->errors()->add("{$champ}.id_indicateur", "Cet indicateur ne fait pas partie de la grille de l'évaluation.");

                continue;
            }

            if ($indicateur->dimension->code_dimension === CalculEvaluationService::DIMENSION_PLAN_ACTION) {
                $validator->errors()->add("{$champ}.id_indicateur", "{$indicateur->code} est calculé automatiquement à partir du plan d'action.");

                continue;
            }

            if ($indicateur->cle_satisfaction !== null && $satisfaction[$indicateur->cle_satisfaction->value]['reponses'] > 0) {
                $validator->errors()->add("{$champ}.id_indicateur", "{$indicateur->code} est calculé automatiquement à partir des réponses QR du mois.");

                continue;
            }

            if (filter_var($mesure['non_applicable'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }

            $this->verifierBornes($validator, $champ, $indicateur, $mesure['valeur'] ?? null, $mesure['note'] ?? null);
        }
    }

    private function verifierBornes(Validator $validator, string $champ, Indicateur $indicateur, mixed $valeur, mixed $note): void
    {
        $bornes = $indicateur->bornesSaisie();

        if ($indicateur->type === TypeIndicateur::Note0A4) {
            if ($valeur !== null) {
                $validator->errors()->add("{$champ}.valeur", "{$indicateur->code} se note de 0 à 4 : saisissez une note, pas une valeur.");
            } elseif ($note !== null && ($note < 0 || $note > 4)) {
                $validator->errors()->add("{$champ}.note", "{$indicateur->code} : la note doit être comprise entre 0 et 4 (ou N/A).");
            }

            return;
        }

        if ($note !== null) {
            $validator->errors()->add("{$champ}.note", "{$indicateur->code} n'est pas noté de 0 à 4 : saisissez une valeur.");
        } elseif ($valeur !== null && ($valeur < $bornes['min'] || $valeur > $bornes['max'])) {
            $validator->errors()->add("{$champ}.valeur", sprintf(
                '%s : la valeur doit être comprise entre %s et %s%s.',
                $indicateur->code,
                str_replace('.', ',', (string) $bornes['min']),
                str_replace('.', ',', (string) $bornes['max']),
                $indicateur->unite ? " {$indicateur->unite}" : '',
            ));
        }
    }
}
