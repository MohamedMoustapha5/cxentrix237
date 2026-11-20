import { useState } from 'react'
import { NavLink, Outlet, useLocation } from 'react-router'
import { useAuth } from '../auth/useAuth.js'
import { useClientActif } from '../clientActif/useClientActif.js'
import Icone from '../components/Icone.jsx'
import Marque from '../components/Marque.jsx'
import { LIENS_MENU, SECTIONS_MENU } from '../navigation.js'

function initiales(utilisateur) {
  return `${utilisateur.prenom[0] ?? ''}${utilisateur.nom[0] ?? ''}`.toUpperCase()
}

function ClientActif() {
  const { utilisateur } = useAuth()
  const { clients, clientActif, choisirClient, chargement, erreur } = useClientActif()

  if (chargement) {
    return null
  }

  const modules = clientActif?.modules.map((module) => module.nom.replace('CXENTRIX237 ', 'Module ')).join(', ')
  const site = clientActif?.sites[0]

  return (
    <div className="flex flex-col gap-1 rounded-xl bg-white/8 px-3.5 py-3">
      <span className="text-[11px] tracking-wider text-marine-clair uppercase">Client actif</span>
      {erreur && <span className="text-xs text-accent-clair">{erreur}</span>}
      {utilisateur.est_interne_rta && clients.length > 1 ? (
        <select
          aria-label="Choisir le client"
          value={clientActif?.id ?? ''}
          onChange={(e) => choisirClient(Number(e.target.value))}
          className="rounded-md border border-white/20 bg-marine-fonce px-2 py-1.5 text-sm font-semibold text-white"
        >
          {clients.map((client) => (
            <option key={client.id} value={client.id}>
              {client.raison_sociale}
            </option>
          ))}
        </select>
      ) : (
        <span className="text-sm font-semibold">{clientActif?.raison_sociale ?? 'Aucun client'}</span>
      )}
      {clientActif && (
        <span className="text-xs text-marine-clair">
          {[modules, site && `${site.nom_site}`].filter(Boolean).join(' · ')}
        </span>
      )}
    </div>
  )
}

function Menu({ surNavigation }) {
  const { utilisateur, peut, deconnecter } = useAuth()

  return (
    <nav aria-label="Navigation principale" className="flex h-full flex-col gap-6 bg-marine px-4 py-6 text-white">
      <div className="px-1.5">
        <Marque />
      </div>
      <ClientActif />

      {SECTIONS_MENU.map((section) => {
        const liens = section.liens.filter((lien) => peut(lien.permission))

        if (liens.length === 0) {
          return null
        }

        return (
          <div key={section.titre} className="flex flex-col gap-1">
            <p className="mb-1.5 ml-3.5 text-[11px] font-semibold tracking-widest text-marine-pale uppercase">{section.titre}</p>
            {liens.map((lien) => (
              <NavLink
                key={lien.chemin}
                to={lien.chemin}
                onClick={surNavigation}
                className={({ isActive }) =>
                  `flex min-h-11 items-center gap-3 rounded-[10px] border-l-3 px-3.5 text-sm no-underline transition-colors ${
                    isActive
                      ? 'border-accent bg-white/12 font-semibold text-white hover:text-white'
                      : 'border-transparent font-medium text-marine-clair hover:bg-white/6 hover:text-white'
                  }`
                }
              >
                <Icone nom={lien.icone} />
                <span>{lien.libelle}</span>
              </NavLink>
            ))}
          </div>
        )
      })}

      <div className="mt-auto flex items-center gap-3 border-t border-white/15 px-2.5 pt-3.5">
        <span className="flex size-[38px] flex-none items-center justify-center rounded-full bg-accent text-sm font-bold">
          {initiales(utilisateur)}
        </span>
        <div className="flex min-w-0 flex-1 flex-col gap-0.5">
          <span className="truncate text-[13px] font-semibold">{utilisateur.role.libelle}</span>
          <span className="truncate text-xs text-marine-clair">{utilisateur.nom_complet}</span>
        </div>
        <button
          type="button"
          onClick={deconnecter}
          aria-label="Se déconnecter"
          title="Se déconnecter"
          className="flex cursor-pointer p-2 text-marine-clair hover:text-white"
        >
          <Icone nom="deconnexion" />
        </button>
      </div>
    </nav>
  )
}

/**
 * Gabarit des pages connectées : menu marine à gauche (tiroir sur mobile), contenu à droite.
 */
export default function AppLayout() {
  const [menuOuvert, setMenuOuvert] = useState(false)
  const { pathname } = useLocation()
  const { clientActif } = useClientActif()
  const pageCourante = LIENS_MENU.find((lien) => pathname.startsWith(lien.chemin))

  return (
    <div className="flex min-h-screen bg-fond">
      <aside className="sticky top-0 hidden h-screen w-62 flex-none overflow-y-auto lg:block">
        <Menu />
      </aside>

      {menuOuvert && (
        <div className="fixed inset-0 z-40 lg:hidden">
          <button type="button" aria-label="Fermer le menu" className="absolute inset-0 bg-encre/50" onClick={() => setMenuOuvert(false)} />
          <aside className="relative h-full w-72 max-w-[85vw] overflow-y-auto">
            <Menu surNavigation={() => setMenuOuvert(false)} />
          </aside>
        </div>
      )}

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="flex items-center gap-3 bg-marine px-4 py-3 text-white lg:hidden">
          <button type="button" aria-label="Ouvrir le menu" onClick={() => setMenuOuvert(true)} className="flex cursor-pointer p-1">
            <Icone nom="menu" taille={24} />
          </button>
          <span className="font-titre text-lg font-extrabold">
            CXENTRIX<span className="text-accent-clair">237</span>
          </span>
        </header>

        <main className="flex flex-col gap-5 px-4 py-6 sm:px-8 sm:py-7">
          <div className="flex flex-col gap-1">
            {clientActif && (
              <p className="text-[13px] text-texte">
                {clientActif.raison_sociale}
                {clientActif.sites[0] && ` › ${clientActif.sites[0].nom_site}`}
              </p>
            )}
            <h1 className="font-titre text-[26px] font-extrabold text-encre">{pageCourante?.libelle ?? 'CXENTRIX237'}</h1>
          </div>
          <Outlet />
        </main>
      </div>
    </div>
  )
}
