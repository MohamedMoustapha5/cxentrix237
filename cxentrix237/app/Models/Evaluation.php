<?php

namespace App\Models;

use App\Enums\StatutEvaluation;
use Database\Factories\EvaluationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Campagne d'évaluation d'un site sur un mois.
 */
#[Table(name: 'evaluation', key: 'id_evaluation')]
#[Fillable(['statut', 'score_global', 'date_ouverture', 'date_cloture', 'id_site', 'id_periode', 'id_utilisateur'])]
class Evaluation extends Model
{
    /** @use HasFactory<EvaluationFactory> */
    use HasFactory;

    protected $attributes = [
        'statut' => 'BROUILLON',
    ];

    protected function casts(): array
    {
        return [
            'statut' => StatutEvaluation::class,
            'score_global' => 'decimal:2',
            'date_ouverture' => 'date',
            'date_cloture' => 'date',
        ];
    }

    /**
     * Évaluations visibles sur les tableaux de bord : toutes sauf les brouillons.
     * Tant qu'elles ne sont pas clôturées, leurs scores sont provisoires.
     */
    #[Scope]
    protected function publiees(Builder $query): Builder
    {
        return $query->where('statut', '!=', StatutEvaluation::Brouillon);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'id_site');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class, 'id_periode');
    }

    /**
     * Utilisateur qui a créé l'évaluation.
     */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'id_utilisateur');
    }

    public function mesures(): HasMany
    {
        return $this->hasMany(Mesure::class, 'id_evaluation');
    }

    public function indicateurs(): BelongsToMany
    {
        return $this->belongsToMany(Indicateur::class, 'mesure', 'id_evaluation', 'id_indicateur')
            ->using(Mesure::class)
            ->withPivot('valeur', 'note', 'non_applicable', 'score', 'statut', 'date_saisie', 'id_saisi_par');
    }

    public function scoresDimension(): HasMany
    {
        return $this->hasMany(ScoreDimension::class, 'id_evaluation');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(Observation::class, 'id_evaluation');
    }

    public function actionsCorrectives(): HasMany
    {
        return $this->hasMany(ActionCorrective::class, 'id_evaluation');
    }

    public function rapports(): HasMany
    {
        return $this->hasMany(Rapport::class, 'id_evaluation');
    }
}
