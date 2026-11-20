import { Navigate, useLocation } from 'react-router'
import { pageAccueil } from '../navigation.js'
import { useAuth } from './useAuth.js'

/**
 * Exige une session ouverte et, si « permission » est fourni, le droit correspondant.
 * Sans droit, l'utilisateur est renvoyé vers sa page d'accueil.
 */
export default function RouteProtegee({ permission, children }) {
  const { utilisateur, chargement, peut } = useAuth()
  const location = useLocation()

  if (chargement) {
    return (
      <div className="flex min-h-screen items-center justify-center text-texte" role="status">
        Chargement de votre espace…
      </div>
    )
  }

  if (!utilisateur) {
    return <Navigate to="/connexion" replace state={{ depuis: location.pathname }} />
  }

  if (permission && !peut(permission)) {
    return <Navigate to={pageAccueil(utilisateur)} replace />
  }

  return children
}
