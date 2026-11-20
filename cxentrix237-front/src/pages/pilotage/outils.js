import { nombre } from '../admin/libelles.js'

/** Couleurs de la charte (src/index.css) pour Chart.js, qui ne lit pas les variables CSS. */
export const COULEURS = {
  marine: '#1b2a6b',
  accent: '#d7141a',
  encre: '#141a33',
  texte: '#4f5872',
  bordure: '#e1e5ef',
  fond: '#f4f6fb',
  EXCELLENCE: '#14663f',
  CONFORME: '#1d4f91',
  A_SURVEILLER: '#c2410c',
  NON_CONFORME: '#b3121a',
}

/** Une couleur par dimension, distincte des couleurs de statut pour ne pas les confondre. */
export const COULEURS_DIMENSIONS = {
  D1: '#1b2a6b',
  D2: '#0e7c86',
  D3: '#7a4fb5',
  D4: '#b7791f',
  D5: '#9aa4c7',
  GLOBAL: '#d7141a',
}

export function couleurStatut(statut) {
  return COULEURS[statut?.code] ?? COULEURS.texte
}

/** « +3,6 pt » / « −1,2 pt » / null. */
export function ecartTexte(ecart) {
  if (ecart === null || ecart === undefined) {
    return null
  }
  return `${ecart > 0 ? '+' : ecart < 0 ? '−' : '±'}${nombre(Math.abs(ecart))} pt`
}

/** Valeur mesurée d'un indicateur avec son unité (note /4, %, min, NPS signé). */
export function valeurIndicateur(ligne) {
  if (ligne.non_applicable) {
    return 'N/A'
  }
  if (ligne.type === 'NOTE_0_4') {
    return ligne.note === null ? '—' : `${ligne.note}/4`
  }
  if (ligne.valeur === null) {
    return '—'
  }
  if (ligne.cle_satisfaction === 'NPS') {
    return `${ligne.valeur > 0 ? '+' : ''}${nombre(ligne.valeur)}`
  }
  return `${nombre(ligne.valeur)}${ligne.unite === '%' ? ' %' : ligne.unite ? ` ${ligne.unite}` : ''}`
}

export function objectifIndicateur(ligne) {
  if (ligne.objectif === null) {
    return '—'
  }
  if (ligne.type === 'NOTE_0_4') {
    return `${nombre(ligne.objectif)}/4`
  }
  const signe = ligne.sens === 'INVERSE' ? '≤' : '≥'
  const valeur = ligne.cle_satisfaction === 'NPS' ? `${ligne.objectif > 0 ? '+' : ''}${nombre(ligne.objectif)}` : nombre(ligne.objectif)

  return `${signe} ${valeur}${ligne.unite === '%' ? ' %' : ligne.unite && ligne.unite !== 'pts' ? ` ${ligne.unite}` : ''}`
}

/** CSAT et CES en %, NPS signé. */
export function valeurSatisfaction(cle, valeur) {
  if (valeur === null || valeur === undefined) {
    return '—'
  }
  return cle === 'NPS' ? `${valeur > 0 ? '+' : ''}${nombre(valeur)}` : `${nombre(valeur)} %`
}

export function dateCourte(iso) {
  return new Date(iso).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' })
}
