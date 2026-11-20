export const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || '/api/v1'
const CLE_JETON = 'cxentrix237.jeton'

/**
 * Erreur renvoyée par l'API : statut HTTP, message principal, erreurs par champ (422)
 * et points bloquants d'une règle de gestion (409).
 */
export class ErreurApi extends Error {
  constructor(message, { statut = 0, erreurs = {}, details = [] } = {}) {
    super(message)
    this.name = 'ErreurApi'
    this.statut = statut
    this.erreurs = erreurs
    this.details = details
  }
}

function stockageSur(fn) {
  try {
    return fn()
  } catch {
    return null
  }
}

/** Jeton conservé 30 jours (« Se souvenir de moi ») dans localStorage, sinon le temps de l'onglet. */
export function lireJeton() {
  return stockageSur(() => localStorage.getItem(CLE_JETON) ?? sessionStorage.getItem(CLE_JETON))
}

export function enregistrerJeton(jeton, seSouvenir) {
  effacerJeton()
  stockageSur(() => (seSouvenir ? localStorage : sessionStorage).setItem(CLE_JETON, jeton))
}

export function effacerJeton() {
  stockageSur(() => {
    localStorage.removeItem(CLE_JETON)
    sessionStorage.removeItem(CLE_JETON)
  })
}

let surNonAutorise = () => {}

/** Appelé quand l'API répond 401 ou que le compte a été désactivé : le jeton n'est plus valable. */
export function definirSurNonAutorise(callback) {
  surNonAutorise = callback
}

/**
 * Appelle l'API Laravel. Lève une ErreurApi si la réponse n'est pas 2xx ou si le serveur est injoignable.
 */
export async function api(chemin, { methode = 'GET', corps, signal } = {}) {
  const jeton = lireJeton()
  const entetes = { Accept: 'application/json' }
  const estFormulaire = corps instanceof FormData

  if (corps !== undefined && !estFormulaire) {
    entetes['Content-Type'] = 'application/json'
  }
  if (jeton) {
    entetes.Authorization = `Bearer ${jeton}`
  }

  let reponse
  try {
    reponse = await fetch(`${API_BASE_URL}${chemin}`, {
      method: methode,
      headers: entetes,
      body: corps === undefined || estFormulaire ? corps : JSON.stringify(corps),
      signal,
    })
  } catch (erreur) {
    if (erreur.name === 'AbortError') {
      throw erreur
    }
    throw new ErreurApi('Le serveur CXENTRIX237 est injoignable. Vérifiez votre connexion puis réessayez.')
  }

  if (reponse.status === 204) {
    return null
  }

  const donnees = await reponse.json().catch(() => ({}))

  if (!reponse.ok) {
    if (reponse.status === 401 && jeton) {
      surNonAutorise()
    } else if (donnees.code === 'COMPTE_INACTIF') {
      surNonAutorise(donnees.message)
    }

    const premiereErreur = Object.values(donnees.errors ?? {})[0]?.[0]
    throw new ErreurApi(premiereErreur ?? donnees.message ?? `Erreur ${reponse.status}`, {
      statut: reponse.status,
      erreurs: donnees.errors ?? {},
      details: donnees.details ?? [],
    })
  }

  return donnees
}
