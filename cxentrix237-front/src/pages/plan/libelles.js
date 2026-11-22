/** Statuts d'une action corrective (App\Enums\StatutAction) et leur couleur. */
export const STATUTS_ACTION = [
  { code: 'A_FAIRE', libelle: 'À faire', ton: 'neutre' },
  { code: 'EN_COURS', libelle: 'En cours', ton: 'info' },
  { code: 'EN_RETARD', libelle: 'En retard', ton: 'danger' },
  { code: 'REALISEE', libelle: 'Réalisée', ton: 'alerte' },
  { code: 'VERIFIEE', libelle: 'Vérifiée', ton: 'succes' },
  { code: 'ANNULEE', libelle: 'Annulée', ton: 'neutre' },
]

export const TON_PRIORITE = { HAUTE: 'danger', MOYENNE: 'alerte', BASSE: 'neutre' }

export function tonStatut(code) {
  return STATUTS_ACTION.find((statut) => statut.code === code)?.ton ?? 'neutre'
}

export function dateHeure(iso) {
  return new Date(iso).toLocaleString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}
