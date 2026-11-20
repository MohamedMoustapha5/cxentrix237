<?php

namespace App\Models;

use App\Enums\Statut;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Score figé d'une dimension pour une évaluation (association OBTENIR).
 */
#[Table(name: 'score_dimension', timestamps: false)]
class ScoreDimension extends Pivot
{
    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'statut' => Statut::class,
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class, 'id_evaluation');
    }

    public function dimension(): BelongsTo
    {
        return $this->belongsTo(Dimension::class, 'id_dimension');
    }
}
