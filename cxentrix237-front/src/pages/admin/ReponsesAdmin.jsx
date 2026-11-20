import { useState } from 'react'
import { api } from '../../api/client.js'
import { useDonnees } from '../../api/useDonnees.js'
import { useFormulaire } from '../../api/useFormulaire.js'
import { useClientActif } from '../../clientActif/useClientActif.js'
import { Alerte, Badge, Bouton, Carte, Champ, Chargement, Modale, PiedFormulaire } from '../../components/ui.jsx'
import { nombre } from './libelles.js'

const STATUTS = [
  { code: 'toutes', libelle: 'Toutes' },
  { code: 'retenues', libelle: 'Retenues' },
  { code: 'a_verifier', libelle: 'À vérifier' },
  { code: 'ecartees', libelle: 'Écartées' },
]

const INDICATEURS = [
  { cle: 'CSAT', libelle: 'CSAT', aide: 'Réponses 4 ou 5 sur 5', format: (v) => `${nombre(v)} %` },
  { cle: 'NPS', libelle: 'NPS', aide: '% promoteurs − % détracteurs', format: (v) => `${v > 0 ? '+' : ''}${nombre(v)}` },
  { cle: 'CES', libelle: 'CES', aide: 'Réponses 5 à 7 sur 7', format: (v) => `${nombre(v)} %` },
]

function dateHeure(iso) {
  return new Date(iso).toLocaleString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

function Resume({ resume }) {
  if (!resume) {
    return <p className="text-sm text-texte">Choisissez un site et un mois pour afficher le CSAT, le NPS et le CES calculés sur les réponses retenues.</p>
  }

  return (
    <div className="grid gap-3 sm:grid-cols-3">
      {INDICATEURS.map((indicateur) => {
        const valeur = resume[indicateur.cle]

        return (
          <div key={indicateur.cle} className="flex flex-col gap-1 rounded-xl border border-bordure p-4">
            <span className="text-[13px] font-semibold text-texte">{indicateur.libelle}</span>
            <span className="font-titre text-[28px] leading-none font-extrabold">{valeur.valeur === null ? '—' : indicateur.format(valeur.valeur)}</span>
            <span className="text-xs text-texte">
              {valeur.reponses} réponse(s) · {indicateur.aide}
            </span>
            {valeur.reponses > 0 && !valeur.echantillon_suffisant && <Badge ton="alerte">Échantillon insuffisant (moins de 30)</Badge>}
          </div>
        )
      })}
    </div>
  )
}

function FormulaireEcart({ reponse, surEnregistrement, surAnnulation }) {
  const { valeurs, changer, erreurs, message, envoi, soumettre } = useFormulaire({ motif: '' })

  async function envoyer(evenement) {
    evenement.preventDefault()
    if (await soumettre((donnees) => api(`/reponses/${reponse.id}/ecart`, { methode: 'POST', corps: donnees }))) {
      surEnregistrement()
    }
  }

  return (
    <form onSubmit={envoyer} noValidate className="flex flex-col gap-4">
      <Alerte>{message}</Alerte>
      <p className="text-sm text-texte">
        Réponse du {dateHeure(reponse.date_reponse)} ({reponse.point.libelle}) : CSAT {reponse.csat}, NPS {reponse.nps}, CES {reponse.ces}. Elle restera visible
        mais ne comptera plus dans les calculs.
      </p>
      <Champ
        libelle="Motif de l’écart"
        value={valeurs.motif}
        onChange={(e) => changer('motif', e.target.value)}
        erreur={erreurs.motif}
        placeholder="Doublon rapproché, réponse de test, notes incohérentes…"
      />
      <PiedFormulaire envoi={envoi} surAnnulation={surAnnulation} libelle="Écarter la réponse" />
    </form>
  )
}

/** Écran « Réponses QR » : contrôle qualité des avis collectés (CDC §7.6). */
export default function ReponsesAdmin() {
  const { clientActif } = useClientActif()
  const { donnees: periodes } = useDonnees('/periodes')
  const [filtres, setFiltres] = useState({ site: '', periode: '', statut: 'toutes', page: 1 })
  const [aEcarter, setAEcarter] = useState(null)
  const [erreurAction, setErreurAction] = useState(null)

  const parametres = new URLSearchParams(Object.entries(filtres).filter(([, valeur]) => valeur !== '' && valeur !== 'toutes'))
  const { donnees, chargement, erreur, recharger } = useDonnees(clientActif ? `/clients/${clientActif.id}/reponses?${parametres}` : null)

  if (!clientActif) {
    return <Alerte>Choisissez un client dans le menu.</Alerte>
  }

  function filtrer(champ, valeur) {
    setFiltres((precedents) => ({ ...precedents, [champ]: valeur, page: 1 }))
  }

  async function reintegrer(reponse) {
    setErreurAction(null)
    try {
      await api(`/reponses/${reponse.id}/reintegration`, { methode: 'POST' })
      recharger()
    } catch (e) {
      setErreurAction(e.message)
    }
  }

  const reponses = donnees?.data ?? []
  const meta = donnees?.meta

  return (
    <div className="flex flex-col gap-5">
      <Carte titre={`Réponses QR — ${clientActif.raison_sociale}`} sousTitre="Avis collectés par QR Code. Une réponse écartée reste tracée (motif, auteur, date) mais ne compte plus.">
        <div className="grid gap-3 sm:grid-cols-2">
          <Champ libelle="Site" as="select" value={filtres.site} onChange={(e) => filtrer('site', e.target.value)}>
            <option value="">Tous les sites</option>
            {clientActif.sites.map((site) => (
              <option key={site.id} value={site.id}>
                {site.nom_site}
              </option>
            ))}
          </Champ>
          <Champ libelle="Mois" as="select" value={filtres.periode} onChange={(e) => filtrer('periode', e.target.value)}>
            <option value="">Tous les mois</option>
            {(periodes?.data ?? [])
              .filter((periode) => periode.commencee)
              .reverse()
              .map((periode) => (
                <option key={periode.id} value={periode.id}>
                  {periode.libelle}
                </option>
              ))}
          </Champ>
        </div>
        <Resume resume={donnees?.resume} />
      </Carte>

      <Carte
        titre="Réponses"
        sousTitre={meta ? `${meta.total} réponse(s)` : undefined}
        actions={
          <nav aria-label="Filtrer par statut" className="flex flex-wrap gap-1.5">
            {STATUTS.map((statut) => (
              <button
                key={statut.code}
                type="button"
                aria-pressed={filtres.statut === statut.code}
                onClick={() => filtrer('statut', statut.code)}
                className={`min-h-9 cursor-pointer rounded-full border px-3 text-[13px] font-semibold ${
                  filtres.statut === statut.code ? 'border-marine bg-marine text-white' : 'border-champ bg-white text-marine hover:border-marine'
                }`}
              >
                {statut.libelle}
              </button>
            ))}
          </nav>
        }
      >
        <Alerte>{erreur ?? erreurAction}</Alerte>
        {chargement && !donnees && <Chargement />}
        {donnees && reponses.length === 0 && <p className="text-sm text-texte">Aucune réponse pour ces critères.</p>}
        {reponses.length > 0 && (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[860px] text-left text-sm">
              <thead className="text-xs tracking-wide text-texte uppercase">
                <tr>
                  {['Date', 'Point de contact', 'CSAT', 'NPS', 'CES', 'Commentaire', 'Contact', 'Statut', ''].map((titre) => (
                    <th key={titre} className="py-2 pr-3 font-semibold">
                      {titre}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {reponses.map((reponse) => (
                  <tr key={reponse.id} className={`border-t border-bordure align-top ${reponse.ecartee ? 'text-texte' : ''}`}>
                    <td className="py-2.5 pr-3 whitespace-nowrap">{dateHeure(reponse.date_reponse)}</td>
                    <td className="py-2.5 pr-3">
                      {reponse.point.libelle}
                      <span className="block text-xs text-texte">{reponse.point.site}</span>
                    </td>
                    <td className="py-2.5 pr-3 font-semibold">{reponse.csat ?? '—'}/5</td>
                    <td className="py-2.5 pr-3 font-semibold">{reponse.nps ?? '—'}/10</td>
                    <td className="py-2.5 pr-3 font-semibold">{reponse.ces ?? '—'}/7</td>
                    <td className="max-w-64 py-2.5 pr-3">{reponse.commentaire ?? <span className="text-texte">—</span>}</td>
                    <td className="py-2.5 pr-3 text-xs">{reponse.contact ?? <span className="text-texte">Anonyme</span>}</td>
                    <td className="py-2.5 pr-3">
                      <div className="flex flex-col items-start gap-1">
                        {reponse.ecartee ? <Badge ton="danger">Écartée</Badge> : <Badge ton="succes">Retenue</Badge>}
                        {reponse.a_verifier && !reponse.ecartee && <Badge ton="alerte">À vérifier</Badge>}
                        {reponse.ecartee && (
                          <span className="text-xs text-texte">
                            {reponse.motif_ecart} — {reponse.ecartee_par ?? 'administrateur'}
                          </span>
                        )}
                      </div>
                    </td>
                    <td className="py-2.5 text-right">
                      {reponse.ecartee ? (
                        <Bouton petit variante="secondaire" onClick={() => reintegrer(reponse)}>
                          Réintégrer
                        </Bouton>
                      ) : (
                        <Bouton petit variante="danger" onClick={() => setAEcarter(reponse)}>
                          Écarter
                        </Bouton>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        {meta && meta.last_page > 1 && (
          <div className="flex items-center justify-between gap-3 text-sm">
            <Bouton petit variante="secondaire" disabled={meta.current_page <= 1} onClick={() => setFiltres((f) => ({ ...f, page: f.page - 1 }))}>
              ← Précédentes
            </Bouton>
            <span className="text-texte">
              Page {meta.current_page} sur {meta.last_page}
            </span>
            <Bouton petit variante="secondaire" disabled={meta.current_page >= meta.last_page} onClick={() => setFiltres((f) => ({ ...f, page: f.page + 1 }))}>
              Suivantes →
            </Bouton>
          </div>
        )}
      </Carte>

      <Modale titre="Écarter une réponse" ouverte={aEcarter !== null} surFermeture={() => setAEcarter(null)}>
        {aEcarter && (
          <FormulaireEcart
            reponse={aEcarter}
            surEnregistrement={() => {
              setAEcarter(null)
              recharger()
            }}
            surAnnulation={() => setAEcarter(null)}
          />
        )}
      </Modale>
    </div>
  )
}
