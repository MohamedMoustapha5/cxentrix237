<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\CleSatisfaction;
use App\Enums\Permission;
use App\Enums\SensIndicateur;
use App\Enums\TypeIndicateur;
use App\Models\Indicateur;
use App\Models\Module;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

/**
 * Création et modification d'un indicateur, de son objectif et de son seuil (F03, F15).
 */
class EnregistrerIndicateurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::AdministrerReferentiel->value);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => mb_strtoupper(trim((string) $this->input('code')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $idModule = $this->idModule();
        /** @var Indicateur|null $indicateur */
        $indicateur = $this->route('indicateur');

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('indicateur', 'code')->where('id_module', $idModule)->ignore($indicateur?->id_indicateur, 'id_indicateur')],
            'libelle' => ['required', 'string', 'max:200'],
            'id_dimension' => ['required', 'integer', 'exists:dimension,id_dimension'],
            'type' => ['required', new Enum(TypeIndicateur::class)],
            'sens' => ['required', new Enum(SensIndicateur::class)],
            'unite' => ['nullable', 'string', 'max:20'],
            'objectif' => [Rule::requiredIf(fn (): bool => $this->input('type') !== TypeIndicateur::Note0A4->value), 'nullable', 'numeric', 'between:-100,999999'],
            'seuil' => ['required', 'numeric', 'between:0,100'],
            'poids' => ['required', 'numeric', 'gt:0', 'max:100'],
            'source' => ['nullable', 'string', 'max:40'],
            'cle_satisfaction' => ['nullable', new Enum(CleSatisfaction::class)],
            'actif' => ['sometimes', 'boolean'],
            'ordre' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $cle = $this->input('cle_satisfaction');

                if ($cle === null) {
                    return;
                }

                if ($this->input('type') !== TypeIndicateur::Satisfaction->value) {
                    $validator->errors()->add('cle_satisfaction', 'Seul un indicateur de type « Satisfaction » peut être alimenté par les réponses QR.');

                    return;
                }

                /** @var Indicateur|null $indicateur */
                $indicateur = $this->route('indicateur');
                $dejaUtilisee = Indicateur::where('id_module', $this->idModule())
                    ->where('cle_satisfaction', $cle)
                    ->where('actif', true)
                    ->when($indicateur, fn ($requete) => $requete->whereKeyNot($indicateur->id_indicateur))
                    ->exists();

                if ($dejaUtilisee) {
                    $validator->errors()->add('cle_satisfaction', "Un autre indicateur actif de ce module utilise déjà le {$cle}.");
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
            'objectif.required' => 'Un objectif est obligatoire pour un indicateur de type taux, délai ou satisfaction.',
        ];
    }

    private function idModule(): int
    {
        /** @var Module|null $module */
        $module = $this->route('module');
        /** @var Indicateur|null $indicateur */
        $indicateur = $this->route('indicateur');

        return $module?->id_module ?? $indicateur->id_module;
    }
}
