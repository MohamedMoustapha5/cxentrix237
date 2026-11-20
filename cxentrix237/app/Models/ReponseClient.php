<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Réponse d'un client final via QR Code.
 */
#[Table(name: 'reponse_client', key: 'id_reponse', timestamps: false)]
#[Fillable(['csat', 'nps', 'ces', 'commentaire', 'consentement', 'contact', 'date_reponse', 'empreinte_appareil', 'id_point'])]
class ReponseClient extends Model
{
    protected function casts(): array
    {
        return [
            'csat' => 'integer',
            'nps' => 'integer',
            'ces' => 'integer',
            'consentement' => 'boolean',
            'date_reponse' => 'datetime',
            'ecartee' => 'boolean',
            'date_ecart' => 'datetime',
        ];
    }

    /**
     * Réponses retenues pour les calculs (hors réponses écartées par l'administrateur).
     */
    #[Scope]
    protected function retenues(Builder $query): Builder
    {
        return $query->where('ecartee', false);
    }

    public function pointContact(): BelongsTo
    {
        return $this->belongsTo(PointContact::class, 'id_point');
    }

    public function ecarteePar(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'id_ecartee_par');
    }
}
