<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentification (UC01)
    |--------------------------------------------------------------------------
    |
    | Après « tentatives_max » échecs consécutifs, le compte est bloqué pendant
    | « duree_blocage_minutes ». La durée de vie des jetons d'API dépend de la
    | case « Se souvenir de moi ».
    |
    */

    'authentification' => [
        'tentatives_max' => 5,
        'duree_blocage_minutes' => 15,
        'duree_jeton_heures' => 12,
        'duree_jeton_se_souvenir_jours' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Moteur de calcul (CDC §7.3, §7.4 et §7.6)
    |--------------------------------------------------------------------------
    |
    | Plages de statut : score < seuil → non conforme ; < 70 → à surveiller ;
    | < 85 → conforme ; sinon excellence. Le seuil de non-conformité est propre
    | à chaque indicateur (55 par défaut) ; celui-ci s'applique aux dimensions et
    | au score global. Sous « echantillon_minimum » réponses QR dans le mois,
    | CSAT, NPS et CES sont signalés « échantillon insuffisant ».
    |
    */

    'calcul' => [
        'seuil_non_conformite' => 55,
        'seuil_conforme' => 70,
        'seuil_excellence' => 85,
        'echantillon_minimum' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Évaluations (dossier de modélisation, figure 15)
    |--------------------------------------------------------------------------
    |
    | Une évaluation clôturée passe « Archivée » après « duree_archivage_mois »
    | (commande cxentrix:archiver, exécutée chaque jour).
    |
    */

    'evaluation' => [
        'duree_archivage_mois' => 24,
    ],

];
