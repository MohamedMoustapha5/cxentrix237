<?php

namespace App\Enums;

/**
 * Niveau de performance d'un indicateur, d'une dimension ou du score global.
 */
enum Statut: string
{
    case Excellence = 'EXCELLENCE';
    case Conforme = 'CONFORME';
    case ASurveiller = 'A_SURVEILLER';
    case NonConforme = 'NON_CONFORME';

    public function libelle(): string
    {
        return match ($this) {
            self::Excellence => 'Excellence',
            self::Conforme => 'Conforme',
            self::ASurveiller => 'À surveiller',
            self::NonConforme => 'Non conforme',
        };
    }

    public function couleur(): string
    {
        return match ($this) {
            self::Excellence => 'vert',
            self::Conforme => 'bleu',
            self::ASurveiller => 'orange',
            self::NonConforme => 'rouge',
        };
    }
}
