import { useContext } from 'react'
import { AuthContexte } from './contexte.js'

/** Utilisateur connecté, droits et actions de connexion / déconnexion. */
export function useAuth() {
  const contexte = useContext(AuthContexte)

  if (contexte === null) {
    throw new Error('useAuth doit être utilisé dans <AuthProvider>.')
  }

  return contexte
}
