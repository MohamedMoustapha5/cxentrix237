import { useState } from 'react'
import { api } from '../../api/client.js'
import { useDonnees } from '../../api/useDonnees.js'
import { useAuth } from '../../auth/useAuth.js'
import { useClientActif } from '../../clientActif/useClientActif.js'
import { Alerte, Badge, Bouton, Carte, CaseACocher, Chargement, Modale } from '../../components/ui.jsx'
import FormulaireClient from './FormulaireClient.jsx'
import FormulaireUtilisateur from './FormulaireUtilisateur.jsx'
import SitesPointsContact from './SitesPointsContact.jsx'

function ListeClients({ clients, idSelectionne, surSelection, surCreation }) {
  return (
    <Carte titre="Clients" actions={<Bouton onClick={surCreation}>Nouveau client</Bouton>}>
      <div className="overflow-x-auto">
        <table className="w-full min-w-[420px] text-left text-sm">
          <thead className="text-xs tracking-wide text-texte uppercase">
            <tr>
              <th className="py-2 pr-3 font-semibold">Client</th>
              <th className="py-2 pr-3 font-semibold">Module</th>
              <th className="py-2 pr-3 font-semibold">Sites</th>
              <th className="py-2 font-semibold">Statut</th>
            </tr>
          </thead>
          <tbody>
            {clients.map((client) => {
              const points = client.sites.reduce((total, site) => total + site.points_contact.length, 0)
              const selectionne = client.id === idSelectionne

              return (
                <tr
                  key={client.id}
                  onClick={() => surSelection(client.id)}
                  className={`cursor-pointer border-t border-bordure ${selectionne ? 'bg-conforme-fond' : 'hover:bg-fond'}`}
                >
                  <td className="py-2.5 pr-3">
                    <button type="button" className="cursor-pointer text-left font-semibold text-marine" aria-pressed={selectionne}>
                      {client.raison_sociale}
                    </button>
                  </td>
                  <td className="py-2.5 pr-3 text-texte">{client.modules.map((module) => module.nom).join(', ') || '—'}</td>
                  <td className="py-2.5 pr-3 text-texte">
                    {client.sites.length === 0 ? '—' : `${client.sites.length} site(s) · ${points} QR`}
                  </td>
                  <td className="py-2.5">
                    <Badge ton={client.actif ? 'succes' : 'neutre'}>{client.actif ? 'Actif' : 'Suspendu'}</Badge>
                  </td>
                </tr>
              )
            })}
          </tbody>
        </table>
      </div>
    </Carte>
  )
}

function FicheClient({ client, modules, surModification, surChangement }) {
  const [selection, setSelection] = useState(() => client.modules.map((module) => module.id))
  const [message, setMessage] = useState(null)
  const [erreur, setErreur] = useState(null)
  const [envoi, setEnvoi] = useState(false)

  async function enregistrerModules() {
    setEnvoi(true)
    setErreur(null)
    setMessage(null)
    try {
      await api(`/clients/${client.id}/modules`, { methode: 'PUT', corps: { modules: selection } })
      setMessage('Modules enregistrés.')
      surChangement()
    } catch (e) {
      setErreur(e.message)
    } finally {
      setEnvoi(false)
    }
  }

  async function envoyerLogo(evenement) {
    const fichier = evenement.target.files?.[0]
    if (!fichier) {
      return
    }
    const formulaire = new FormData()
    formulaire.append('logo', fichier)
    setErreur(null)
    setMessage(null)
    try {
      await api(`/clients/${client.id}/logo`, { methode: 'POST', corps: formulaire })
      setMessage('Logo mis à jour.')
      surChangement()
    } catch (e) {
      setErreur(e.message)
    } finally {
      evenement.target.value = ''
    }
  }

  const modifie = [...selection].sort().join() !== client.modules.map((module) => module.id).sort().join()

  return (
    <Carte
      titre={client.raison_sociale}
      sousTitre={[client.secteur, client.email, client.telephone].filter(Boolean).join(' · ')}
      actions={
        <Bouton variante="secondaire" onClick={surModification}>
          Modifier
        </Bouton>
      }
    >
      <Alerte ton="succes">{message}</Alerte>
      <Alerte>{erreur}</Alerte>

      <div className="flex items-center gap-4">
        <div className="flex size-20 flex-none items-center justify-center overflow-hidden rounded-xl border border-bordure bg-fond">
          {client.logo_url ? (
            <img src={client.logo_url} alt={`Logo ${client.raison_sociale}`} className="size-full object-contain" />
          ) : (
            <span className="text-xs text-texte">Sans logo</span>
          )}
        </div>
        <div className="flex flex-col gap-1.5">
          <label className="inline-flex min-h-9 cursor-pointer items-center justify-center rounded-[10px] border border-champ bg-white px-3 text-[13px] font-semibold text-marine hover:border-marine">
            {client.logo_url ? 'Changer le logo' : 'Ajouter un logo'}
            <input type="file" accept="image/png,image/jpeg,image/webp" className="sr-only" onChange={envoyerLogo} />
          </label>
          <span className="text-xs text-texte">PNG, JPG ou WebP, 2 Mo maximum. Affiché sur le tableau de bord et le questionnaire QR.</span>
        </div>
      </div>

      <div className="flex flex-col gap-1">
        <h3 className="text-[13px] font-semibold">Modules souscrits</h3>
        {modules.map((module) => (
          <CaseACocher
            key={module.id}
            libelle={module.nom}
            checked={selection.includes(module.id)}
            onChange={(e) => setSelection((precedente) => (e.target.checked ? [...precedente, module.id] : precedente.filter((id) => id !== module.id)))}
          />
        ))}
        {selection.length > 1 && <p className="text-xs text-surveiller">Un client doit avoir un seul module actif pour être évalué.</p>}
        <div>
          <Bouton petit onClick={enregistrerModules} disabled={!modifie || envoi} className="mt-1">
            Enregistrer les modules
          </Bouton>
        </div>
      </div>
    </Carte>
  )
}

function Utilisateurs({ client, clients }) {
  const { utilisateur: moi } = useAuth()
  const [equipeRta, setEquipeRta] = useState(false)
  const [modale, setModale] = useState(null)
  const [erreur, setErreur] = useState(null)
  const { donnees, chargement, recharger } = useDonnees(equipeRta ? '/utilisateurs?equipe=rta' : `/utilisateurs?client=${client.id}`)

  async function debloquer(utilisateur) {
    setErreur(null)
    try {
      await api(`/utilisateurs/${utilisateur.id}/deblocage`, { methode: 'POST' })
      recharger()
    } catch (e) {
      setErreur(e.message)
    }
  }

  return (
    <Carte
      titre={equipeRta ? 'Équipe RED TRAVEL ACADEMY' : `Utilisateurs — ${client.raison_sociale}`}
      sousTitre={equipeRta ? 'Accès à tous les clients' : 'Accès limité aux données de ce client'}
      actions={
        <>
          <Bouton variante="secondaire" onClick={() => setEquipeRta((valeur) => !valeur)}>
            {equipeRta ? 'Voir les utilisateurs du client' : 'Voir l’équipe RTA'}
          </Bouton>
          <Bouton onClick={() => setModale({})}>Ajouter</Bouton>
        </>
      }
    >
      <Alerte>{erreur}</Alerte>
      {chargement && <Chargement />}
      {donnees && donnees.data.length === 0 && <p className="text-sm text-texte">Aucun utilisateur.</p>}
      {donnees && donnees.data.length > 0 && (
        <div className="overflow-x-auto">
          <table className="w-full min-w-[480px] text-left text-sm">
            <thead className="text-xs tracking-wide text-texte uppercase">
              <tr>
                <th className="py-2 pr-3 font-semibold">Utilisateur</th>
                <th className="py-2 pr-3 font-semibold">Rôle</th>
                <th className="py-2 pr-3 font-semibold">Compte</th>
                <th className="py-2 font-semibold">
                  <span className="sr-only">Actions</span>
                </th>
              </tr>
            </thead>
            <tbody>
              {donnees.data.map((utilisateur) => (
                <tr key={utilisateur.id} className="border-t border-bordure">
                  <td className="py-2.5 pr-3">
                    <div className="flex flex-col">
                      <span className="font-semibold">{utilisateur.nom_complet}</span>
                      <span className="text-xs text-texte">{utilisateur.email}</span>
                    </div>
                  </td>
                  <td className="py-2.5 pr-3">
                    <Badge ton="info">{utilisateur.role.libelle}</Badge>
                  </td>
                  <td className="py-2.5 pr-3">
                    {utilisateur.est_bloque ? <Badge ton="danger">Bloqué</Badge> : <Badge ton={utilisateur.actif ? 'succes' : 'neutre'}>{utilisateur.actif ? 'Actif' : 'Désactivé'}</Badge>}
                  </td>
                  <td className="py-2.5 text-right whitespace-nowrap">
                    {utilisateur.est_bloque && (
                      <Bouton petit variante="secondaire" onClick={() => debloquer(utilisateur)} className="mr-1.5">
                        Débloquer
                      </Bouton>
                    )}
                    <Bouton petit variante="secondaire" onClick={() => setModale({ utilisateur })}>
                      Modifier
                    </Bouton>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      <Modale titre={modale?.utilisateur ? `Modifier ${modale.utilisateur.nom_complet}` : 'Nouvel utilisateur'} ouverte={modale !== null} surFermeture={() => setModale(null)}>
        {modale && (
          <FormulaireUtilisateur
            utilisateur={modale.utilisateur}
            clients={clients}
            idClientParDefaut={equipeRta ? null : client.id}
            estMoi={modale.utilisateur?.id === moi.id}
            surEnregistrement={() => {
              setModale(null)
              recharger()
            }}
            surAnnulation={() => setModale(null)}
          />
        )}
      </Modale>
    </Carte>
  )
}

/** Écran « Clients, utilisateurs et QR Codes » (maquette 10). */
export default function ClientsAdmin() {
  const { recharger: rechargerMenu } = useClientActif()
  const liste = useDonnees('/clients')
  const modules = useDonnees('/modules')
  const [idSelectionne, setIdSelectionne] = useState(null)
  const [modaleClient, setModaleClient] = useState(null)

  const clients = liste.donnees?.data ?? []
  const idCourant = idSelectionne ?? clients[0]?.id ?? null
  const fiche = useDonnees(idCourant === null ? null : `/clients/${idCourant}`)

  function apresChangement() {
    liste.recharger()
    fiche.recharger()
    rechargerMenu()
  }

  if (liste.chargement && !liste.donnees) {
    return <Chargement />
  }

  if (liste.erreur) {
    return <Alerte>{liste.erreur}</Alerte>
  }

  const client = fiche.donnees?.data

  return (
    <div className="flex flex-col gap-5">
      <div className="grid gap-5 xl:grid-cols-2">
        <ListeClients clients={clients} idSelectionne={idCourant} surSelection={setIdSelectionne} surCreation={() => setModaleClient({})} />
        {client && (
          <FicheClient
            key={`${client.id}-${client.modules.map((module) => module.id).join()}`}
            client={client}
            modules={modules.donnees?.data ?? []}
            surModification={() => setModaleClient({ client })}
            surChangement={apresChangement}
          />
        )}
      </div>

      {client && <Utilisateurs key={client.id} client={client} clients={clients} />}
      {client && <SitesPointsContact client={client} surChangement={apresChangement} />}
      {!client && clients.length === 0 && <p className="text-sm text-texte">Aucun client : créez le premier avec « Nouveau client ».</p>}

      <Modale titre={modaleClient?.client ? 'Modifier le client' : 'Nouveau client'} ouverte={modaleClient !== null} surFermeture={() => setModaleClient(null)}>
        {modaleClient && (
          <FormulaireClient
            client={modaleClient.client}
            surEnregistrement={(enregistre) => {
              setModaleClient(null)
              setIdSelectionne(enregistre.id)
              apresChangement()
            }}
            surAnnulation={() => setModaleClient(null)}
          />
        )}
      </Modale>
    </div>
  )
}
