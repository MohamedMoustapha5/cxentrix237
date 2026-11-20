<?php

namespace App\Models;

use App\Enums\Statut;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Valeur d'un indicateur dans une évaluation (association MESURER).
 */
#[Table(name: 'mesure', timestamps: false)]
class Mesure extends Pivot
{
    protected function casts(): array
    {
        return [
            'valeur' => 'decimal:2',
            'note' => 'integer',
            'non_applicable' => 'boolean',
            'score' => 'decimal:2',
            'statut' => Statut::class,
            'date_saisie' => 'datetime',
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

    public function saisiPar(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'id_saisi_par');
    }
}
