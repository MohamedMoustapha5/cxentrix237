import { useState } from 'react'
import { Badge } from '../../components/ui.jsx'
import { nombre } from '../admin/libelles.js'
import { TON_STATUT } from './libelles.js'

const NOTES = [0, 1, 2, 3, 4]

function avecUnite(valeur, indicateur) {
  if (valeur === null || valeur === undefined) {
    return '—'
  }
  if (indicateur.cle_satisfaction === 'NPS') {
    return `${valeur > 0 ? '+' : ''}${nombre(valeur)}`
  }
  const unite = indicateur.unite ?? ''

  return unite === '%' || unite === '/4' ? `${nombre(valeur)}${unite === '%' ? ' %' : unite}` : `${nombre(valeur)} ${unite}`.trim()
}

function Objectif({ indicateur }) {
  if (indicateur.type.code === 'NOTE_0_4') {
    return <span>objectif {nombre(indicateur.objectif)}/4</span>
  }

  return (
    <span>
      objectif {indicateur.sens === 'INVERSE' ? '≤' : '≥'} {avecUnite(indicateur.objectif, indicateur)}
    </span>
  )
}

function Score({ indicateur }) {
  if (indicateur.non_applicable) {
    return <Badge>exclu</Badge>
  }
  if (indicateur.score === null) {
    return <span className="text-sm text-texte">—</span>
  }

  return (
    <span title={indicateur.statut?.libelle}>
      <Badge ton={TON_STATUT[indicateur.statut?.code] ?? 'neutre'}>{nombre(indicateur.score)}</Badge>
    </span>
  )
}

function boutonChoix(actif) {
  return `min-h-11 min-w-11 cursor-pointer rounded-[10px] border px-2.5 text-sm font-bold transition-colors disabled:cursor-not-allowed disabled:opacity-60 ${
    actif ? 'border-marine bg-marine text-white' : 'border-champ bg-white text-encre hover:border-marine'
  }`
}

/**
 * Un indicateur de la grille : notes 0-4 / N/A, valeur mesurée, ou valeur automatique (QR, plan d'action).
 * Chaque saisie est envoyée aussitôt ; le score revient recalculé par l'API.
 */
export default function LigneIndicateur({ indicateur, modifiable, satisfaction, planAction, surSaisie }) {
  const [erreur, setErreur] = useState(null)
  const [envoi, setEnvoi] = useState(false)
  const estNote = indicateur.type.code === 'NOTE_0_4'
  const automatique = indicateur.saisie !== 'MANUELLE'
  const actif = modifiable && !automatique && !envoi

  async function enregistrer(corps) {
    setEnvoi(true)
    setErreur(null)
    try {
      await surSaisie({ id_indicateur: indicateur.id, valeur: null, note: null, non_applicable: false, ...corps })
    } catch (e) {
      setErreur(e.message)
    } finally {
      setEnvoi(false)
    }
  }

  function quitterChamp(evenement) {
    const texte = evenement.target.value.trim().replace(',', '.')
    const valeur = texte === '' ? null : Number(texte)
    if (valeur !== indicateur.valeur && !Number.isNaN(valeur)) {
      enregistrer({ valeur })
    }
  }

  let origine = indicateur.source ?? ''
  if (indicateur.saisie === 'QR') {
    const resume = satisfaction[indicateur.cle_satisfaction]
    origine = `QR Code · ${resume.reponses} réponse(s)${resume.echantillon_suffisant ? '' : ' · échantillon insuffisant'}`
  } else if (indicateur.saisie === 'PLAN_ACTION') {
    origine = `Plan d’action · ${planAction.dans_les_delais}/${planAction.echues} action(s) dans les délais`
  }

  return (
    <div className="flex flex-col gap-2 border-t border-bordure py-3.5 first:border-t-0 first:pt-0">
      <div className="flex flex-wrap items-center gap-x-4 gap-y-3">
        <div className="flex min-w-[220px] flex-1 flex-col gap-0.5">
          <span className="text-xs text-texte">
            <span className="font-mono">{indicateur.code}</span> · {origine}
          </span>
          <span className="text-sm font-semibold text-encre">{indicateur.libelle}</span>
          <span className="text-xs text-texte">
            <Objectif indicateur={indicateur} /> · seuil {nombre(indicateur.seuil)}
          </span>
        </div>

        <div className="flex flex-wrap items-center gap-1.5" role="group" aria-label={indicateur.libelle}>
          {automatique && (
            <span className="rounded-[10px] bg-fond px-3 py-2 text-sm font-semibold">
              {avecUnite(indicateur.valeur, indicateur)} <span className="text-xs font-normal text-texte">auto</span>
            </span>
          )}
          {!automatique && estNote &&
            NOTES.map((note) => (
              <button
                key={note}
                type="button"
                disabled={!actif}
                aria-pressed={!indicateur.non_applicable && indicateur.note === note}
                onClick={() => enregistrer({ note })}
                className={boutonChoix(!indicateur.non_applicable && indicateur.note === note)}
              >
                {note}
              </button>
            ))}
          {!automatique && !estNote && (
            <label className="flex items-center gap-1.5 text-sm">
              <span className="sr-only">Valeur mesurée</span>
              <input
                key={`${indicateur.valeur}-${indicateur.non_applicable}`}
                type="number"
                inputMode="decimal"
                step="any"
                min={indicateur.bornes.min}
                max={indicateur.bornes.max}
                defaultValue={indicateur.non_applicable ? '' : (indicateur.valeur ?? '')}
                disabled={!actif || indicateur.non_applicable}
                onBlur={quitterChamp}
                onKeyDown={(e) => e.key === 'Enter' && e.currentTarget.blur()}
                aria-invalid={erreur ? true : undefined}
                className={`min-h-11 w-24 rounded-[10px] border bg-white px-2.5 text-right outline-none focus:border-marine focus:ring-2 focus:ring-marine/20 disabled:bg-fond ${
                  erreur ? 'border-non-conforme' : 'border-champ'
                }`}
              />
              <span className="w-8 text-texte">{indicateur.unite}</span>
            </label>
          )}
          {!automatique && (
            <button
              type="button"
              disabled={!actif}
              aria-pressed={indicateur.non_applicable}
              onClick={() => enregistrer({ non_applicable: !indicateur.non_applicable })}
              className={boutonChoix(indicateur.non_applicable)}
            >
              N/A
            </button>
          )}
        </div>

        <div className="w-20 text-right">
          <Score indicateur={indicateur} />
        </div>
      </div>
      {erreur && (
        <p role="alert" className="text-xs font-medium text-non-conforme">
          {erreur}
        </p>
      )}
    </div>
  )
}
