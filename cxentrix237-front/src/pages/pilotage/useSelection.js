import { useSearchParams } from 'react-router'
import { useClientActif } from '../../clientActif/useClientActif.js'

const CLE_SELECTION = 'cxentrix237.selection-pilotage'

function lireMemoire() {
  try {
    return JSON.parse(sessionStorage.getItem(CLE_SELECTION) ?? '{}')
  } catch {
    return {}
  }
}

/**
 * Site et mois consultés sur les écrans de pilotage. Ils figurent dans l'adresse (?site=&periode=)
 * pour être partagés, et sont retenus le temps de la session quand on passe d'un écran à l'autre.
 */
export function useSelection() {
  const { clientActif } = useClientActif()
  const [parametres, setParametres] = useSearchParams()
  const memoire = lireMemoire()
  const sites = clientActif?.sites ?? []

  const idSite = Number(parametres.get('site') ?? (memoire.client === clientActif?.id ? memoire.site : null))
  const site = sites.find((s) => s.id === idSite) ?? sites[0] ?? null
  const periodeTexte = parametres.get('periode') ?? (memoire.client === clientActif?.id && memoire.site === site?.id ? memoire.periode : null)
  const idPeriode = periodeTexte ? Number(periodeTexte) : null

  function choisir({ site: nouveauSite = site?.id, periode = idPeriode }) {
    const suivants = new URLSearchParams(parametres)
    const changementSite = nouveauSite !== site?.id
    suivants.set('site', String(nouveauSite))
    if (periode && !changementSite) {
      suivants.set('periode', String(periode))
    } else {
      suivants.delete('periode')
    }
    setParametres(suivants)
    try {
      sessionStorage.setItem(CLE_SELECTION, JSON.stringify({ client: clientActif?.id, site: nouveauSite, periode: changementSite ? null : periode }))
    } catch {
      // Préférence non conservée : sans conséquence.
    }
  }

  return {
    client: clientActif,
    site,
    idPeriode,
    choisir,
    requete: idPeriode ? `?periode=${idPeriode}` : '',
  }
}
