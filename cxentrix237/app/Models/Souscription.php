<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Module activé pour un client (association SOUSCRIRE).
 */
#[Table(name: 'souscription', timestamps: false)]
class Souscription extends Pivot
{
    protected function casts(): array
    {
        return [
            'date_activation' => 'date',
            'actif' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'id_client');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'id_module');
    }
}
