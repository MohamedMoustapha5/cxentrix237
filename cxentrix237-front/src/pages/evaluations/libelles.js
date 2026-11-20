/** Codes et couleurs des évaluations (énumérations Laravel Statut, StatutEvaluation, TypeObservation, Priorite). */

/** Ton du badge pour un statut de performance (vert, bleu, orange, rouge). */
export const TON_STATUT = {
  EXCELLENCE: 'succes',
  CONFORME: 'info',
  A_SURVEILLER: 'alerte',
  NON_CONFORME: 'danger',
}

export const TON_ETAT = {
  BROUILLON: 'neutre',
  OUVERTE: 'info',
  EN_REVUE: 'alerte',
  CLOTUREE: 'succes',
  ARCHIVEE: 'neutre',
}

/** Étapes affichées dans le bandeau de progression (maquette 06). */
export const ETAPES = [
  { code: 'BROUILLON', libelle: 'Brouillon' },
  { code: 'OUVERTE', libelle: 'Ouverte' },
  { code: 'EN_REVUE', libelle: 'En revue' },
  { code: 'CLOTUREE', libelle: 'Clôturée' },
]

export const TYPES_OBSERVATION = [
  { code: 'CONSTAT', libelle: 'Constat' },
  { code: 'POINT_FORT', libelle: 'Point fort' },
  { code: 'RECOMMANDATION', libelle: 'Recommandation' },
]

export const PRIORITES = [
  { code: 'HAUTE', libelle: 'Haute' },
  { code: 'MOYENNE', libelle: 'Moyenne' },
  { code: 'BASSE', libelle: 'Basse' },
]

/** « 2026-11-05 » ou date ISO → « 5 novembre 2026 », sans décalage de fuseau. */
export function dateFr(iso) {
  if (!iso) {
    return '—'
  }
  const [annee, mois, jour] = iso.slice(0, 10).split('-').map(Number)

  return new Date(annee, mois - 1, jour).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' })
}

/** Date du jour + n jours au format AAAA-MM-JJ (valeur d'un champ date). */
export function dansNJours(jours) {
  const date = new Date()
  date.setDate(date.getDate() + jours)

  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}
