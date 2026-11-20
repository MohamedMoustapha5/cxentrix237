import { useSearchParams } from 'react-router'
import { useDonnees } from '../../api/useDonnees.js'
import Graphique from '../../components/Graphique.jsx'
import { Alerte, Badge, Carte, Chargement } from '../../components/ui.jsx'
import { nombre } from '../admin/libelles.js'
import { TON_STATUT } from '../evaluations/libelles.js'
import { COULEURS, couleurStatut, objectifIndicateur, valeurIndicateur } from './outils.js'
import BarreSelection from './Selection.jsx'
import { useSelection } from './useSelection.js'
import { Ecart } from './TableauDeBord.jsx'

const TONS_OBSERVATION = { CONSTAT: 'neutre', POINT_FORT: 'succes', RECOMMANDATION: 'alerte' }

function Indicateurs({ fiche }) {
  const precedent = fiche.precedente ? `vs ${fiche.precedente.libelle.split(' ')[0].toLowerCase()}` : 'Écart'

  return (
    <Carte titre={`${fiche.dimension.code} — ${fiche.dimension.libelle}`} sousTitre={`${fiche.indicateurs.length} indicateur(s) mesuré(s) en ${fiche.periode.libelle.toLowerCase()}`}>
      <div className="overflow-x-auto">
        <table className="w-full min-w-[760px] text-left text-sm">
          <thead className="text-xs tracking-wide text-texte uppercase">
            <tr>
              {['Code', 'Indicateur', 'Valeur', 'Objectif', 'Seuil', 'Score', 'Statut', precedent].map((titre) => (
                <th key={titre} className="py-2 pr-3 font-semibold">
                  {titre}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {fiche.indicateurs.map((ligne) => (
              <tr key={ligne.code} className="border-t border-bordure">
                <td className="py-2.5 pr-3 font-mono text-xs">{ligne.code}</td>
                <td className="py-2.5 pr-3">{ligne.libelle}</td>
                <td className="py-2.5 pr-3 font-semibold whitespace-nowrap">{valeurIndicateur(ligne)}</td>
                <td className="py-2.5 pr-3 whitespace-nowrap text-texte">{objectifIndicateur(ligne)}</td>
                <td className="py-2.5 pr-3 text-texte">{nombre(ligne.seuil)}</td>
                <td className="py-2.5 pr-3">
                  <div className="flex items-center gap-2">
                    <b className="w-10">{ligne.score === null ? '—' : nombre(ligne.score)}</b>
                    <div className="h-1.5 w-16 overflow-hidden rounded-full bg-fond">
                      <div className="h-full rounded-full" style={{ width: `${ligne.score ?? 0}%`, backgroundColor: couleurStatut(ligne.statut) }} />
                    </div>
                  </div>
                </td>
                <td className="py-2.5 pr-3">{ligne.statut ? <Badge ton={TON_STATUT[ligne.statut.code]}>{ligne.statut.libelle}</Badge> : <Badge>Exclu</Badge>}</td>
                <td className="py-2.5 pr-3 whitespace-nowrap">
                  <Ecart valeur={ligne.ecart} />
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Carte>
  )
}

/** Écran 2 — Détail d'une dimension (CDC §8.2, maquette 03). */
export default function Dimensions() {
  const selection = useSelection()
  const [parametres, setParametres] = useSearchParams()
  const code = parametres.get('code') ?? 'D1'
  const { donnees, chargement, erreur } = useDonnees(selection.site ? `/sites/${selection.site.id}/dimensions/${code}${selection.requete}` : null)
  const fiche = donnees?.data

  if (!selection.site) {
    return <Alerte>Aucun site à afficher pour ce client.</Alerte>
  }

  function choisirDimension(nouveauCode) {
    const suivants = new URLSearchParams(parametres)
    suivants.set('code', nouveauCode)
    setParametres(suivants)
  }

  const scores = fiche?.indicateurs.filter((ligne) => ligne.score !== null) ?? []

  return (
    <div className="flex flex-col gap-5">
      <BarreSelection selection={selection} donnees={fiche} />
      <Alerte>{erreur}</Alerte>
      {chargement && !fiche && <Chargement />}
      {fiche && !fiche.evaluation && <p className="text-sm text-texte">Aucune évaluation publiée pour ce site.</p>}

      {fiche?.evaluation && (
        <>
          <nav aria-label="Dimensions" className="flex flex-wrap gap-2">
            {fiche.onglets.map((onglet) => (
              <button
                key={onglet.code}
                type="button"
                onClick={() => choisirDimension(onglet.code)}
                aria-current={onglet.code === fiche.dimension.code ? 'page' : undefined}
                className={`flex min-h-10 cursor-pointer items-center gap-2 rounded-full border px-4 text-sm font-semibold ${
                  onglet.code === fiche.dimension.code ? 'border-marine bg-marine text-white' : 'border-champ bg-white text-marine hover:border-marine'
                }`}
              >
                {onglet.code} · {onglet.score === null ? '—' : nombre(onglet.score)}
                <span className="size-2 rounded-full" style={{ backgroundColor: couleurStatut(onglet.statut) }} />
              </button>
            ))}
          </nav>

          <div className="grid gap-4 sm:grid-cols-3">
            <Carte>
              <span className="text-[13px] font-semibold text-texte">Score de la dimension</span>
              <span className="font-titre text-[34px] leading-none font-extrabold">{fiche.score === null ? '—' : nombre(fiche.score)}</span>
              <div className="flex flex-wrap items-center gap-2">
                {fiche.statut && <Badge ton={TON_STATUT[fiche.statut.code]}>{fiche.statut.libelle}</Badge>}
                <Ecart valeur={fiche.ecart} />
              </div>
            </Carte>
            <Carte>
              <span className="text-[13px] font-semibold text-texte">Poids dans le score global</span>
              <span className="font-titre text-[34px] leading-none font-extrabold">{nombre(fiche.poids)} %</span>
              <span className="text-sm text-texte">{fiche.contribution === null ? 'Dimension exclue ce mois-ci' : `Contribution : ${nombre(fiche.contribution)} points`}</span>
            </Carte>
            <Carte>
              <span className="text-[13px] font-semibold text-texte">Indicateurs</span>
              <span className="font-titre text-[34px] leading-none font-extrabold">{fiche.compteurs.indicateurs}</span>
              <span className="text-sm text-texte">
                {fiche.compteurs.conformes_ou_plus} conforme(s) ou plus · {fiche.compteurs.non_conformes} non conforme(s)
              </span>
            </Carte>
          </div>

          <Indicateurs fiche={fiche} />

          <div className="grid gap-5 lg:grid-cols-2">
            <Carte titre="Score par indicateur" sousTitre={`Ligne rouge : seuil minimal ${nombre(scores[0]?.seuil ?? 55)} / 100`}>
              <Graphique
                type="bar"
                hauteur={Math.max(160, scores.length * 44)}
                libelle={`Scores des indicateurs de ${fiche.dimension.code}`}
                donnees={{
                  labels: scores.map((ligne) => (ligne.libelle.length > 42 ? `${ligne.libelle.slice(0, 40)}…` : ligne.libelle)),
                  datasets: [{ data: scores.map((ligne) => ligne.score), backgroundColor: scores.map((ligne) => couleurStatut(ligne.statut)), borderRadius: 6, barThickness: 18 }],
                }}
                options={{
                  indexAxis: 'y',
                  scales: { x: { min: 0, max: 100 } },
                  plugins: { legend: { display: false }, ligneSeuil: { valeur: scores[0]?.seuil ?? 55, axe: 'x' } },
                }}
              />
            </Carte>
            <Carte titre="Évolution mensuelle" sousTitre={`Score de ${fiche.dimension.code} sur les derniers mois évalués`}>
              <Graphique
                type="line"
                hauteur={220}
                libelle={`Évolution du score de ${fiche.dimension.code}`}
                donnees={{
                  labels: fiche.evolution.map((point) => point.libelle),
                  datasets: [{ data: fiche.evolution.map((point) => point.score), borderColor: COULEURS.marine, pointBackgroundColor: COULEURS.accent, tension: 0.3, pointRadius: 4 }],
                }}
                options={{ scales: { y: { min: 0, max: 100 } }, plugins: { legend: { display: false }, ligneSeuil: { valeur: 55 } } }}
              />
            </Carte>
          </div>

          <Carte titre="Observations et recommandations" sousTitre="Rédigées par le consultant RTA lors de l’évaluation">
            {fiche.observations.length === 0 && <p className="text-sm text-texte">Aucune observation sur cette dimension ce mois-ci.</p>}
            <ul className="flex flex-col gap-3">
              {fiche.observations.map((observation) => (
                <li key={observation.id} className="flex flex-col gap-1">
                  <span className="flex items-center gap-2 text-xs text-texte">
                    <Badge ton={TONS_OBSERVATION[observation.type.code]}>{observation.type.libelle}</Badge>
                    <span className="font-mono">{observation.indicateur}</span>
                  </span>
                  <p className="text-sm">{observation.texte}</p>
                </li>
              ))}
            </ul>
          </Carte>
        </>
      )}
    </div>
  )
}
