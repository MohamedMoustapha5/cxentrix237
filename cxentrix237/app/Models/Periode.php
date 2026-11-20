<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PeriodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Mois de référence d'une évaluation.
 */
#[Table(name: 'periode', key: 'id_periode', timestamps: false)]
#[Fillable(['mois', 'annee', 'trimestre'])]
class Periode extends Model
{
    /** @use HasFactory<PeriodeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'mois' => 'integer',
            'annee' => 'integer',
            'trimestre' => 'integer',
        ];
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'id_periode');
    }

    public static function trimestreDuMois(int $mois): int
    {
        return intdiv($mois - 1, 3) + 1;
    }

    /**
     * Premier instant du mois, dans le fuseau de l'application.
     */
    public function debut(): CarbonImmutable
    {
        return CarbonImmutable::create($this->annee, $this->mois, 1)->startOfMonth();
    }

    /**
     * Dernier instant du mois, dans le fuseau de l'application.
     */
    public function fin(): CarbonImmutable
    {
        return $this->debut()->endOfMonth();
    }

    public function libelle(): string
    {
        return ucfirst($this->debut()->locale('fr')->translatedFormat('F Y'));
    }
}
