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

    /*
    |--------------------------------------------------------------------------
    | Collecte par QR Code (CDC §7.6, UC04)
    |--------------------------------------------------------------------------
    |
    | « url_publique » est l'adresse de l'interface React vue par les clients :
    | le QR Code encode « url_publique/q/{code} ». Pour tester sur un smartphone
    | du même Wi-Fi, y mettre l'adresse IP de la machine (http://192.168.x.x:5173).
    | Une deuxième réponse du même appareil sur le même site dans le délai
    | « delai_doublon_minutes » est ignorée (UC04, scénario 4a).
    |
    */

    'questionnaire' => [
        'url_publique' => rtrim((string) env('CXENTRIX_URL_QUESTIONNAIRE', 'http://localhost:5173'), '/'),
        'delai_doublon_minutes' => 10,
        'taille_qr_impression' => 600,
    ],

];
