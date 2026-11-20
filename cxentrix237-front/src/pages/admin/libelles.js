/** Valeurs des énumérations Laravel (app/Enums) avec leurs libellés d'affichage. */

export const ROLES = [
  { code: 'SUPER_ADMIN', libelle: 'Super administrateur', rta: true },
  { code: 'CONSULTANT', libelle: 'Consultant RTA', rta: true },
  { code: 'MANAGER', libelle: 'Manager', rta: false },
  { code: 'DIRECTION', libelle: 'Direction', rta: false },
  { code: 'RESPONSABLE_ACTION', libelle: 'Responsable d’action', rta: false },
]

export const TYPES_INDICATEUR = [
  { code: 'NOTE_0_4', libelle: 'Note de 0 à 4' },
  { code: 'TAUX', libelle: 'Taux' },
  { code: 'DELAI', libelle: 'Délai' },
  { code: 'SATISFACTION', libelle: 'Satisfaction' },
]

export const SENS_INDICATEUR = [
  { code: 'NORMAL', libelle: 'Normal (plus c’est haut, mieux c’est)' },
  { code: 'INVERSE', libelle: 'Inversé (plus c’est bas, mieux c’est)' },
]

export const CLES_SATISFACTION = [
  { code: 'CSAT', libelle: 'CSAT — satisfaction (1 à 5)' },
  { code: 'NPS', libelle: 'NPS — recommandation (0 à 10)' },
  { code: 'CES', libelle: 'CES — effort client (1 à 7)' },
]

export function estRoleRta(codeRole) {
  return ROLES.find((role) => role.code === codeRole)?.rta ?? false
}

/** Nombre au format français, sans décimales inutiles. */
export function nombre(valeur) {
  return valeur === null || valeur === undefined ? '—' : new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(valeur)
}
