import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { api } from '../../api/client.js'
import { useDonnees } from '../../api/useDonnees.js'
import { Alerte, Badge, Bouton, Carte, Chargement, Modale } from '../../components/ui.jsx'
import { nombre } from '../admin/libelles.js'
import { FormulaireAction, FormulaireObservation } from './Formulaires.jsx'
import LigneIndicateur from './LigneIndicateur.jsx'
import { ETAPES, TON_ETAT, TON_STATUT, dateFr } from './libelles.js'

const BAREME = 'Barème : 4 = standard dépassé · 3 = respecté · 2 = partiellement · 1 = non respecté · 0 = absent · N/A = exclu du calcul'

function Etapes({ statut }) {
  const rang = statut === 'ARCHIVEE' ? ETAPES.length : ETAPES.findIndex((etape) => etape.code === statut)

  return (
    <ol className="flex flex-wrap items-center gap-2" aria-label="Avancement de l’évaluation">
      {ETAPES.map((etape, index) => {
        const etat = index < rang ? 'fait' : index === rang ? 'courant' : 'avenir'

        return (
          <li key={etape.code} className="flex items-center gap-2" aria-current={etat === 'courant' ? 'step' : undefined}>
            <span
              className={`flex size-7 items-center justify-center rounded-full text-xs font-bold ${
                etat === 'avenir' ? 'border border-champ bg-white text-texte' : etat === 'courant' ? 'bg-accent text-white' : 'bg-marine text-white'
              }`}
            >
              {index + 1}
            </span>
            <span className={`text-sm ${etat === 'courant' ? 'font-bold text-encre' : 'text-texte'}`}>{etape.libelle}</span>
            {index < ETAPES.length - 1 && <span className="hidden h-px w-8 bg-champ sm:block" />}
          </li>
        )
      })}
      {statut === 'ARCHIVEE' && <Badge>Archivée</Badge>}
    </ol>
  )
}

function GrandScore({ titre, score, statut, aide }) {
  return (
    <div className="flex flex-col gap-1.5">
      <span className="text-[13px] font-semibold text-texte">{titre}</span>
      <div className="flex items-center gap-3">
        <span className="font-titre text-[34px] leading-none font-extrabold text-encre">{score === null ? '—' : nombre(score)}</span>
        {statut && <Badge ton={TON_STATUT[statut.code]}>{statut.libelle}</Badge>}
      </div>
      {aide && <span className="text-xs text-texte">{aide}</span>}
    </div>
  )
}

/** Boutons de transition proposés selon l'état (figure 15). */
function Transitions({ fiche, executer, envoi }) {
  const navigate = useNavigate()
  const bloque = fiche.controles.length > 0
  const t = fiche.transitions

  return (
    <div className="flex flex-col gap-2">
      {t.includes('ouvrir') && (
        <Bouton disabled={envoi} onClick={() => executer(`/evaluations/${fiche.id}/ouverture`, 'Évaluation ouverte : la saisie est possible.')}>
          Ouvrir l’évaluation
        </Bouton>
      )}
      {t.includes('revue') && (
        <Bouton disabled={envoi || bloque} onClick={() => executer(`/evaluations/${fiche.id}/revue`, 'Évaluation passée en revue.')}>
          Passer l’évaluation en revue
        </Bouton>
      )}
      {t.includes('recalculer') && (
        <Bouton variante="secondaire" disabled={envoi} onClick={() => executer(`/evaluations/${fiche.id}/calcul`, 'Scores recalculés (réponses QR et plan d’action à jour).')}>
          Recalculer les scores
        </Bouton>
      )}
      {t.includes('cloturer') && (
        <Bouton
          disabled={envoi || bloque}
          onClick={() =>
            window.confirm('Clôturer l’évaluation ? Les résultats seront figés et ne seront plus recalculés.') &&
            executer(`/evaluations/${fiche.id}/cloture`, 'Évaluation clôturée : les résultats sont figés.')
          }
        >
          Valider et clôturer
        </Bouton>
      )}
      {t.includes('corrections') && (
        <Bouton variante="secondaire" disabled={envoi} onClick={() => executer(`/evaluations/${fiche.id}/corrections`, 'Évaluation rouverte pour corrections.')}>
          Demander des corrections
        </Bouton>
      )}
      {t.includes('supprimer') && (
        <Bouton
          variante="danger"
          disabled={envoi}
          onClick={async () => {
            if (window.confirm('Supprimer ce brouillon d’évaluation ?') && (await executer(`/evaluations/${fiche.id}`, null, 'DELETE'))) {
              navigate('/evaluations')
            }
          }}
        >
          Supprimer le brouillon
        </Bouton>
      )}
    </div>
  )
}

function PointsBloquants({ fiche }) {
  if (fiche.controles.length === 0) {
    return null
  }

  return (
    <div className="flex flex-col gap-2 rounded-[10px] border border-surveiller/25 bg-surveiller-fond p-3">
      <span className="text-[13px] font-semibold text-surveiller">À traiter avant la revue ({fiche.controles.length})</span>
      <ul className="flex flex-col gap-1 text-xs text-encre">
        {fiche.controles.map((controle) => (
          <li key={`${controle.code}-${controle.besoin}`}>{controle.message}</li>
        ))}
      </ul>
    </div>
  )
}

/** Indicateurs rouges et orange : action corrective ou recommandation obligatoire (CDC §7.4). */
function NonConformites({ fiche, indicateurs, surAction, surRecommandation }) {
  const ecarts = indicateurs.filter((indicateur) => ['NON_CONFORME', 'A_SURVEILLER'].includes(indicateur.statut?.code))

  return (
    <Carte titre="Non-conformités et points à surveiller" sousTitre="Rouge : action corrective obligatoire · Orange : recommandation obligatoire">
      {ecarts.length === 0 && <p className="text-sm text-texte">Aucune non-conformité : pas d’action à proposer.</p>}
      <ul className="flex flex-col">
        {ecarts.map((indicateur) => {
          const actions = fiche.actions.filter((action) => action.indicateur?.id === indicateur.id && action.statut.code !== 'ANNULEE')
          const recommandations = fiche.observations.filter((obs) => obs.indicateur?.id === indicateur.id && obs.type.code === 'RECOMMANDATION')
          const rouge = indicateur.statut.code === 'NON_CONFORME'

          return (
            <li key={indicateur.id} className="flex flex-col gap-2 border-t border-bordure py-3 first:border-t-0 first:pt-0">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex min-w-0 flex-col gap-0.5">
                  <span className="text-sm font-semibold">
                    <span className="font-mono text-xs">{indicateur.code}</span> {indicateur.libelle}
                  </span>
                  <span className="flex items-center gap-2 text-xs text-texte">
                    <Badge ton={TON_STATUT[indicateur.statut.code]}>
                      {indicateur.statut.libelle} · {nombre(indicateur.score)}
                    </Badge>
                    {actions.length} action(s) · {recommandations.length} recommandation(s)
                  </span>
                </div>
                {fiche.modifiable && (
                  <div className="flex flex-wrap gap-2">
                    <Bouton petit variante={rouge ? 'principal' : 'secondaire'} onClick={() => surAction(indicateur)}>
                      Créer une action
                    </Bouton>
                    <Bouton petit variante="secondaire" onClick={() => surRecommandation(indicateur)}>
                      Recommandation
                    </Bouton>
                  </div>
                )}
              </div>
              {actions.map((action) => (
                <p key={action.id} className="ml-3 border-l-2 border-marine/30 pl-3 text-xs text-texte">
                  Action : {action.description} — {action.responsable.nom_complet}, échéance {dateFr(action.echeance)}
                </p>
              ))}
              {recommandations.map((obs) => (
                <p key={obs.id} className="ml-3 border-l-2 border-surveiller/40 pl-3 text-xs text-texte">
                  Recommandation : {obs.texte}
                </p>
              ))}
            </li>
          )
        })}
      </ul>
    </Carte>
  )
}

function Observations({ fiche, surAjout, surModification, surSuppression }) {
  return (
    <Carte
      titre="Observations et recommandations"
      sousTitre="Constats, points forts et recommandations repris dans le rapport de direction"
      actions={fiche.modifiable && <Bouton onClick={surAjout}>Ajouter une observation</Bouton>}
    >
      {fiche.observations.length === 0 && <p className="text-sm text-texte">Aucune observation pour l’instant.</p>}
      <ul className="flex flex-col">
        {fiche.observations.map((obs) => (
          <li key={obs.id} className="flex flex-wrap items-start justify-between gap-3 border-t border-bordure py-3 first:border-t-0 first:pt-0">
            <div className="flex min-w-0 flex-1 flex-col gap-1">
              <span className="flex flex-wrap items-center gap-2 text-xs text-texte">
                <Badge ton={obs.type.code === 'POINT_FORT' ? 'succes' : obs.type.code === 'RECOMMANDATION' ? 'alerte' : 'neutre'}>{obs.type.libelle}</Badge>
                {obs.indicateur ? <span className="font-mono">{obs.indicateur.code}</span> : 'Générale'}
              </span>
              <p className="text-sm whitespace-pre-line text-encre">{obs.texte}</p>
            </div>
            {fiche.modifiable && (
              <div className="flex gap-2">
                <Bouton petit variante="secondaire" onClick={() => surModification(obs)}>
                  Modifier
                </Bouton>
                <Bouton petit variante="danger" onClick={() => surSuppression(obs)}>
                  Supprimer
                </Bouton>
              </div>
            )}
          </li>
        ))}
      </ul>
    </Carte>
  )
}

function Actions({ fiche }) {
  if (fiche.actions.length === 0) {
    return null
  }

  return (
    <Carte titre="Actions correctives issues de cette évaluation" sousTitre="Suivi détaillé dans « Plan d’action » (étape 8)">
      <div className="overflow-x-auto">
        <table className="w-full min-w-[640px] text-left text-sm">
          <thead className="text-xs tracking-wide text-texte uppercase">
            <tr>
              {['Action', 'Indicateur', 'Responsable', 'Échéance', 'Priorité', 'Statut'].map((titre) => (
                <th key={titre} className="py-2 pr-3 font-semibold">
                  {titre}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {fiche.actions.map((action) => (
              <tr key={action.id} className="border-t border-bordure">
                <td className="py-2.5 pr-3">{action.description}</td>
                <td className="py-2.5 pr-3 font-mono text-xs">{action.indicateur?.code ?? '—'}</td>
                <td className="py-2.5 pr-3">{action.responsable.nom_complet}</td>
                <td className="py-2.5 pr-3 whitespace-nowrap">{dateFr(action.echeance)}</td>
                <td className="py-2.5 pr-3">{action.priorite.libelle}</td>
                <td className="py-2.5 pr-3">
                  <Badge ton={action.statut.code === 'VERIFIEE' ? 'succes' : action.statut.code === 'EN_RETARD' ? 'danger' : 'neutre'}>{action.statut.libelle}</Badge>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Carte>
  )
}

/** Écran « Évaluation terrain » d'une campagne (maquette 06, UC06). */
export default function FicheEvaluation() {
  const { id } = useParams()
  const { donnees, chargement, erreur, recharger } = useDonnees(`/evaluations/${id}`)
  const [codeDimension, setCodeDimension] = useState(null)
  const [retour, setRetour] = useState({ succes: null, erreur: null, details: [] })
  const [envoi, setEnvoi] = useState(false)
  const [modale, setModale] = useState(null)

  if (chargement && !donnees) {
    return <Chargement />
  }
  if (erreur) {
    return <Alerte>{erreur}</Alerte>
  }

  const fiche = donnees.data
  const indicateurs = fiche.dimensions.flatMap((dimension) => dimension.indicateurs)
  const dimension = fiche.dimensions.find((d) => d.code === codeDimension) ?? fiche.dimensions[0]

  async function executer(chemin, messageSucces, methode = 'POST') {
    setEnvoi(true)
    setRetour({ succes: null, erreur: null, details: [] })
    try {
      await api(chemin, { methode })
      setRetour({ succes: messageSucces, erreur: null, details: [] })
      if (methode !== 'DELETE') {
        recharger()
      }
      return true
    } catch (e) {
      setRetour({ succes: null, erreur: e.message, details: e.details ?? [] })
      return false
    } finally {
      setEnvoi(false)
    }
  }

  async function saisir(mesure) {
    await api(`/evaluations/${fiche.id}/mesures`, { methode: 'PUT', corps: { mesures: [mesure] } })
    recharger()
  }

  function apresEnregistrement() {
    setModale(null)
    recharger()
  }

  const ouverteLe = fiche.date_ouverture ? ` · ouverte le ${dateFr(fiche.date_ouverture)}` : ''

  return (
    <div className="flex flex-col gap-5">
      <Link to="/evaluations" className="self-start text-sm font-semibold no-underline">
        ← Toutes les évaluations
      </Link>

      <Carte
        titre={`Évaluation terrain — ${fiche.periode.libelle}`}
        sousTitre={`${fiche.site.nom_site} · ${fiche.module?.nom ?? 'module non défini'}${ouverteLe} par ${fiche.auteur.nom_complet}`}
        actions={<Badge ton={TON_ETAT[fiche.statut.code]}>{fiche.statut.libelle}</Badge>}
      >
        <Etapes statut={fiche.statut.code} />
        {fiche.statut.figee && (
          <p className="text-sm text-texte">
            Clôturée le {dateFr(fiche.date_cloture)} : les résultats sont figés et ne changent plus, même si le référentiel évolue.
          </p>
        )}
      </Carte>

      <Alerte>{fiche.erreur_module}</Alerte>
      <Alerte ton="succes">{retour.succes}</Alerte>
      {retour.erreur && (
        <Alerte>
          {retour.erreur}
          {retour.details.length > 0 && (
            <ul className="mt-1 list-disc pl-5">
              {retour.details.map((detail) => (
                <li key={detail}>{detail}</li>
              ))}
            </ul>
          )}
        </Alerte>
      )}

      {dimension && (
        <>
          <nav aria-label="Dimensions à évaluer" className="flex flex-wrap gap-2">
            {fiche.dimensions.map((d) => (
              <button
                key={d.code}
                type="button"
                onClick={() => setCodeDimension(d.code)}
                aria-current={d.code === dimension.code ? 'page' : undefined}
                className={`flex min-h-10 cursor-pointer items-center gap-2 rounded-full border px-4 text-sm font-semibold transition-colors ${
                  d.code === dimension.code ? 'border-marine bg-marine text-white' : 'border-champ bg-white text-marine hover:border-marine'
                }`}
              >
                {d.code} · {d.a_saisir === 0 ? 'auto' : `${d.saisis}/${d.a_saisir}`}
                {d.statut && <span className={`size-2 rounded-full ${{ EXCELLENCE: 'bg-excellence', CONFORME: 'bg-conforme', A_SURVEILLER: 'bg-surveiller', NON_CONFORME: 'bg-non-conforme' }[d.statut.code]}`} />}
              </button>
            ))}
          </nav>

          <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
            <Carte titre={`${dimension.code} — ${dimension.libelle}`} sousTitre={`Poids ${nombre(dimension.poids)} % · ${BAREME}`}>
              {!fiche.modifiable && fiche.statut.code !== 'CLOTUREE' && fiche.statut.code !== 'ARCHIVEE' && (
                <p className="text-sm text-texte">
                  {fiche.statut.code === 'BROUILLON' ? 'Ouvrez l’évaluation pour commencer la saisie.' : 'Évaluation en revue : demandez des corrections pour modifier la saisie.'}
                </p>
              )}
              <div className="flex flex-col">
                {dimension.indicateurs.map((indicateur) => (
                  <LigneIndicateur
                    key={indicateur.id}
                    indicateur={indicateur}
                    modifiable={fiche.modifiable}
                    satisfaction={fiche.satisfaction}
                    planAction={fiche.plan_action}
                    surSaisie={saisir}
                  />
                ))}
              </div>
            </Carte>

            <aside className="flex flex-col gap-4 lg:sticky lg:top-6">
              <Carte>
                <GrandScore
                  titre={`Score ${dimension.code} calculé en direct`}
                  score={dimension.score}
                  statut={dimension.statut}
                  aide="Moyenne pondérée des indicateurs saisis (N/A exclus du calcul)."
                />
                <div className="border-t border-bordure pt-4">
                  <GrandScore titre="Score global" score={fiche.score_global} statut={fiche.statut_global} />
                </div>
              </Carte>

              <Carte titre="Avancement de la saisie">
                <div className="flex items-center justify-between text-sm">
                  <span>Indicateurs saisis</span>
                  <b>
                    {fiche.avancement.saisis} / {fiche.avancement.total}
                  </b>
                </div>
                <div className="h-2 overflow-hidden rounded-full bg-fond">
                  <div className="h-full rounded-full bg-marine" style={{ width: `${fiche.avancement.total ? (fiche.avancement.saisis / fiche.avancement.total) * 100 : 0}%` }} />
                </div>
                <p className="text-xs text-texte">CSAT, NPS et CES viennent des réponses QR du mois ; D5 du plan d’action.</p>
                <PointsBloquants fiche={fiche} />
                <Transitions fiche={fiche} executer={executer} envoi={envoi} />
              </Carte>
            </aside>
          </div>

          <NonConformites
            fiche={fiche}
            indicateurs={indicateurs}
            surAction={(indicateur) => setModale({ type: 'action', indicateur })}
            surRecommandation={(indicateur) => setModale({ type: 'observation', typeParDefaut: 'RECOMMANDATION', idIndicateur: indicateur.id })}
          />
        </>
      )}

      <Observations
        fiche={fiche}
        surAjout={() => setModale({ type: 'observation' })}
        surModification={(observation) => setModale({ type: 'observation', observation })}
        surSuppression={(observation) => window.confirm('Supprimer cette observation ?') && executer(`/observations/${observation.id}`, 'Observation supprimée.', 'DELETE').then((ok) => ok && recharger())}
      />
      <Actions fiche={fiche} />

      <Modale
        titre={modale?.type === 'action' ? 'Nouvelle action corrective' : modale?.observation ? 'Modifier l’observation' : 'Nouvelle observation'}
        ouverte={modale !== null}
        surFermeture={() => setModale(null)}
        large
      >
        {modale?.type === 'action' && <FormulaireAction evaluation={fiche} indicateur={modale.indicateur} surEnregistrement={apresEnregistrement} surAnnulation={() => setModale(null)} />}
        {modale?.type === 'observation' && (
          <FormulaireObservation
            evaluation={fiche}
            observation={modale.observation}
            typeParDefaut={modale.typeParDefaut}
            idIndicateur={modale.idIndicateur}
            indicateurs={indicateurs}
            surEnregistrement={apresEnregistrement}
            surAnnulation={() => setModale(null)}
          />
        )}
      </Modale>
    </div>
  )
}
