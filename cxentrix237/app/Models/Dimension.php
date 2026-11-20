<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Une des 5 dimensions du socle RTA (D1 à D5).
 */
#[Table(name: 'dimension', key: 'id_dimension', timestamps: false)]
#[Fillable(['code_dimension', 'libelle', 'poids_defaut'])]
class Dimension extends Model
{
    protected function casts(): array
    {
        return [
            'poids_defaut' => 'decimal:2',
        ];
    }

    public function indicateurs(): HasMany
    {
        return $this->hasMany(Indicateur::class, 'id_dimension');
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class, 'ponderation', 'id_dimension', 'id_module')
            ->using(Ponderation::class)
            ->withPivot('poids');
    }
}
