import { useState } from 'react'
import { api } from '../../api/client.js'
import { useDonnees } from '../../api/useDonnees.js'
import { useFormulaire } from '../../api/useFormulaire.js'
import { Alerte, Badge, Bouton, Champ, Chargement, PiedFormulaire } from '../../components/ui.jsx'
import { PRIORITES, dansNJours, dateFr } from '../evaluations/libelles.js'
import { TON_PRIORITE, dateHeure, tonStatut } from './libelles.js'

/** Création (depuis une évaluation publiée) ou modification d'une action. */
export function FormulaireAction({ action, contexte, surEnregistrement, surAnnulation }) {
  const { valeurs, changer, erreurs, message, envoi, soumettre } = useFormulaire({
    id_evaluation: contexte.evaluations[0]?.id ?? '',
    id_indicateur: action?.indicateur?.id ?? '',
    description: action?.description ?? '',
    id_responsable: action?.responsable.id ?? contexte.responsables[0]?.id ?? '',
    echeance: action?.echeance ?? dansNJours(30),
    priorite: action?.priorite.code ?? 'MOYENNE',
  })

  async function envoyer(evenement) {
    evenement.preventDefault()
    const { id_evaluation: idEvaluation, ...autres } = valeurs
    const corps = {
      ...autres,
      id_responsable: Number(valeurs.id_responsable) || null,
      id_indicateur: valeurs.id_indicateur === '' ? null : Number(valeurs.id_indicateur),
      ...(action ? {} : { id_evaluation: Number(idEvaluation) || null }),
    }
    const reponse = await soumettre(() => api(action ? `/actions/${action.id}` : '/actions', { methode: action ? 'PUT' : 'POST', corps }))
    if (reponse) {
      surEnregistrement(reponse.data)
    }
  }

  return (
    <form onSubmit={envoyer} noValidate className="flex flex-col gap-4">
      <Alerte>{message}</Alerte>
      {!action && (
        <Champ
          libelle="Évaluation d’origine"
          as="select"
          value={valeurs.id_evaluation}
          onChange={(e) => changer('id_evaluation', e.target.value)}
          erreur={erreurs.id_evaluation}
          aide="L’action découle d’une évaluation publiée du client (CDC §7.5)."
        >
          {contexte.evaluations.map((evaluation) => (
            <option key={evaluation.id} value={evaluation.id}>
              {evaluation.libelle}
            </option>
          ))}
        </Champ>
      )}
      <Champ libelle="Description de l’action" as="textarea" rows={3} value={valeurs.description} onChange={(e) => changer('description', e.target.value)} erreur={erreurs.description} className="[&_textarea]:py-2.5" />
      <Champ libelle="Indicateur concerné" as="select" value={valeurs.id_indicateur} onChange={(e) => changer('id_indicateur', e.target.value)} erreur={erreurs.id_indicateur}>
        <option value="">Aucun (action générale)</option>
        {contexte.indicateurs.map((indicateur) => (
          <option key={indicateur.id} value={indicateur.id}>
            {indicateur.code} — {indicateur.libelle}
          </option>
        ))}
      </Champ>
      <div className="grid gap-4 sm:grid-cols-3">
        <Champ libelle="Responsable" as="select" value={valeurs.id_responsable} onChange={(e) => changer('id_responsable', e.target.value)} erreur={erreurs.id_responsable} className="sm:col-span-3">
          {contexte.responsables.map((responsable) => (
            <option key={responsable.id} value={responsable.id}>
              {responsable.nom_complet} — {responsable.role}
            </option>
          ))}
        </Champ>
        <Champ libelle="Échéance" type="date" value={valeurs.echeance} onChange={(e) => changer('echeance', e.target.value)} erreur={erreurs.echeance} className="sm:col-span-2" />
        <Champ libelle="Priorité" as="select" value={valeurs.priorite} onChange={(e) => changer('priorite', e.target.value)} erreur={erreurs.priorite}>
          {PRIORITES.map((priorite) => (
            <option key={priorite.code} value={priorite.code}>
              {priorite.libelle}
            </option>
          ))}
        </Champ>
      </div>
      <PiedFormulaire envoi={envoi} surAnnulation={surAnnulation} libelle={action ? 'Enregistrer' : 'Créer l’action'} />
    </form>
  )
}

/** Commentaire (preuve, motif) et nouvelle échéance demandés par une transition. */
function FormulaireTransition({ action, transition, surEnregistrement, surAnnulation }) {
  const { valeurs, changer, erreurs, message, envoi, soumettre } = useFormulaire({ commentaire: '', echeance: transition.echeance ? dansNJours(14) : '' })

  async function envoyer(evenement) {
    evenement.preventDefault()
    const corps = { transition: transition.code, commentaire: valeurs.commentaire || null, ...(transition.echeance ? { echeance: valeurs.echeance } : {}) }
    const reponse = await soumettre(() => api(`/actions/${action.id}/statut`, { methode: 'POST', corps }))
    if (reponse) {
      surEnregistrement()
    }
  }

  return (
    <form onSubmit={envoyer} noValidate className="flex flex-col gap-3 rounded-xl border border-bordure bg-fond p-4">
      <p className="text-sm font-semibold">{transition.libelle}</p>
      <Alerte>{message}</Alerte>
      {transition.echeance && <Champ libelle="Nouvelle échéance" type="date" value={valeurs.echeance} onChange={(e) => changer('echeance', e.target.value)} erreur={erreurs.echeance} />}
      {transition.commentaire && (
        <Champ
          libelle={`${transition.commentaire}${transition.commentaire_obligatoire ? '' : ' (facultatif)'}`}
          as="textarea"
          rows={3}
          value={valeurs.commentaire}
          onChange={(e) => changer('commentaire', e.target.value)}
          erreur={erreurs.commentaire}
          className="[&_textarea]:py-2.5"
        />
      )}
      <PiedFormulaire envoi={envoi} surAnnulation={surAnnulation} libelle="Confirmer" />
    </form>
  )
}

/** Fiche d'une action : informations, changements de statut autorisés et historique (UC10). */
export default function FicheAction({ idAction, contexte, surChangement }) {
  const { donnees, chargement, erreur, recharger } = useDonnees(`/actions/${idAction}`)
  const [transition, setTransition] = useState(null)
  const [modification, setModification] = useState(false)
  const [erreurAction, setErreurAction] = useState(null)
  const [envoi, setEnvoi] = useState(false)
  const action = donnees?.data

  if (chargement && !action) {
    return <Chargement />
  }
  if (erreur) {
    return <Alerte>{erreur}</Alerte>
  }

  function apresChangement() {
    setTransition(null)
    setModification(false)
    recharger()
    surChangement()
  }

  async function declencher(choix) {
    if (choix.commentaire || choix.echeance) {
      setTransition(choix)
      return
    }
    setEnvoi(true)
    setErreurAction(null)
    try {
      await api(`/actions/${action.id}/statut`, { methode: 'POST', corps: { transition: choix.code } })
      apresChangement()
    } catch (e) {
      setErreurAction(e.message)
    } finally {
      setEnvoi(false)
    }
  }

  if (modification) {
    return <FormulaireAction action={action} contexte={contexte} surEnregistrement={apresChangement} surAnnulation={() => setModification(false)} />
  }

  return (
    <div className="flex flex-col gap-5">
      <div className="flex flex-col gap-2">
        <div className="flex flex-wrap items-center gap-2">
          <Badge ton={tonStatut(action.statut.code)}>{action.statut.libelle}</Badge>
          <Badge ton={TON_PRIORITE[action.priorite.code]}>Priorité {action.priorite.libelle.toLowerCase()}</Badge>
          {action.en_retard && action.statut.code !== 'EN_RETARD' && <Badge ton="danger">Échéance dépassée</Badge>}
        </div>
        <p className="text-base font-semibold text-encre">{action.description}</p>
        <dl className="grid gap-x-6 gap-y-1.5 text-sm sm:grid-cols-2">
          <div>
            <dt className="inline text-texte">Responsable : </dt>
            <dd className="inline font-semibold">{action.responsable.nom_complet}</dd>
          </div>
          <div>
            <dt className="inline text-texte">Échéance : </dt>
            <dd className={`inline font-semibold ${action.en_retard ? 'text-non-conforme' : ''}`}>{dateFr(action.echeance)}</dd>
          </div>
          <div>
            <dt className="inline text-texte">Indicateur : </dt>
            <dd className="inline">{action.indicateur ? `${action.indicateur.code} — ${action.indicateur.libelle}` : 'Action générale'}</dd>
          </div>
          <div>
            <dt className="inline text-texte">Origine : </dt>
            <dd className="inline">
              {action.evaluation.site?.nom_site} — évaluation {action.evaluation.periode?.toLowerCase()}
            </dd>
          </div>
          {action.createur && (
            <div>
              <dt className="inline text-texte">Créée par : </dt>
              <dd className="inline">{action.createur}</dd>
            </div>
          )}
          {action.date_cloture && (
            <div>
              <dt className="inline text-texte">Vérifiée le : </dt>
              <dd className="inline font-semibold">{dateFr(action.date_cloture)}</dd>
            </div>
          )}
          {action.motif && (
            <div className="sm:col-span-2">
              <dt className="inline text-texte">Motif d’annulation : </dt>
              <dd className="inline">{action.motif}</dd>
            </div>
          )}
        </dl>
      </div>

      <Alerte>{erreurAction}</Alerte>
      {(action.transitions.length > 0 || action.modifiable) && !transition && (
        <div className="flex flex-wrap gap-2">
          {action.transitions.map((choix) => (
            <Bouton
              key={choix.code}
              petit
              variante={['annuler', 'refuser'].includes(choix.code) ? 'danger' : 'principal'}
              disabled={envoi}
              onClick={() => declencher(choix)}
            >
              {choix.libelle}
            </Bouton>
          ))}
          {action.modifiable && (
            <Bouton petit variante="secondaire" onClick={() => setModification(true)}>
              Modifier
            </Bouton>
          )}
        </div>
      )}
      {transition && <FormulaireTransition action={action} transition={transition} surEnregistrement={apresChangement} surAnnulation={() => setTransition(null)} />}

      <div className="flex flex-col gap-2">
        <h3 className="font-titre text-sm font-bold text-encre">Historique</h3>
        <ol className="flex flex-col border-l-2 border-bordure pl-4">
          {action.historique.map((ligne) => (
            <li key={ligne.id} className="relative flex flex-col gap-0.5 pb-3.5 last:pb-0">
              <span className="absolute top-1.5 -left-[21px] size-2.5 rounded-full bg-marine" />
              <span className="text-xs text-texte">
                {dateHeure(ligne.date)} · {ligne.auteur}
              </span>
              <span className="text-sm font-semibold">
                {ligne.ancien_statut === null ? `Création — ${ligne.nouveau_statut}` : ligne.ancien_statut === ligne.nouveau_statut ? 'Modification' : `${ligne.ancien_statut} → ${ligne.nouveau_statut}`}
              </span>
              {ligne.commentaire && <p className="text-sm whitespace-pre-line text-texte">{ligne.commentaire}</p>}
            </li>
          ))}
        </ol>
      </div>
    </div>
  )
}
