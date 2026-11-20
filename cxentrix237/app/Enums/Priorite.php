<?php

namespace App\Enums;

/**
 * Priorité d'une action corrective.
 */
enum Priorite: string
{
    case Haute = 'HAUTE';
    case Moyenne = 'MOYENNE';
    case Basse = 'BASSE';

    public function libelle(): string
    {
        return match ($this) {
            self::Haute => 'Haute',
            self::Moyenne => 'Moyenne',
            self::Basse => 'Basse',
        };
    }
}
