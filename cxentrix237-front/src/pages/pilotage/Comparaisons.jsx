import { useState } from 'react'
import { useDonnees } from '../../api/useDonnees.js'
import Graphique from '../../components/Graphique.jsx'
import { Alerte, Badge, Carte, Chargement } from '../../components/ui.jsx'
import { nombre } from '../admin/libelles.js'
import { TON_STATUT } from '../evaluations/libelles.js'
import { COULEURS_DIMENSIONS, couleurStatut } from './outils.js'
import BarreSelection from './Selection.jsx'
import { useSelection } from './useSelection.js'
import { Ecart } from './TableauDeBord.jsx'

const VUES = [
  { code: 'mois', libelle: 'Mois par mois' },
  { code: 'trimestres', libelle: 'Trimestre par trimestre' },
  { code: 'sites', libelle: 'Entre sites' },
]

const CODES_DIMENSIONS = ['D1', 'D2', 'D3', 'D4', 'D5']

function Valeur({ score }) {
  return score === null || score === undefined ? <span className="text-texte">—</span> : <b style={{ color: score < 55 ? couleurStatut({ code: 'NON_CONFORME' }) : undefined }}>{nombre(score)}</b>
}

function ParMois({ mois }) {
  return (
    <>
      <Carte titre="Évolution mois par mois" sousTitre="Scores sur 100 ; ligne rouge pointillée : seuil de non-conformité (55)">
        <Graphique
          type="line"
          hauteur={300}
          libelle="Évolution mensuelle des dimensions et du score global"
          donnees={{
            labels: mois.colonnes.map((colonne) => `${colonne.libelle}${colonne.provisoire ? ' *' : ''}`),
            datasets: mois.lignes.map((ligne) => ({
              label: ligne.code === 'GLOBAL' ? 'Score global' : ligne.code,
              data: ligne.valeurs,
              borderColor: COULEURS_DIMENSIONS[ligne.code],
              backgroundColor: COULEURS_DIMENSIONS[ligne.code],
              borderWidth: ligne.code === 'GLOBAL' ? 3.5 : 2,
              tension: 0.3,
              spanGaps: true,
            })),
          }}
          options={{ scales: { y: { min: 0, max: 100 } }, plugins: { legend: { position: 'bottom' }, ligneSeuil: { valeur: 55 } } }}
        />
      </Carte>
      <Carte titre="Tableau mensuel" sousTitre="* évaluation non clôturée : scores provisoires">
        <div className="overflow-x-auto">
          <table className="w-full min-w-[640px] text-left text-sm">
            <thead className="text-xs tracking-wide text-texte uppercase">
              <tr>
                <th className="py-2 pr-3 font-semibold">Dimension</th>
                {mois.colonnes.map((colonne) => (
                  <th key={colonne.id_periode} className="py-2 pr-3 font-semibold">
                    {colonne.libelle}
                    {colonne.provisoire ? ' *' : ''}
                  </th>
                ))}
                <th className="py-2 font-semibold">Écart vs mois précédent</th>
              </tr>
            </thead>
            <tbody>
              {mois.lignes.map((ligne) => (
                <tr key={ligne.code} className={`border-t border-bordure ${ligne.code === 'GLOBAL' ? 'bg-fond font-semibold' : ''}`}>
                  <td className="py-2.5 pr-3">
                    {ligne.code !== 'GLOBAL' && <Badge ton="marine">{ligne.code}</Badge>} {ligne.libelle}
                  </td>
                  {ligne.valeurs.map((valeur, index) => (
                    <td key={mois.colonnes[index].id_periode} className="py-2.5 pr-3">
                      <Valeur score={valeur} />
                    </td>
                  ))}
                  <td className="py-2.5">
                    <Ecart valeur={ligne.ecart} />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </Carte>
    </>
  )
}

function ParTrimestre({ trimestres }) {
  return (
    <>
      <Carte titre="Comparaison trimestrielle" sousTitre="Moyenne simple des mois évalués de chaque trimestre">
        <Graphique
          type="bar"
          hauteur={300}
          libelle="Scores moyens par trimestre et par dimension"
          donnees={{
            labels: trimestres.map((t) => t.libelle),
            datasets: [
              ...CODES_DIMENSIONS.map((code) => ({ label: code, data: trimestres.map((t) => t.dimensions[code]), backgroundColor: COULEURS_DIMENSIONS[code], borderRadius: 4 })),
              { label: 'Score global', data: trimestres.map((t) => t.score_global), backgroundColor: COULEURS_DIMENSIONS.GLOBAL, borderRadius: 4 },
            ],
          }}
          options={{ scales: { y: { min: 0, max: 100 } }, plugins: { legend: { position: 'bottom' }, ligneSeuil: { valeur: 55 } } }}
        />
      </Carte>
      <Carte titre="Tableau trimestriel">
        <div className="overflow-x-auto">
          <table className="w-full min-w-[640px] text-left text-sm">
            <thead className="text-xs tracking-wide text-texte uppercase">
              <tr>
                {['Trimestre', 'Mois évalués', ...CODES_DIMENSIONS, 'Score global', 'Écart'].map((titre) => (
                  <th key={titre} className="py-2 pr-3 font-semibold">
                    {titre}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {trimestres.map((trimestre) => (
                <tr key={trimestre.libelle} className="border-t border-bordure">
                  <td className="py-2.5 pr-3 font-semibold">{trimestre.libelle}</td>
                  <td className="py-2.5 pr-3 text-xs text-texte">{trimestre.mois_evalues.join(', ')}</td>
                  {CODES_DIMENSIONS.map((code) => (
                    <td key={code} className="py-2.5 pr-3">
                      <Valeur score={trimestre.dimensions[code]} />
                    </td>
                  ))}
                  <td className="py-2.5 pr-3">
                    <span className="flex items-center gap-2">
                      <Valeur score={trimestre.score_global} />
                      {trimestre.statut && <Badge ton={TON_STATUT[trimestre.statut.code]}>{trimestre.statut.libelle}</Badge>}
                    </span>
                  </td>
                  <td className="py-2.5 pr-3">
                    <Ecart valeur={trimestre.ecart} />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </Carte>
    </>
  )
}

function ParSite({ sites, periode }) {
  const evalues = sites.filter((site) => site.score_global !== null)

  return (
    <Carte titre={`Comparaison entre sites — ${periode.libelle}`} sousTitre="Sites du même client évalués sur le même mois">
      {evalues.length > 1 && (
        <Graphique
          type="bar"
          hauteur={Math.max(180, evalues.length * 50)}
          libelle="Score global par site"
          donnees={{
            labels: evalues.map((site) => site.nom_site),
            datasets: [{ data: evalues.map((site) => site.score_global), backgroundColor: evalues.map((site) => couleurStatut(site.statut)), borderRadius: 6, barThickness: 22 }],
          }}
          options={{ indexAxis: 'y', scales: { x: { min: 0, max: 100 } }, plugins: { legend: { display: false }, ligneSeuil: { valeur: 55, axe: 'x' } } }}
        />
      )}
      <div className="overflow-x-auto">
        <table className="w-full min-w-[640px] text-left text-sm">
          <thead className="text-xs tracking-wide text-texte uppercase">
            <tr>
              {['Site', ...CODES_DIMENSIONS, 'Score global'].map((titre) => (
                <th key={titre} className="py-2 pr-3 font-semibold">
                  {titre}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {sites.map((site) => (
              <tr key={site.id} className="border-t border-bordure">
                <td className="py-2.5 pr-3 font-semibold">
                  {site.nom_site}
                  {site.provisoire && <span className="ml-1 text-xs font-normal text-texte">(provisoire)</span>}
                </td>
                {CODES_DIMENSIONS.map((code) => (
                  <td key={code} className="py-2.5 pr-3">
                    <Valeur score={site.dimensions[code]} />
                  </td>
                ))}
                <td className="py-2.5 pr-3">{site.score_global === null ? <span className="text-texte">Pas d’évaluation ce mois-ci</span> : <Valeur score={site.score_global} />}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {sites.length === 1 && <p className="text-sm text-texte">Ce client n’a qu’un site : la comparaison s’enrichira dès qu’un deuxième site sera évalué.</p>}
    </Carte>
  )
}

/** Écran 4 — Comparaisons (CDC §8.2, maquette 05). */
export default function Comparaisons() {
  const selection = useSelection()
  const { donnees, chargement, erreur } = useDonnees(selection.site ? `/sites/${selection.site.id}/comparaisons${selection.requete}` : null)
  const [vue, setVue] = useState('mois')
  const fiche = donnees?.data

  if (!selection.site) {
    return <Alerte>Aucun site à afficher pour ce client.</Alerte>
  }

  return (
    <div className="flex flex-col gap-5">
      <BarreSelection selection={selection} donnees={fiche} />
      <Alerte>{erreur}</Alerte>
      {chargement && !fiche && <Chargement />}
      {fiche && !fiche.evaluation && <p className="text-sm text-texte">Aucune évaluation publiée pour ce site.</p>}

      {fiche?.evaluation && (
        <>
          <nav aria-label="Type de comparaison" className="flex flex-wrap gap-2">
            {VUES.map((v) => (
              <button
                key={v.code}
                type="button"
                aria-pressed={vue === v.code}
                onClick={() => setVue(v.code)}
                className={`min-h-10 cursor-pointer rounded-full border px-4 text-sm font-semibold ${
                  vue === v.code ? 'border-marine bg-marine text-white' : 'border-champ bg-white text-marine hover:border-marine'
                }`}
              >
                {v.libelle}
              </button>
            ))}
          </nav>

          {vue === 'mois' && <ParMois mois={fiche.mois} />}
          {vue === 'trimestres' && <ParTrimestre trimestres={fiche.trimestres} />}
          {vue === 'sites' && <ParSite sites={fiche.sites} periode={fiche.periode} />}

          {fiche.lecture.length > 0 && (
            <Carte titre="Lecture des résultats" sousTitre="Synthèse automatique, à commenter par le consultant">
              <ul className="flex list-disc flex-col gap-1.5 pl-5 text-sm">
                {fiche.lecture.map((phrase) => (
                  <li key={phrase}>{phrase}</li>
                ))}
              </ul>
            </Carte>
          )}
        </>
      )}
    </div>
  )
}
