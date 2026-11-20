<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trace d'un changement de statut d'une action corrective.
 */
#[Table(name: 'historique_action', key: 'id_historique', timestamps: false)]
#[Fillable(['ancien_statut', 'nouveau_statut', 'commentaire', 'date_modif', 'id_action', 'id_utilisateur'])]
class HistoriqueAction extends Model
{
    protected function casts(): array
    {
        return [
            'date_modif' => 'datetime',
        ];
    }

    public function action(): BelongsTo
    {
        return $this->belongsTo(ActionCorrective::class, 'id_action');
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'id_utilisateur');
    }
}
