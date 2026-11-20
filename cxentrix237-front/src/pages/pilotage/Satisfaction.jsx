import { useState } from 'react'
import { useDonnees } from '../../api/useDonnees.js'
import Graphique from '../../components/Graphique.jsx'
import { Alerte, Badge, Carte, Chargement } from '../../components/ui.jsx'
import { COULEURS, dateCourte, valeurSatisfaction } from './outils.js'
import BarreSelection from './Selection.jsx'
import { useSelection } from './useSelection.js'

const INDICATEURS = [
  { cle: 'CSAT', titre: 'CSAT — satisfaction', aide: 'Réponses 4 ou 5 sur 5' },
  { cle: 'NPS', titre: 'NPS — recommandation', aide: '% promoteurs − % détracteurs' },
  { cle: 'CES', titre: 'CES — facilité', aide: 'Réponses 5 à 7 sur 7' },
]

const TONALITES = [
  { code: 'tous', libelle: 'Tous' },
  { code: 'positif', libelle: 'Positifs', ton: 'succes' },
  { code: 'neutre', libelle: 'Neutres', ton: 'neutre' },
  { code: 'negatif', libelle: 'Négatifs', ton: 'danger' },
]

function atteint(valeur, objectif) {
  return valeur !== null && objectif !== undefined && objectif !== null && valeur >= objectif
}

/** Écran 3 — Satisfaction client (CDC §8.2, maquette 04). */
export default function Satisfaction() {
  const selection = useSelection()
  const { donnees, chargement, erreur } = useDonnees(selection.site ? `/sites/${selection.site.id}/satisfaction${selection.requete}` : null)
  const [tonalite, setTonalite] = useState('tous')
  const fiche = donnees?.data

  if (!selection.site) {
    return <Alerte>Aucun site à afficher pour ce client.</Alerte>
  }

  const commentaires = (fiche?.commentaires ?? []).filter((c) => tonalite === 'tous' || c.tonalite === tonalite)
  const totalNps = fiche ? fiche.repartition_nps.promoteurs + fiche.repartition_nps.passifs + fiche.repartition_nps.detracteurs : 0

  return (
    <div className="flex flex-col gap-5">
      <BarreSelection selection={selection} donnees={fiche} />
      <Alerte>{erreur}</Alerte>
      {chargement && !fiche && <Chargement />}

      {fiche?.resume && (
        <>
          <div className="grid gap-4 sm:grid-cols-3">
            {INDICATEURS.map(({ cle, titre, aide }) => {
              const resume = fiche.resume[cle]
              const objectif = fiche.objectifs?.[cle]

              return (
                <Carte key={cle}>
                  <span className="text-[13px] font-semibold text-texte">{titre}</span>
                  <span className="font-titre text-[36px] leading-none font-extrabold">{valeurSatisfaction(cle, resume.valeur)}</span>
                  <div className="flex flex-wrap items-center gap-2">
                    {objectif !== undefined && (
                      <Badge ton={atteint(resume.valeur, objectif) ? 'succes' : 'alerte'}>objectif ≥ {valeurSatisfaction(cle, objectif)}</Badge>
                    )}
                    {resume.reponses > 0 && !resume.echantillon_suffisant && <Badge ton="alerte">Échantillon insuffisant</Badge>}
                  </div>
                  <span className="text-xs text-texte">
                    {resume.reponses} réponse(s) en {fiche.periode.libelle.toLowerCase()} · {aide}
                  </span>
                </Carte>
              )
            })}
          </div>

          <div className="grid gap-5 lg:grid-cols-3">
            <Carte titre="Répartition NPS" sousTitre={`${totalNps} réponse(s)`}>
              <Graphique
                type="doughnut"
                hauteur={200}
                libelle="Répartition des promoteurs, passifs et détracteurs"
                donnees={{
                  labels: ['Promoteurs (9-10)', 'Passifs (7-8)', 'Détracteurs (0-6)'],
                  datasets: [
                    {
                      data: [fiche.repartition_nps.promoteurs, fiche.repartition_nps.passifs, fiche.repartition_nps.detracteurs],
                      backgroundColor: [COULEURS.EXCELLENCE, '#9aa4c7', COULEURS.NON_CONFORME],
                      borderWidth: 0,
                    },
                  ],
                }}
                options={{ cutout: '62%', plugins: { legend: { position: 'bottom' } } }}
              />
            </Carte>
            <Carte titre="Répartition CSAT" sousTitre="Nombre de réponses par note (1 = très déçu, 5 = ravi)">
              <Graphique
                type="bar"
                hauteur={200}
                libelle="Nombre de réponses par note de satisfaction"
                donnees={{
                  labels: ['1', '2', '3', '4', '5'],
                  datasets: [
                    {
                      data: Object.values(fiche.repartition_csat),
                      backgroundColor: [COULEURS.NON_CONFORME, COULEURS.A_SURVEILLER, '#9aa4c7', COULEURS.CONFORME, COULEURS.EXCELLENCE],
                      borderRadius: 6,
                    },
                  ],
                }}
                options={{ scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }, plugins: { legend: { display: false } } }}
              />
            </Carte>
            <Carte titre="Évolution sur 6 mois" sousTitre="CSAT et CES en %, NPS sur l’axe de droite">
              <Graphique
                type="line"
                hauteur={200}
                libelle="Évolution mensuelle du CSAT, du NPS et du CES"
                donnees={{
                  labels: fiche.evolution.map((mois) => mois.libelle),
                  datasets: [
                    { label: 'CSAT', data: fiche.evolution.map((m) => m.CSAT), borderColor: COULEURS.marine, backgroundColor: COULEURS.marine, tension: 0.3, spanGaps: true },
                    { label: 'CES', data: fiche.evolution.map((m) => m.CES), borderColor: '#0e7c86', backgroundColor: '#0e7c86', tension: 0.3, spanGaps: true },
                    { label: 'NPS', data: fiche.evolution.map((m) => m.NPS), borderColor: COULEURS.accent, backgroundColor: COULEURS.accent, tension: 0.3, spanGaps: true, yAxisID: 'nps', borderDash: [6, 4] },
                  ],
                }}
                options={{
                  scales: {
                    y: { min: 0, max: 100, title: { display: true, text: '%' } },
                    nps: { position: 'right', min: -100, max: 100, grid: { drawOnChartArea: false }, title: { display: true, text: 'NPS' } },
                  },
                  plugins: { legend: { position: 'bottom' } },
                }}
              />
            </Carte>
          </div>

          <Carte titre="Par point de contact" sousTitre="Échantillon fiable à partir de 30 réponses dans le mois">
            <div className="overflow-x-auto">
              <table className="w-full min-w-[560px] text-left text-sm">
                <thead className="text-xs tracking-wide text-texte uppercase">
                  <tr>
                    {['Point de contact', 'Réponses', 'CSAT', 'NPS', 'CES', 'Échantillon'].map((titre) => (
                      <th key={titre} className="py-2 pr-3 font-semibold">
                        {titre}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {fiche.par_point.map((point) => (
                    <tr key={point.id} className="border-t border-bordure">
                      <td className="py-2.5 pr-3 font-semibold">{point.libelle}</td>
                      <td className="py-2.5 pr-3">{point.CSAT.reponses}</td>
                      <td className="py-2.5 pr-3">{valeurSatisfaction('CSAT', point.CSAT.valeur)}</td>
                      <td className="py-2.5 pr-3">{valeurSatisfaction('NPS', point.NPS.valeur)}</td>
                      <td className="py-2.5 pr-3">{valeurSatisfaction('CES', point.CES.valeur)}</td>
                      <td className="py-2.5 pr-3">
                        {point.CSAT.reponses === 0 ? <Badge>Aucune réponse</Badge> : point.CSAT.echantillon_suffisant ? <Badge ton="succes">Suffisant</Badge> : <Badge ton="alerte">Insuffisant</Badge>}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </Carte>

          <Carte
            titre="Commentaires clients"
            sousTitre="Positif : NPS 9-10 · neutre : 7-8 · négatif : 0-6"
            actions={
              <div className="flex flex-wrap gap-1.5">
                {TONALITES.map((t) => (
                  <button
                    key={t.code}
                    type="button"
                    aria-pressed={tonalite === t.code}
                    onClick={() => setTonalite(t.code)}
                    className={`min-h-9 cursor-pointer rounded-full border px-3 text-[13px] font-semibold ${
                      tonalite === t.code ? 'border-marine bg-marine text-white' : 'border-champ bg-white text-marine hover:border-marine'
                    }`}
                  >
                    {t.libelle} ({t.code === 'tous' ? fiche.commentaires.length : fiche.tonalites[t.code]})
                  </button>
                ))}
              </div>
            }
          >
            {commentaires.length === 0 && <p className="text-sm text-texte">Aucun commentaire pour ce filtre.</p>}
            <ul className="flex flex-col">
              {commentaires.map((commentaire) => (
                <li key={commentaire.id} className="flex flex-col gap-1 border-t border-bordure py-3 first:border-t-0 first:pt-0">
                  <span className="flex flex-wrap items-center gap-2 text-xs text-texte">
                    <Badge ton={TONALITES.find((t) => t.code === commentaire.tonalite).ton}>{TONALITES.find((t) => t.code === commentaire.tonalite).libelle.slice(0, -1)}</Badge>
                    {commentaire.point} · {dateCourte(commentaire.date)} · NPS {commentaire.nps}/10
                  </span>
                  <p className="text-sm">« {commentaire.texte} »</p>
                </li>
              ))}
            </ul>
          </Carte>
        </>
      )}
    </div>
  )
}
