<?php

namespace App\Models;

use App\Enums\TypeObservation;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Constat, point fort ou recommandation d'une évaluation.
 */
#[Table(name: 'observation', key: 'id_observation', timestamps: false)]
#[Fillable(['type_obs', 'texte', 'date_creation', 'id_evaluation', 'id_indicateur'])]
class Observation extends Model
{
    protected function casts(): array
    {
        return [
            'type_obs' => TypeObservation::class,
            'date_creation' => 'datetime',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class, 'id_evaluation');
    }

    public function indicateur(): BelongsTo
    {
        return $this->belongsTo(Indicateur::class, 'id_indicateur');
    }
}
