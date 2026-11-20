import { useEffect, useMemo, useState } from 'react'
import { api } from '../api/client.js'
import { ClientActifContexte } from './contexte.js'

const CLE_CLIENT = 'cxentrix237.client-actif'

function lireChoix() {
  try {
    return Number(localStorage.getItem(CLE_CLIENT)) || null
  } catch {
    return null
  }
}

/**
 * Charge les clients autorisés par l'API (cloisonnement côté serveur) :
 * un seul pour un utilisateur client, tous pour RTA, qui choisit alors le client à consulter.
 */
export default function ClientActifProvider({ children }) {
  const [clients, setClients] = useState([])
  const [chargement, setChargement] = useState(true)
  const [erreur, setErreur] = useState(null)
  const [idChoisi, setIdChoisi] = useState(lireChoix)
  const [version, setVersion] = useState(0)

  useEffect(() => {
    const controleur = new AbortController()

    api('/clients', { signal: controleur.signal })
      .then(({ data }) => setClients(data))
      .catch((e) => {
        if (e.name !== 'AbortError') {
          setErreur(e.message)
        }
      })
      .finally(() => setChargement(false))

    return () => controleur.abort()
  }, [version])

  const valeur = useMemo(() => {
    const clientActif = clients.find((client) => client.id === idChoisi) ?? clients[0] ?? null

    return {
      clients,
      clientActif,
      chargement,
      erreur,
      recharger: () => setVersion((v) => v + 1),
      choisirClient: (id) => {
        setIdChoisi(id)
        try {
          localStorage.setItem(CLE_CLIENT, String(id))
        } catch {
          // Préférence non conservée : sans conséquence.
        }
      },
    }
  }, [clients, idChoisi, chargement, erreur])

  return <ClientActifContexte.Provider value={valeur}>{children}</ClientActifContexte.Provider>
}
