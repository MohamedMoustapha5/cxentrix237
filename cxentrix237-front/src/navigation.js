/**
 * Menu principal. Chaque lien n'est affiché que si l'utilisateur a la permission correspondante
 * (matrice définie côté Laravel dans App\Enums\Role::permissions()).
 */
export const SECTIONS_MENU = [
  {
    titre: 'Pilotage',
    liens: [
      { libelle: 'Tableau de bord', chemin: '/tableau-de-bord', permission: 'voir_tableau_de_bord', icone: 'graphique', etape: 7, description: 'Score global sur 100, statut couleur et scores des 5 dimensions.' },
      { libelle: 'Dimensions', chemin: '/dimensions', permission: 'voir_dimensions', icone: 'dimensions', etape: 7, description: 'Détail des indicateurs de chaque dimension : valeur, objectif, seuil, écart.' },
      { libelle: 'Satisfaction client', chemin: '/satisfaction', permission: 'voir_satisfaction', icone: 'satisfaction', etape: 7, description: 'CSAT, NPS et CES issus des questionnaires QR.' },
      { libelle: 'Comparaisons', chemin: '/comparaisons', permission: 'voir_comparaisons', icone: 'comparaison', etape: 7, description: 'Comparaisons mois par mois, trimestre par trimestre et entre sites.' },
    ],
  },
  {
    titre: 'Évaluation',
    liens: [
      { libelle: 'Évaluation terrain', chemin: '/evaluations', permission: 'realiser_evaluations', icone: 'evaluation', etape: 5, description: 'Saisie des indicateurs, observations et clôture des évaluations.' },
      { libelle: 'Plan d’action', chemin: '/plan-action', permission: 'voir_plan_action', icone: 'plan', etape: 8, description: 'Actions correctives : responsable, échéance, statut et historique.' },
      { libelle: 'Rapports', chemin: '/rapports', permission: 'voir_rapports', icone: 'rapport', etape: 9, description: 'Rapports de direction PDF et exports Excel.' },
    ],
  },
  {
    titre: 'Administration',
    liens: [
      { libelle: 'Référentiel', chemin: '/administration/referentiel', permission: 'administrer_referentiel', icone: 'referentiel', etape: 4, description: 'Modules, dimensions, indicateurs, pondérations et seuils.' },
      { libelle: 'Clients & QR Codes', chemin: '/administration/clients', permission: 'administrer_clients', icone: 'clients', etape: 4, description: 'Clients, sites, points de contact QR et utilisateurs.' },
      { libelle: 'Réponses QR', chemin: '/administration/reponses', permission: 'administrer_clients', icone: 'satisfaction', etape: 6, description: 'Avis collectés par QR Code, réponses à vérifier et écart des réponses abusives.' },
    ],
  },
]

export const LIENS_MENU = SECTIONS_MENU.flatMap((section) => section.liens)

/**
 * Page ouverte après la connexion (UC01) : l'administration pour le super administrateur,
 * sinon le premier écran autorisé (tableau de bord pour les utilisateurs client).
 */
export function pageAccueil(utilisateur) {
  if (utilisateur.role.code === 'SUPER_ADMIN') {
    return '/administration/clients'
  }

  return LIENS_MENU.find((lien) => utilisateur.permissions.includes(lien.permission))?.chemin ?? '/connexion'
}
