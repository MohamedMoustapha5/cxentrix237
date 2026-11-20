<?php

namespace App\Enums;

/**
 * Cycle de vie d'une évaluation : Brouillon → Ouverte ⇄ En revue → Clôturée → Archivée.
 */
enum StatutEvaluation: string
{
    case Brouillon = 'BROUILLON';
    case Ouverte = 'OUVERTE';
    case EnRevue = 'EN_REVUE';
    case Cloturee = 'CLOTUREE';
    case Archivee = 'ARCHIVEE';

    public function libelle(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Ouverte => 'Ouverte',
            self::EnRevue => 'En revue',
            self::Cloturee => 'Clôturée',
            self::Archivee => 'Archivée',
        };
    }

    /**
     * Une évaluation clôturée ou archivée est figée et n'est plus jamais recalculée.
     */
    public function estFigee(): bool
    {
        return in_array($this, [self::Cloturee, self::Archivee], true);
    }
}
