import { api } from '../../api/client.js'
import { useFormulaire } from '../../api/useFormulaire.js'
import { Alerte, CaseACocher, Champ, PiedFormulaire } from '../../components/ui.jsx'
import { CLES_SATISFACTION, SENS_INDICATEUR, TYPES_INDICATEUR } from './libelles.js'

/** Création ou modification d'un indicateur, de son objectif et de son seuil. */
export default function FormulaireIndicateur({ module, indicateur, dimensions, surEnregistrement, surAnnulation }) {
  const { valeurs, changer, erreurs, message, envoi, soumettre } = useFormulaire({
    code: indicateur?.code ?? '',
    libelle: indicateur?.libelle ?? '',
    id_dimension: indicateur?.dimension.id ?? dimensions[0]?.id ?? '',
    type: indicateur?.type.code ?? 'TAUX',
    sens: indicateur?.sens.code ?? 'NORMAL',
    unite: indicateur?.unite ?? '',
    objectif: indicateur?.objectif ?? '',
    seuil: indicateur?.seuil ?? 55,
    poids: indicateur?.poids ?? 1,
    source: indicateur?.source ?? '',
    cle_satisfaction: indicateur?.cle_satisfaction ?? '',
    actif: indicateur?.actif ?? true,
  })

  const estNote = valeurs.type === 'NOTE_0_4'

  async function envoyer(evenement) {
    evenement.preventDefault()
    const reponse = await soumettre((donnees) =>
      api(indicateur ? `/indicateurs/${indicateur.id}` : `/modules/${module.id}/indicateurs`, {
        methode: indicateur ? 'PUT' : 'POST',
        corps: {
          ...donnees,
          id_dimension: Number(donnees.id_dimension),
          objectif: donnees.objectif === '' ? null : Number(donnees.objectif),
          seuil: Number(donnees.seuil),
          poids: Number(donnees.poids),
          cle_satisfaction: donnees.type === 'SATISFACTION' && donnees.cle_satisfaction !== '' ? donnees.cle_satisfaction : null,
        },
      }),
    )
    if (reponse) {
      surEnregistrement()
    }
  }

  return (
    <form onSubmit={envoyer} noValidate className="flex flex-col gap-4">
      <Alerte>{message}</Alerte>
      <div className="grid gap-4 sm:grid-cols-[140px_1fr]">
        <Champ libelle="Code" value={valeurs.code} onChange={(e) => changer('code', e.target.value)} erreur={erreurs.code} placeholder="AV-D1-06" />
        <Champ libelle="Libellé" value={valeurs.libelle} onChange={(e) => changer('libelle', e.target.value)} erreur={erreurs.libelle} />
      </div>
      <div className="grid gap-4 sm:grid-cols-3">
        <Champ libelle="Dimension" as="select" value={valeurs.id_dimension} onChange={(e) => changer('id_dimension', e.target.value)} erreur={erreurs.id_dimension}>
          {dimensions.map((dimension) => (
            <option key={dimension.id} value={dimension.id}>
              {dimension.code} — {dimension.libelle}
            </option>
          ))}
        </Champ>
        <Champ libelle="Type" as="select" value={valeurs.type} onChange={(e) => changer('type', e.target.value)} erreur={erreurs.type}>
          {TYPES_INDICATEUR.map((type) => (
            <option key={type.code} value={type.code}>
              {type.libelle}
            </option>
          ))}
        </Champ>
        <Champ libelle="Sens" as="select" value={valeurs.sens} onChange={(e) => changer('sens', e.target.value)} erreur={erreurs.sens} disabled={estNote}>
          {SENS_INDICATEUR.map((sens) => (
            <option key={sens.code} value={sens.code}>
              {sens.libelle}
            </option>
          ))}
        </Champ>
      </div>
      <div className="grid gap-4 sm:grid-cols-4">
        <Champ
          libelle={estNote ? 'Objectif (note)' : 'Objectif'}
          type="number"
          step="0.01"
          value={valeurs.objectif}
          onChange={(e) => changer('objectif', e.target.value)}
          erreur={erreurs.objectif}
        />
        <Champ libelle="Unité" value={valeurs.unite} onChange={(e) => changer('unite', e.target.value)} erreur={erreurs.unite} placeholder="%, min, /4" />
        <Champ
          libelle="Seuil (score /100)"
          type="number"
          min="0"
          max="100"
          value={valeurs.seuil}
          onChange={(e) => changer('seuil', e.target.value)}
          erreur={erreurs.seuil}
          aide="Sous ce score : non conforme"
        />
        <Champ libelle="Poids" type="number" step="0.5" min="0" value={valeurs.poids} onChange={(e) => changer('poids', e.target.value)} erreur={erreurs.poids} aide="Dans sa dimension" />
      </div>
      <div className="grid gap-4 sm:grid-cols-2">
        <Champ libelle="Source" value={valeurs.source} onChange={(e) => changer('source', e.target.value)} erreur={erreurs.source} placeholder="Observation, Check-list, Registre…" />
        {valeurs.type === 'SATISFACTION' && (
          <Champ
            libelle="Alimenté par le questionnaire QR"
            as="select"
            value={valeurs.cle_satisfaction}
            onChange={(e) => changer('cle_satisfaction', e.target.value)}
            erreur={erreurs.cle_satisfaction}
          >
            <option value="">Non — valeur saisie</option>
            {CLES_SATISFACTION.map((cle) => (
              <option key={cle.code} value={cle.code}>
                {cle.libelle}
              </option>
            ))}
          </Champ>
        )}
      </div>
      {indicateur && (
        <CaseACocher
          libelle="Indicateur actif (un indicateur désactivé n’est plus évalué mais reste dans l’historique)"
          checked={valeurs.actif}
          onChange={(e) => changer('actif', e.target.checked)}
          erreur={erreurs.actif}
        />
      )}
      <p className="text-xs text-texte">Les modifications ne changent pas les évaluations déjà clôturées.</p>
      <PiedFormulaire envoi={envoi} surAnnulation={surAnnulation} libelle={indicateur ? 'Enregistrer' : 'Ajouter l’indicateur'} />
    </form>
  )
}
