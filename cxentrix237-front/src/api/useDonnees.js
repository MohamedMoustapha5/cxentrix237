import { useCallback, useEffect, useState } from 'react'
import { api } from './client.js'

/**
 * Charge une ressource de l'API et la recharge à la demande (après une modification).
 * Passer `null` comme chemin pour ne rien charger. Pendant un rechargement, les données
 * précédentes restent affichées.
 */
export function useDonnees(chemin) {
  const [version, setVersion] = useState(0)
  const [resultat, setResultat] = useState({ cle: null, donnees: null, erreur: null })
  const cle = chemin === null ? null : `${chemin}#${version}`

  useEffect(() => {
    if (cle === null) {
      return undefined
    }

    const controleur = new AbortController()

    api(chemin, { signal: controleur.signal })
      .then((donnees) => setResultat({ cle, donnees, erreur: null }))
      .catch((erreur) => {
        if (erreur.name !== 'AbortError') {
          setResultat({ cle, donnees: null, erreur: erreur.message })
        }
      })

    return () => controleur.abort()
  }, [chemin, cle])

  const recharger = useCallback(() => setVersion((v) => v + 1), [])

  return {
    donnees: resultat.donnees,
    erreur: resultat.erreur,
    chargement: cle !== null && resultat.cle !== cle,
    recharger,
  }
}
