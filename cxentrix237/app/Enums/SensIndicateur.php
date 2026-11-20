<?php

namespace App\Enums;

/**
 * Sens de lecture d'un indicateur : « inverse » quand une valeur basse est meilleure.
 */
enum SensIndicateur: string
{
    case Normal = 'NORMAL';
    case Inverse = 'INVERSE';

    public function libelle(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Inverse => 'Inversé',
        };
    }
}
