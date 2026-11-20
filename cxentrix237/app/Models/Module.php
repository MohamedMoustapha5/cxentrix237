<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Déclinaison sectorielle de CXENTRIX237 (Hospitality, Aviation…).
 */
#[Table(name: 'module', key: 'id_module')]
#[Fillable(['code_module', 'nom_module', 'description'])]
class Module extends Model
{
    public function clients(): BelongsToMany
    {
        return $this->belongsToMany(Client::class, 'souscription', 'id_module', 'id_client')
            ->using(Souscription::class)
            ->withPivot('date_activation', 'actif');
    }

    /**
     * Dimensions du socle avec leur poids propre au module.
     */
    public function dimensions(): BelongsToMany
    {
        return $this->belongsToMany(Dimension::class, 'ponderation', 'id_module', 'id_dimension')
            ->using(Ponderation::class)
            ->withPivot('poids');
    }

    public function ponderations(): HasMany
    {
        return $this->hasMany(Ponderation::class, 'id_module');
    }

    public function indicateurs(): HasMany
    {
        return $this->hasMany(Indicateur::class, 'id_module');
    }
}
