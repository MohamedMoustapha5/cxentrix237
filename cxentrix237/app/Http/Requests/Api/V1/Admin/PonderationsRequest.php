<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Enums\Permission;
use App\Models\Dimension;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Poids des 5 dimensions dans un module : chacun entre 0 et 100, total égal à 100.
 * Payload : { "ponderations": { "D1": 25, "D2": 25, "D3": 20, "D4": 20, "D5": 10 } }.
 */
class PonderationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::AdministrerReferentiel->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $codes = Dimension::orderBy('code_dimension')->pluck('code_dimension')->all();

        return [
            'ponderations' => ['required', 'array', 'required_array_keys:'.implode(',', $codes)],
            'ponderations.*' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $total = round(array_sum(array_map('floatval', $this->input('ponderations'))), 2);

                if (abs($total - 100) > 0.001) {
                    $validator->errors()->add('ponderations', "La somme des pondérations doit faire 100 % (actuellement {$total} %).");
                }
            },
        ];
    }
}
