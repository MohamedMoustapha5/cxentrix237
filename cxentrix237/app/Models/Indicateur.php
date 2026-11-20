<?php

namespace App\Models;

use App\Enums\CleSatisfaction;
use App\Enums\SensIndicateur;
use App\Enums\TypeIndicateur;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Mesure élémentaire d'un module, rattachée à une dimension.
 */
#[Table(name: 'indicateur', key: 'id_indicateur')]
#[Fillable(['code', 'libelle', 'type', 'sens', 'unite', 'objectif', 'seuil', 'poids', 'source', 'cle_satisfaction', 'actif', 'ordre', 'id_module', 'id_dimension'])]
class Indicateur extends Model
{
    protected function casts(): array
    {
        return [
            'type' => TypeIndicateur::class,
            'sens' => SensIndicateur::class,
            'cle_satisfaction' => CleSatisfaction::class,
            'objectif' => 'decimal:2',
            'seuil' => 'decimal:2',
            'poids' => 'decimal:2',
            'actif' => 'boolean',
            'ordre' => 'integer',
        ];
    }

    /**
     * Valeurs admises à la saisie (UC06, scénario 3a : une valeur hors limites est refusée).
     *
     * @return array{min: float, max: float}
     */
    public function bornesSaisie(): array
    {
        return match (true) {
            $this->type === TypeIndicateur::Note0A4 => ['min' => 0, 'max' => 4],
            $this->type === TypeIndicateur::Delai => ['min' => 0, 'max' => 10000],
            $this->cle_satisfaction === CleSatisfaction::Nps => ['min' => -100, 'max' => 100],
            default => ['min' => 0, 'max' => 100],
        };
    }

    #[Scope]
    protected function actifs(Builder $query): Builder
    {
        return $query->where('actif', true);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'id_module');
    }

    public function dimension(): BelongsTo
    {
        return $this->belongsTo(Dimension::class, 'id_dimension');
    }

    public function mesures(): HasMany
    {
        return $this->hasMany(Mesure::class, 'id_indicateur');
    }
}
