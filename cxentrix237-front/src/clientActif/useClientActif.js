import { useContext } from 'react'
import { ClientActifContexte } from './contexte.js'

/** Clients visibles par l'utilisateur et client actuellement sélectionné. */
export function useClientActif() {
  const contexte = useContext(ClientActifContexte)

  if (contexte === null) {
    throw new Error('useClientActif doit être utilisé dans <ClientActifProvider>.')
  }

  return contexte
}
