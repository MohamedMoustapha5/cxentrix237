<?php

namespace App\Enums;

/**
 * Nature d'une observation saisie pendant une évaluation.
 */
enum TypeObservation: string
{
    case Constat = 'CONSTAT';
    case PointFort = 'POINT_FORT';
    case Recommandation = 'RECOMMANDATION';

    public function libelle(): string
    {
        return match ($this) {
            self::Constat => 'Constat',
            self::PointFort => 'Point fort',
            self::Recommandation => 'Recommandation',
        };
    }
}
