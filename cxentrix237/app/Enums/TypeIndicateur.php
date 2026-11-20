<?php

namespace App\Enums;

/**
 * Nature de la mesure d'un indicateur, qui détermine sa règle de calcul.
 */
enum TypeIndicateur: string
{
    case Note0A4 = 'NOTE_0_4';
    case Taux = 'TAUX';
    case Delai = 'DELAI';
    case Satisfaction = 'SATISFACTION';

    public function libelle(): string
    {
        return match ($this) {
            self::Note0A4 => 'Note de 0 à 4',
            self::Taux => 'Taux',
            self::Delai => 'Délai',
            self::Satisfaction => 'Satisfaction',
        };
    }
}
