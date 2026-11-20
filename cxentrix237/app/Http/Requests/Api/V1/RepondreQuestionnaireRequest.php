<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Réponse publique au questionnaire QR (UC04) : CSAT 1-5, NPS 0-10, CES 1-7, commentaire facultatif.
 * Anonyme par défaut ; les coordonnées ne sont demandées qu'avec le consentement (CDC §4.4).
 */
class RepondreQuestionnaireRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'csat' => ['required', 'integer', 'between:1,5'],
            'nps' => ['required', 'integer', 'between:0,10'],
            'ces' => ['required', 'integer', 'between:1,7'],
            'commentaire' => ['nullable', 'string', 'max:1000'],
            'consentement' => ['sometimes', 'boolean'],
            'contact' => [Rule::requiredIf(fn (): bool => $this->boolean('consentement')), 'nullable', 'string', 'max:150'],
            'appareil' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'csat.required' => 'Choisissez une réponse à la question 1.',
            'csat.between' => 'La réponse à la question 1 doit être comprise entre 1 et 5.',
            'nps.required' => 'Choisissez une note à la question 2.',
            'nps.between' => 'La note de la question 2 doit être comprise entre 0 et 10.',
            'ces.required' => 'Choisissez une note à la question 3.',
            'ces.between' => 'La note de la question 3 doit être comprise entre 1 et 7.',
            'contact.required' => 'Indiquez un téléphone ou un e-mail pour être recontacté(e).',
            'commentaire.max' => 'Le commentaire ne doit pas dépasser 1 000 caractères.',
        ];
    }
}
