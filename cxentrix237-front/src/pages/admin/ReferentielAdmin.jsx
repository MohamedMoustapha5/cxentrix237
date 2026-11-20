import { useState } from 'react'
import { api } from '../../api/client.js'
import { useDonnees } from '../../api/useDonnees.js'
import { Alerte, Badge, Bouton, Carte, CaseACocher, Chargement, Modale } from '../../components/ui.jsx'
import FormulaireIndicateur from './FormulaireIndicateur.jsx'
import { nombre } from './libelles.js'

function Ponderations({ module, surEnregistrement }) {
  const [valeurs, setValeurs] = useState(() => Object.fromEntries(module.ponderations.map((p) => [p.code_dimension, String(p.poids)])))
  const [erreur, setErreur] = useState(null)
  const [message, setMessage] = useState(null)
  const [envoi, setEnvoi] = useState(false)

  const total = Math.round(Object.values(valeurs).reduce((somme, valeur) => somme + (Number(valeur) || 0), 0) * 100) / 100
  const valide = Math.abs(total - 100) < 0.001

  async function enregistrer(evenement) {
    evenement.preventDefault()
    setEnvoi(true)
    setErreur(null)
    setMessage(null)
    try {
      await api(`/modules/${module.id}/ponderations`, {
        methode: 'PUT',
        corps: { ponderations: Object.fromEntries(Object.entries(valeurs).map(([code, valeur]) => [code, Number(valeur)])) },
      })
      setMessage('Pondérations enregistrées.')
      surEnregistrement()
    } catch (e) {
      setErreur(e.message)
    } finally {
      setEnvoi(false)
    }
  }

  return (
    <Carte titre="Pondération des dimensions" sousTitre={`${module.nom} · la somme doit faire 100 %`}>
      <form onSubmit={enregistrer} className="flex flex-col gap-2.5">
        <Alerte ton="succes">{message}</Alerte>
        <Alerte>{erreur}</Alerte>
        {module.ponderations.map((ponderation) => (
          <div key={ponderation.code_dimension} className="flex items-center gap-3">
            <Badge ton="marine">{ponderation.code_dimension}</Badge>
            <label htmlFor={`poids-${ponderation.code_dimension}`} className="flex-1 text-sm">
              {ponderation.libelle}
            </label>
            <div className="flex items-center gap-1.5">
              <input
                id={`poids-${ponderation.code_dimension}`}
                type="number"
                min="0"
                max="100"
                step="0.5"
                value={valeurs[ponderation.code_dimension]}
                onChange={(e) => setValeurs((precedentes) => ({ ...precedentes, [ponderation.code_dimension]: e.target.value }))}
                className="min-h-10 w-20 rounded-[10px] border border-champ px-2.5 text-right text-sm outline-none focus:border-marine focus:ring-2 focus:ring-marine/20"
              />
              <span className="text-sm text-texte">%</span>
            </div>
          </div>
        ))}
        <div className={`mt-1 flex items-center justify-between rounded-[10px] px-3 py-2.5 font-semibold ${valide ? 'bg-excellence-fond text-excellence' : 'bg-non-conforme-fond text-non-conforme'}`}>
          <span>Total</span>
          <span>{nombre(total)} %</span>
        </div>
        <div>
          <Bouton type="submit" disabled={!valide || envoi}>
            {envoi ? 'Enregistrement…' : 'Enregistrer les pondérations'}
          </Bouton>
        </div>
      </form>
    </Carte>
  )
}

function SeuilsStatut({ seuils }) {
  const plages = [
    { libelle: 'Excellence', plage: `${seuils.seuil_excellence} à 100`, ton: 'succes' },
    { libelle: 'Conforme', plage: `${seuils.seuil_conforme} à ${seuils.seuil_excellence - 1}`, ton: 'info' },
    { libelle: 'À surveiller', plage: `${seuils.seuil_non_conformite} à ${seuils.seuil_conforme - 1}`, ton: 'alerte' },
    { libelle: 'Non conforme', plage: `0 à ${seuils.seuil_non_conformite - 1}`, ton: 'danger' },
  ]

  return (
    <Carte titre="Seuils de statut" sousTitre="Appliqués à tous les indicateurs sauf seuil propre">
      <ul className="flex flex-col gap-2">
        {plages.map((plage) => (
          <li key={plage.libelle} className="flex items-center justify-between rounded-[10px] border border-bordure px-3 py-2.5">
            <Badge ton={plage.ton}>{plage.libelle}</Badge>
            <span className="text-sm font-semibold">{plage.plage}</span>
          </li>
        ))}
      </ul>
      <p className="text-xs text-texte">
        Le seuil de non-conformité se règle indicateur par indicateur. Modifier un seuil ne change pas les évaluations déjà clôturées.
      </p>
    </Carte>
  )
}

function objectifAffiche(indicateur) {
  if (indicateur.objectif === null) {
    return '—'
  }
  if (indicateur.cle_satisfaction === 'NPS') {
    return `${indicateur.objectif > 0 ? '+' : ''}${nombre(indicateur.objectif)}`
  }
  return `${nombre(indicateur.objectif)}${indicateur.unite ? ` ${indicateur.unite}` : ''}`.replace(' /4', '/4').replace(' %', ' %')
}

function Indicateurs({ module, dimensions }) {
  const { donnees, chargement, erreur, recharger } = useDonnees(`/modules/${module.id}/indicateurs`)
  const [afficherInactifs, setAfficherInactifs] = useState(false)
  const [modale, setModale] = useState(null)

  const indicateurs = donnees?.data ?? []
  const affiches = indicateurs.filter((indicateur) => afficherInactifs || indicateur.actif)

  return (
    <Carte
      titre={`Indicateurs du module ${module.nom.replace('CXENTRIX237 ', '')}`}
      sousTitre={`${indicateurs.length} indicateur(s) · ${affiches.length} affiché(s)`}
      actions={<Bouton onClick={() => setModale({})}>Ajouter un indicateur</Bouton>}
    >
      <CaseACocher libelle="Afficher les indicateurs désactivés" checked={afficherInactifs} onChange={(e) => setAfficherInactifs(e.target.checked)} />
      <Alerte>{erreur}</Alerte>
      {chargement && !donnees && <Chargement />}
      {donnees && indicateurs.length === 0 && <p className="text-sm text-texte">Aucun indicateur dans ce module pour l’instant.</p>}
      {affiches.length > 0 && (
        <div className="overflow-x-auto">
          <table className="w-full min-w-[760px] text-left text-sm">
            <thead className="text-xs tracking-wide text-texte uppercase">
              <tr>
                {['Code', 'Libellé', 'Dim.', 'Type', 'Sens', 'Objectif', 'Seuil', 'Source'].map((titre) => (
                  <th key={titre} className="py-2 pr-3 font-semibold">
                    {titre}
                  </th>
                ))}
                <th className="py-2 font-semibold">
                  <span className="sr-only">Modifier</span>
                </th>
              </tr>
            </thead>
            <tbody>
              {affiches.map((indicateur) => (
                <tr key={indicateur.id} className={`border-t border-bordure ${indicateur.actif ? '' : 'text-texte opacity-60'}`}>
                  <td className="py-2.5 pr-3 font-mono text-xs">{indicateur.code}</td>
                  <td className="py-2.5 pr-3">
                    {indicateur.libelle}
                    {!indicateur.actif && <span className="ml-2 text-xs">(désactivé)</span>}
                  </td>
                  <td className="py-2.5 pr-3">
                    <Badge ton="marine">{indicateur.dimension.code}</Badge>
                  </td>
                  <td className="py-2.5 pr-3">{indicateur.type.libelle}</td>
                  <td className="py-2.5 pr-3">{indicateur.sens.libelle}</td>
                  <td className="py-2.5 pr-3 whitespace-nowrap">{objectifAffiche(indicateur)}</td>
                  <td className="py-2.5 pr-3">{nombre(indicateur.seuil)}</td>
                  <td className="py-2.5 pr-3 text-texte">{indicateur.cle_satisfaction ? `QR Code (${indicateur.cle_satisfaction})` : indicateur.source ?? '—'}</td>
                  <td className="py-2.5 text-right">
                    <Bouton petit variante="secondaire" onClick={() => setModale({ indicateur })} aria-label={`Modifier ${indicateur.libelle}`}>
                      Modifier
                    </Bouton>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      <Modale titre={modale?.indicateur ? `Modifier ${modale.indicateur.code}` : 'Nouvel indicateur'} ouverte={modale !== null} surFermeture={() => setModale(null)} large>
        {modale && (
          <FormulaireIndicateur
            module={module}
            indicateur={modale.indicateur}
            dimensions={dimensions}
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

/** Écran « Référentiel d'indicateurs » (maquette 09). */
export default function ReferentielAdmin() {
  const { donnees, chargement, erreur, recharger } = useDonnees('/modules')
  const [idModule, setIdModule] = useState(null)

  if (chargement && !donnees) {
    return <Chargement />
  }
  if (erreur) {
    return <Alerte>{erreur}</Alerte>
  }

  const modules = donnees.data
  const module = modules.find((m) => m.id === idModule) ?? modules.find((m) => m.code === 'AVIATION') ?? modules[0]

  return (
    <div className="flex flex-col gap-5">
      <nav aria-label="Modules sectoriels" className="flex flex-wrap gap-2">
        {modules.map((m) => (
          <button
            key={m.id}
            type="button"
            onClick={() => setIdModule(m.id)}
            aria-current={m.id === module.id ? 'page' : undefined}
            className={`min-h-10 cursor-pointer rounded-full border px-4 text-sm font-semibold transition-colors ${
              m.id === module.id ? 'border-marine bg-marine text-white' : 'border-champ bg-white text-marine hover:border-marine'
            }`}
          >
            {m.nom}
            <span className="ml-1.5 text-xs opacity-75">({m.indicateurs_count})</span>
          </button>
        ))}
      </nav>

      <div className="grid gap-5 lg:grid-cols-2">
        <Ponderations key={`${module.id}-${module.ponderations.map((p) => p.poids).join()}`} module={module} surEnregistrement={recharger} />
        <SeuilsStatut seuils={donnees.seuils} />
      </div>

      <Indicateurs key={module.id} module={module} dimensions={donnees.dimensions} />
    </div>
  )
}
