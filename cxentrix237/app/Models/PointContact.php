<?php

namespace App\Models;

use Database\Factories\PointContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Point de collecte QR d'un site (ex. entrée du salon).
 */
#[Table(name: 'point_contact', key: 'id_point')]
#[Fillable(['libelle', 'code_qr', 'actif', 'id_site'])]
class PointContact extends Model
{
    /** @use HasFactory<PointContactFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }

    /**
     * Adresse publique du questionnaire, encodée dans le QR Code (CDC §9.2).
     */
    public function urlQuestionnaire(): string
    {
        return config('cxentrix.questionnaire.url_publique').'/q/'.$this->code_qr;
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'id_site');
    }

    public function reponses(): HasMany
    {
        return $this->hasMany(ReponseClient::class, 'id_point');
    }
}
