import { lazy, Suspense } from 'react'
import { BrowserRouter, Navigate, Route, Routes } from 'react-router'
import AuthProvider from './auth/AuthProvider.jsx'
import RouteProtegee from './auth/RouteProtegee.jsx'
import { useAuth } from './auth/useAuth.js'
import ClientActifProvider from './clientActif/ClientActifProvider.jsx'
import AppLayout from './layouts/AppLayout.jsx'
import { LIENS_MENU, pageAccueil } from './navigation.js'
import Chevalet from './pages/admin/Chevalet.jsx'
import ClientsAdmin from './pages/admin/ClientsAdmin.jsx'
import ReferentielAdmin from './pages/admin/ReferentielAdmin.jsx'
import ReponsesAdmin from './pages/admin/ReponsesAdmin.jsx'
import Connexion from './pages/Connexion.jsx'
import Evaluations from './pages/evaluations/Evaluations.jsx'
import PlanAction from './pages/plan/PlanAction.jsx'
import FicheEvaluation from './pages/evaluations/FicheEvaluation.jsx'
import Questionnaire from './pages/public/Questionnaire.jsx'
import { Chargement } from './components/ui.jsx'
import EnPreparation from './pages/EnPreparation.jsx'

// Tableaux de bord chargés à la demande : Chart.js n'alourdit pas la connexion ni le questionnaire QR.
const TableauDeBord = lazy(() => import('./pages/pilotage/TableauDeBord.jsx'))
const Dimensions = lazy(() => import('./pages/pilotage/Dimensions.jsx'))
const Satisfaction = lazy(() => import('./pages/pilotage/Satisfaction.jsx'))
const Comparaisons = lazy(() => import('./pages/pilotage/Comparaisons.jsx'))

/** Écrans livrés ; les autres liens du menu affichent « en préparation ». */
const ECRANS = {
  '/tableau-de-bord': TableauDeBord,
  '/dimensions': Dimensions,
  '/satisfaction': Satisfaction,
  '/comparaisons': Comparaisons,
  '/administration/clients': ClientsAdmin,
  '/administration/referentiel': ReferentielAdmin,
  '/administration/reponses': ReponsesAdmin,
  '/evaluations': Evaluations,
  '/plan-action': PlanAction,
}

function Ecran({ lien }) {
  const Composant = ECRANS[lien.chemin]

  return Composant ? (
    <Suspense fallback={<Chargement />}>
      <Composant />
    </Suspense>
  ) : (
    <EnPreparation lien={lien} />
  )
}

function Accueil() {
  const { utilisateur } = useAuth()

  return <Navigate to={pageAccueil(utilisateur)} replace />
}

export default function App() {
  return (
    <BrowserRouter>
      <AuthProvider>
        <Routes>
          <Route path="/connexion" element={<Connexion />} />
          {/* Public : questionnaire ouvert par le QR Code, sans compte (UC04). */}
          <Route path="/q/:code" element={<Questionnaire />} />
          <Route
            path="/chevalet/:code"
            element={
              <RouteProtegee permission="administrer_clients">
                <Chevalet />
              </RouteProtegee>
            }
          />
          <Route
            element={
              <RouteProtegee>
                <ClientActifProvider>
                  <AppLayout />
                </ClientActifProvider>
              </RouteProtegee>
            }
          >
            <Route index element={<Accueil />} />
            {LIENS_MENU.map((lien) => (
              <Route
                key={lien.chemin}
                path={lien.chemin}
                element={
                  <RouteProtegee permission={lien.permission}>
                    <Ecran lien={lien} />
                  </RouteProtegee>
                }
              />
            ))}
            <Route
              path="/evaluations/:id"
              element={
                <RouteProtegee permission="realiser_evaluations">
                  <FicheEvaluation />
                </RouteProtegee>
              }
            />
            <Route path="*" element={<Accueil />} />
          </Route>
        </Routes>
      </AuthProvider>
    </BrowserRouter>
  )
}
