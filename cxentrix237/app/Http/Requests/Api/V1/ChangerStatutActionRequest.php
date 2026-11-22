<?php

namespace App\Http\Requests\Api\V1;

use App\Models\ActionCorrective;
use App\Services\PlanActionService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Changement de statut d'une action (UC10) : la preuve de réalisation, le motif d'un contrôle
 * négatif ou d'une annulation, et la nouvelle échéance d'un report sont obligatoires.
 * Le droit de déclencher la transition est vérifié par PlanActionService.
 */
class ChangerStatutActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ActionCorrective $action */
        $action = $this->route('action');

        return $this->user()->can('view', $action);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $transition = PlanActionService::TRANSITIONS[$this->input('transition')] ?? [];

        return [
            'transition' => ['required', Rule::in(array_keys(PlanActionService::TRANSITIONS))],
            'commentaire' => [isset($transition['commentaire']) && empty($transition['echeance']) ? 'required' : 'nullable', 'string', 'max:2000'],
            'echeance' => [empty($transition['echeance']) ? 'prohibited' : 'required', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $transition = PlanActionService::TRANSITIONS[$this->input('transition')] ?? [];

        return [
            'transition.in' => 'Ce changement de statut n’existe pas.',
            'commentaire.required' => isset($transition['commentaire']) ? "Renseignez : {$transition['commentaire']}." : 'Ajoutez un commentaire.',
            'echeance.required' => 'Choisissez la nouvelle échéance.',
            'echeance.after_or_equal' => 'La nouvelle échéance ne peut pas être dans le passé.',
        ];
    }
}
