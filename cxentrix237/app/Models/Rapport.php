<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rapport de direction PDF généré pour une évaluation.
 */
#[Table(name: 'rapport', key: 'id_rapport', timestamps: false)]
#[Fillable(['type_rapport', 'fichier', 'date_generation', 'id_evaluation', 'id_utilisateur'])]
class Rapport extends Model
{
    protected function casts(): array
    {
        return [
            'date_generation' => 'datetime',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class, 'id_evaluation');
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'id_utilisateur');
    }
}
