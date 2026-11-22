import { useState } from 'react'
import { useDonnees } from '../../api/useDonnees.js'
import { useAuth } from '../../auth/useAuth.js'
import { useClientActif } from '../../clientActif/useClientActif.js'
import { Alerte, Badge, Bouton, Carte, Champ, Chargement, Modale } from '../../components/ui.jsx'
import { nombre } from '../admin/libelles.js'
import { dateFr } from '../evaluations/libelles.js'
import FicheAction, { FormulaireAction } from './FicheAction.jsx'
import { STATUTS_ACTION, TON_PRIORITE, tonStatut } from './libelles.js'

const ECHEANCES = [
  { code: '', libelle: 'Toutes les échéances' },
  { code: 'depassee', libelle: 'Échéance dépassée' },
  { code: '7_jours', libelle: 'Dans les 7 jours' },
  { code: '30_jours', libelle: 'Dans les 30 jours' },
]

const TUILES = ['A_FAIRE', 'EN_COURS', 'EN_RETARD', 'REALISEE', 'VERIFIEE']

/** Écran 5 — Plan d'action (CDC §8.2, UC10, maquette 07). */
export default function PlanAction() {
  const { utilisateur, peut } = useAuth()
  const { clientActif } = useClientActif()
  const [filtres, setFiltres] = useState({ site: '', statut: '', responsable: '', echeance: '', page: 1 })
  const [modale, setModale] = useState(null)

  const parametres = new URLSearchParams(Object.entries(filtres).filter(([, valeur]) => valeur !== ''))
  const { donnees, chargement, erreur, recharger } = useDonnees(clientActif ? `/clients/${clientActif.id}/actions?${parametres}` : null)

  if (!clientActif) {
    return <Alerte>Choisissez un client dans le menu.</Alerte>
  }

  function filtrer(champ, valeur) {
    setFiltres((precedents) => ({ ...precedents, [champ]: valeur, page: 1 }))
  }

  const actions = donnees?.data ?? []
  const avancement = donnees?.avancement
  const contexte = { evaluations: donnees?.evaluations ?? [], responsables: donnees?.responsables ?? [], indicateurs: donnees?.indicateurs ?? [] }
  const estResponsable = utilisateur.role.code === 'RESPONSABLE_ACTION'
  const peutCreer = peut('gerer_plan_action') && contexte.evaluations.length > 0

  return (
    <div className="flex flex-col gap-5">
      {avancement && (
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
          {TUILES.map((code) => {
            const statut = avancement.par_statut.find((s) => s.code === code)

            return (
              <button
                key={code}
                type="button"
                onClick={() => filtrer('statut', filtres.statut === code ? '' : code)}
                aria-pressed={filtres.statut === code}
                className={`flex cursor-pointer flex-col items-start gap-1 rounded-[14px] border bg-white p-4 text-left transition-colors ${
                  filtres.statut === code ? 'border-marine ring-2 ring-marine/20' : 'border-bordure hover:border-marine'
                }`}
              >
                <Badge ton={tonStatut(code)}>{statut.libelle}</Badge>
                <span className="font-titre text-[28px] leading-none font-extrabold">{code === 'EN_RETARD' ? avancement.en_retard : statut.total}</span>
              </button>
            )
          })}
          <div className="flex flex-col gap-1.5 rounded-[14px] border border-bordure bg-white p-4">
            <span className="text-xs font-semibold text-texte">Actions vérifiées</span>
            <span className="font-titre text-[28px] leading-none font-extrabold">{avancement.taux_verifiees === null ? '—' : `${nombre(avancement.taux_verifiees)} %`}</span>
            <div className="h-1.5 overflow-hidden rounded-full bg-fond">
              <div className="h-full rounded-full bg-excellence" style={{ width: `${avancement.taux_verifiees ?? 0}%` }} />
            </div>
          </div>
        </div>
      )}

      <Carte
        titre={`Plan d’action — ${clientActif.raison_sociale}`}
        sousTitre={estResponsable ? 'Les actions qui vous sont confiées' : `${avancement?.total ?? 0} action(s) hors annulées`}
        actions={peutCreer && <Bouton onClick={() => setModale({ type: 'creation' })}>Nouvelle action</Bouton>}
      >
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          {clientActif.sites.length > 1 && (
            <Champ libelle="Site" as="select" value={filtres.site} onChange={(e) => filtrer('site', e.target.value)}>
              <option value="">Tous les sites</option>
              {clientActif.sites.map((site) => (
                <option key={site.id} value={site.id}>
                  {site.nom_site}
                </option>
              ))}
            </Champ>
          )}
          <Champ libelle="Statut" as="select" value={filtres.statut} onChange={(e) => filtrer('statut', e.target.value)}>
            <option value="">Tous les statuts</option>
            <option value="ouvertes">Non clôturées</option>
            {STATUTS_ACTION.map((statut) => (
              <option key={statut.code} value={statut.code}>
                {statut.libelle}
              </option>
            ))}
          </Champ>
          {!estResponsable && (
            <Champ libelle="Responsable" as="select" value={filtres.responsable} onChange={(e) => filtrer('responsable', e.target.value)}>
              <option value="">Tous les responsables</option>
              {contexte.responsables.map((responsable) => (
                <option key={responsable.id} value={responsable.id}>
                  {responsable.nom_complet}
                </option>
              ))}
            </Champ>
          )}
          <Champ libelle="Échéance" as="select" value={filtres.echeance} onChange={(e) => filtrer('echeance', e.target.value)}>
            {ECHEANCES.map((echeance) => (
              <option key={echeance.code} value={echeance.code}>
                {echeance.libelle}
              </option>
            ))}
          </Champ>
        </div>

        <Alerte>{erreur}</Alerte>
        {chargement && !donnees && <Chargement />}
        {donnees && actions.length === 0 && <p className="text-sm text-texte">Aucune action pour ces critères.</p>}
        {actions.length > 0 && (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[820px] text-left text-sm">
              <thead className="text-xs tracking-wide text-texte uppercase">
                <tr>
                  {['Action', 'Responsable', 'Échéance', 'Priorité', 'Statut', ''].map((titre) => (
                    <th key={titre} className="py-2 pr-3 font-semibold">
                      {titre}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {actions.map((action) => (
                  <tr key={action.id} className={`border-t border-bordure align-top ${['VERIFIEE', 'ANNULEE'].includes(action.statut.code) ? 'text-texte' : ''}`}>
                    <td className="max-w-md py-3 pr-3">
                      <span className="font-semibold">{action.description}</span>
                      <span className="block text-xs text-texte">
                        {action.indicateur ? <span className="font-mono">{action.indicateur.code}</span> : 'Générale'} · {action.evaluation.site?.nom_site} · {action.evaluation.periode}
                      </span>
                    </td>
                    <td className="py-3 pr-3">{action.responsable.nom_complet}</td>
                    <td className={`py-3 pr-3 whitespace-nowrap ${action.en_retard ? 'font-semibold text-non-conforme' : ''}`}>{dateFr(action.echeance)}</td>
                    <td className="py-3 pr-3">
                      <Badge ton={TON_PRIORITE[action.priorite.code]}>{action.priorite.libelle}</Badge>
                    </td>
                    <td className="py-3 pr-3">
                      <Badge ton={tonStatut(action.statut.code)}>{action.statut.libelle}</Badge>
                    </td>
                    <td className="py-3 text-right">
                      <Bouton petit variante={action.transitions.length > 0 ? 'principal' : 'secondaire'} onClick={() => setModale({ type: 'fiche', id: action.id })}>
                        {action.transitions.length > 0 ? 'Traiter' : 'Détail'}
                      </Bouton>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        {donnees?.meta && donnees.meta.last_page > 1 && (
          <div className="flex items-center justify-between gap-3 text-sm">
            <Bouton petit variante="secondaire" disabled={donnees.meta.current_page <= 1} onClick={() => setFiltres((f) => ({ ...f, page: f.page - 1 }))}>
              ← Précédentes
            </Bouton>
            <span className="text-texte">
              Page {donnees.meta.current_page} sur {donnees.meta.last_page}
            </span>
            <Bouton petit variante="secondaire" disabled={donnees.meta.current_page >= donnees.meta.last_page} onClick={() => setFiltres((f) => ({ ...f, page: f.page + 1 }))}>
              Suivantes →
            </Bouton>
          </div>
        )}
      </Carte>

      <Modale titre={modale?.type === 'creation' ? 'Nouvelle action corrective' : 'Action corrective'} ouverte={modale !== null} surFermeture={() => setModale(null)} large>
        {modale?.type === 'creation' && (
          <FormulaireAction
            contexte={contexte}
            surEnregistrement={(action) => {
              recharger()
              setModale({ type: 'fiche', id: action.id })
            }}
            surAnnulation={() => setModale(null)}
          />
        )}
        {modale?.type === 'fiche' && <FicheAction key={modale.id} idAction={modale.id} contexte={contexte} surChangement={recharger} />}
      </Modale>
    </div>
  )
}
