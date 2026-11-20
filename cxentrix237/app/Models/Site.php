<?php

namespace App\Models;

use Database\Factories\SiteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lieu évalué d'un client (ex. salon VIP).
 */
#[Table(name: 'site', key: 'id_site')]
#[Fillable(['nom_site', 'ville', 'adresse', 'id_client'])]
class Site extends Model
{
    /** @use HasFactory<SiteFactory> */
    use HasFactory;

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'id_client');
    }

    public function pointsContact(): HasMany
    {
        return $this->hasMany(PointContact::class, 'id_site');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'id_site');
    }
}
