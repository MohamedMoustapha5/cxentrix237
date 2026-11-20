import { api } from '../../api/client.js'
import { useFormulaire } from '../../api/useFormulaire.js'
import { Alerte, Champ, PiedFormulaire } from '../../components/ui.jsx'
import { PRIORITES, TYPES_OBSERVATION, dansNJours } from './libelles.js'

/** Action corrective proposée depuis une non-conformité (responsable, échéance, priorité). */
export function FormulaireAction({ evaluation, indicateur, surEnregistrement, surAnnulation }) {
  const { valeurs, changer, erreurs, message, envoi, soumettre } = useFormulaire({
    description: indicateur ? `Corriger : ${indicateur.libelle}` : '',
    id_responsable: evaluation.responsables[0]?.id ?? '',
    echeance: dansNJours(30),
    priorite: indicateur?.statut?.code === 'NON_CONFORME' ? 'HAUTE' : 'MOYENNE',
  })

  async function envoyer(evenement) {
    evenement.preventDefault()
    const reponse = await soumettre((donnees) =>
      api(`/evaluations/${evaluation.id}/actions`, {
        methode: 'POST',
        corps: { ...donnees, id_responsable: Number(donnees.id_responsable) || null, id_indicateur: indicateur?.id ?? null },
      }),
    )
    if (reponse) {
      surEnregistrement()
    }
  }

  return (
    <form onSubmit={envoyer} noValidate className="flex flex-col gap-4">
      <Alerte>{message}</Alerte>
      {indicateur && (
        <p className="text-sm text-texte">
          Indicateur <span className="font-mono">{indicateur.code}</span> — {indicateur.libelle}
        </p>
      )}
      {evaluation.responsables.length === 0 && <Alerte>Ce client n’a aucun utilisateur actif à qui confier l’action : créez-en un dans « Clients &amp; QR Codes ».</Alerte>}
      <Champ libelle="Description de l’action" as="textarea" rows={3} value={valeurs.description} onChange={(e) => changer('description', e.target.value)} erreur={erreurs.description} className="[&_textarea]:py-2.5" />
      <div className="grid gap-4 sm:grid-cols-3">
        <Champ libelle="Responsable" as="select" value={valeurs.id_responsable} onChange={(e) => changer('id_responsable', e.target.value)} erreur={erreurs.id_responsable} className="sm:col-span-3">
          {evaluation.responsables.map((responsable) => (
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
      <PiedFormulaire envoi={envoi} surAnnulation={surAnnulation} libelle="Créer l’action" />
    </form>
  )
}

/** Constat, point fort ou recommandation, rattaché ou non à un indicateur de la grille. */
export function FormulaireObservation({ evaluation, observation, typeParDefaut = 'CONSTAT', idIndicateur = '', indicateurs, surEnregistrement, surAnnulation }) {
  const { valeurs, changer, erreurs, message, envoi, soumettre } = useFormulaire({
    type_obs: observation?.type.code ?? typeParDefaut,
    id_indicateur: observation?.indicateur?.id ?? idIndicateur,
    texte: observation?.texte ?? '',
  })

  async function envoyer(evenement) {
    evenement.preventDefault()
    const reponse = await soumettre((donnees) =>
      api(observation ? `/observations/${observation.id}` : `/evaluations/${evaluation.id}/observations`, {
        methode: observation ? 'PUT' : 'POST',
        corps: { ...donnees, id_indicateur: donnees.id_indicateur === '' ? null : Number(donnees.id_indicateur) },
      }),
    )
    if (reponse) {
      surEnregistrement()
    }
  }

  return (
    <form onSubmit={envoyer} noValidate className="flex flex-col gap-4">
      <Alerte>{message}</Alerte>
      <div className="grid gap-4 sm:grid-cols-[180px_1fr]">
        <Champ libelle="Type" as="select" value={valeurs.type_obs} onChange={(e) => changer('type_obs', e.target.value)} erreur={erreurs.type_obs}>
          {TYPES_OBSERVATION.map((type) => (
            <option key={type.code} value={type.code}>
              {type.libelle}
            </option>
          ))}
        </Champ>
        <Champ libelle="Indicateur concerné" as="select" value={valeurs.id_indicateur} onChange={(e) => changer('id_indicateur', e.target.value)} erreur={erreurs.id_indicateur}>
          <option value="">Aucun (observation générale)</option>
          {indicateurs.map((indicateur) => (
            <option key={indicateur.id} value={indicateur.id}>
              {indicateur.code} — {indicateur.libelle}
            </option>
          ))}
        </Champ>
      </div>
      <Champ libelle="Texte" as="textarea" rows={4} value={valeurs.texte} onChange={(e) => changer('texte', e.target.value)} erreur={erreurs.texte} className="[&_textarea]:py-2.5" />
      <PiedFormulaire envoi={envoi} surAnnulation={surAnnulation} />
    </form>
  )
}
