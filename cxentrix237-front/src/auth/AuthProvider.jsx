import { useCallback, useEffect, useMemo, useState } from 'react'
import { api, definirSurNonAutorise, effacerJeton, enregistrerJeton, lireJeton } from '../api/client.js'
import { AuthContexte } from './contexte.js'

export default function AuthProvider({ children }) {
  const [utilisateur, setUtilisateur] = useState(null)
  const [chargement, setChargement] = useState(() => lireJeton() !== null)
  const [messageSession, setMessageSession] = useState(null)

  const fermerSession = useCallback((message = null) => {
    effacerJeton()
    setUtilisateur(null)
    setMessageSession(message)
  }, [])

  useEffect(() => {
    definirSurNonAutorise((message) => fermerSession(message ?? 'Votre session a expiré. Reconnectez-vous.'))
  }, [fermerSession])

  useEffect(() => {
    if (lireJeton() === null) {
      return undefined
    }

    const controleur = new AbortController()

    api('/auth/moi', { signal: controleur.signal })
      .then(({ data }) => setUtilisateur(data))
      .catch((erreur) => {
        if (erreur.name === 'AbortError') {
          return
        }
        if (erreur.statut === 0) {
          // Serveur injoignable : le jeton est conservé pour réessayer plus tard.
          setMessageSession(erreur.message)
        } else if (erreur.statut !== 401 && erreur.statut !== 403) {
          fermerSession(erreur.message)
        }
        // 401 et compte désactivé : déjà traités par definirSurNonAutorise().
      })
      .finally(() => setChargement(false))

    return () => controleur.abort()
  }, [fermerSession])

  const connecter = useCallback(async (email, motDePasse, seSouvenir) => {
    const { jeton, utilisateur: profil } = await api('/auth/connexion', {
      methode: 'POST',
      corps: { email, mot_de_passe: motDePasse, se_souvenir: seSouvenir },
    })

    enregistrerJeton(jeton, seSouvenir)
    setMessageSession(null)
    setUtilisateur(profil)

    return profil
  }, [])

  const deconnecter = useCallback(async () => {
    try {
      await api('/auth/deconnexion', { methode: 'POST' })
    } catch {
      // Le jeton est supprimé localement même si le serveur est injoignable.
    }
    fermerSession()
  }, [fermerSession])

  const valeur = useMemo(
    () => ({
      utilisateur,
      chargement,
      messageSession,
      connecter,
      deconnecter,
      peut: (permission) => utilisateur?.permissions.includes(permission) ?? false,
    }),
    [utilisateur, chargement, messageSession, connecter, deconnecter],
  )

  return <AuthContexte.Provider value={valeur}>{children}</AuthContexte.Provider>
}
