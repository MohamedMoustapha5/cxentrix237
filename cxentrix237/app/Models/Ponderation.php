<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Poids d'une dimension dans un module (association PONDERER). La somme par module vaut 100.
 */
#[Table(name: 'ponderation', timestamps: false)]
class Ponderation extends Pivot
{
    protected function casts(): array
    {
        return [
            'poids' => 'decimal:2',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'id_module');
    }

    public function dimension(): BelongsTo
    {
        return $this->belongsTo(Dimension::class, 'id_dimension');
    }
}
