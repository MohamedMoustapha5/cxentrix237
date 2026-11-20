<?php

namespace App\Enums;

/**
 * Statut d'une action corrective du plan d'action.
 */
enum StatutAction: string
{
    case AFaire = 'A_FAIRE';
    case EnCours = 'EN_COURS';
    case Realisee = 'REALISEE';
    case Verifiee = 'VERIFIEE';
    case EnRetard = 'EN_RETARD';
    case Annulee = 'ANNULEE';

    public function libelle(): string
    {
        return match ($this) {
            self::AFaire => 'À faire',
            self::EnCours => 'En cours',
            self::Realisee => 'Réalisée',
            self::Verifiee => 'Vérifiée',
            self::EnRetard => 'En retard',
            self::Annulee => 'Annulée',
        };
    }
}
