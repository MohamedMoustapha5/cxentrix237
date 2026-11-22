<?php

namespace App\Enums;

/**
 * Droits d'accès aux écrans de la plateforme, attribués par rôle (voir Role::permissions()).
 */
enum Permission: string
{
    case VoirTableauDeBord = 'voir_tableau_de_bord';
    case VoirDimensions = 'voir_dimensions';
    case VoirSatisfaction = 'voir_satisfaction';
    case VoirComparaisons = 'voir_comparaisons';
    case RealiserEvaluations = 'realiser_evaluations';
    case VoirPlanAction = 'voir_plan_action';
    case GererPlanAction = 'gerer_plan_action';
    case VerifierActions = 'verifier_actions';
    case VoirRapports = 'voir_rapports';
    case AdministrerReferentiel = 'administrer_referentiel';
    case AdministrerClients = 'administrer_clients';
}
