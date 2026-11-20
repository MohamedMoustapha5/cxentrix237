import { Link } from 'react-router'
import { useDonnees } from '../../api/useDonnees.js'
import { useAuth } from '../../auth/useAuth.js'
import Graphique from '../../components/Graphique.jsx'
import { Alerte, Badge, Carte, Chargement } from '../../components/ui.jsx'
import { nombre } from '../admin/libelles.js'
import { TON_STATUT } from '../evaluations/libelles.js'
import { COULEURS, couleurStatut, dateCourte, ecartTexte, objectifIndicateur, valeurIndicateur, valeurSatisfaction } from './outils.js'
import BarreSelection from './Selection.jsx'
import { useSelection } from './useSelection.js'

const COULEURS_ACTIONS = { VERIFIEE: COULEURS.EXCELLENCE, REALISEE: '#3f7fd0', EN_COURS: COULEURS.CONFORME, A_FAIRE: '#9aa4c7', EN_RETARD: COULEURS.NON_CONFORME }

export function Ecart({ valeur, reference }) {
  const texte = ecartTexte(valeur)
  if (texte === null) {
    return null
  }
  const ton = valeur > 0 ? 'text-excellence' : valeur < 0 ? 'text-non-conforme' : 'text-texte'

  return (
    <span className={`text-sm font-semibold ${ton}`}>
      {valeur > 0 ? '▲' : valeur < 0 ? '▼' : '■'} {texte}
      {reference && <span className="font-normal text-texte"> {reference}</span>}
    </span>
  )
}

function Jauge({ score, statut }) {
  const valeur = score ?? 0

  return (
    <div className="relative mx-auto w-full max-w-72">
      <Graphique
        type="doughnut"
        hauteur={160}
        libelle={`Score global ${nombre(score)} sur 100`}
        donnees={{ datasets: [{ data: [valeur, 100 - valeur], backgroundColor: [couleurStatut(statut), COULEURS.bordure], borderWidth: 0 }] }}
        options={{ rotation: -90, circumference: 180, cutout: '76%', plugins: { legend: { display: false }, tooltip: { enabled: false } }, animation: { duration: 600 } }}
      />
      <div className="absolute inset-x-0 bottom-1 flex flex-col items-center">
        <span className="font-titre text-[44px] leading-none font-extrabold text-encre">{nombre(score)}</span>
        <span className="text-xs text-texte">sur 100</span>
      </div>
    </div>
  )
}

function ScoreGlobal({ donnees }) {
  const { precedente } = donnees

  return (
    <Carte titre="Score global de performance" actions={donnees.statut_global && <Badge ton={TON_STATUT[donnees.statut_global.code]}>{donnees.statut_global.libelle}</Badge>}>
      <Jauge score={donnees.score_global} statut={donnees.statut_global} />
      <p className="text-center">
        {precedente ? (
          <Ecart valeur={donnees.ecart} reference={`par rapport à ${precedente.libelle.toLowerCase()} (${nombre(precedente.score_global)})`} />
        ) : (
          <span className="text-sm text-texte">Première évaluation : pas encore de comparaison.</span>
        )}
      </p>
      <div className="flex flex-wrap justify-center gap-1.5 text-xs">
        <Badge ton="succes">≥ 85 Excellence</Badge>
        <Badge ton="info">70–84 Conforme</Badge>
        <Badge ton="alerte">55–69 À surveiller</Badge>
        <Badge ton="danger">&lt; 55 Non conforme</Badge>
      </div>
    </Carte>
  )
}

function Evolution({ donnees }) {
  const compteurs = [
    ['avis clients ce mois', donnees.compteurs.avis_mois],
    ['indicateurs suivis', donnees.compteurs.indicateurs_suivis],
    ['non-conformités', donnees.compteurs.non_conformites],
    ['actions en retard', donnees.compteurs.actions_en_retard],
  ]

  return (
    <Carte titre="Évolution du score global" sousTitre={`${donnees.evolution.length} dernier(s) mois évalué(s)`}>
      <Graphique
        type="line"
        hauteur={210}
        libelle="Évolution mensuelle du score global"
        donnees={{
          labels: donnees.evolution.map((point) => point.libelle),
          datasets: [
            {
              label: 'Score global',
              data: donnees.evolution.map((point) => point.score),
              borderColor: COULEURS.marine,
              backgroundColor: 'rgba(27, 42, 107, 0.08)',
              fill: true,
              tension: 0.3,
              pointRadius: 4,
              pointBackgroundColor: COULEURS.accent,
            },
          ],
        }}
        options={{
          scales: { y: { min: 0, max: 100, ticks: { stepSize: 20 } } },
          plugins: { legend: { display: false }, ligneSeuil: { valeur: 55 } },
        }}
      />
      <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
        {compteurs.map(([libelle, valeur]) => (
          <div key={libelle} className="rounded-[10px] bg-fond px-3 py-2.5">
            <b className="block font-titre text-xl text-encre">{valeur}</b>
            <span className="text-xs text-texte">{libelle}</span>
          </div>
        ))}
      </div>
    </Carte>
  )
}

function Dimensions({ donnees, recherche }) {
  return (
    <Carte titre="Scores par dimension" actions={<Link to={`/dimensions${recherche}`} className="text-sm font-semibold">Voir le détail</Link>}>
      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        {donnees.dimensions.map((dimension) => (
          <Link
            key={dimension.code}
            to={`/dimensions${recherche}${recherche ? '&' : '?'}code=${dimension.code}`}
            className="flex flex-col gap-2 rounded-xl border border-bordure p-4 text-encre no-underline transition-colors hover:border-marine"
          >
            <div className="flex items-center justify-between gap-2">
              <span className="text-xs font-semibold text-texte">
                {dimension.code} · {nombre(dimension.poids)} %
              </span>
              {dimension.statut && <Badge ton={TON_STATUT[dimension.statut.code]}>{dimension.statut.libelle}</Badge>}
            </div>
            <p className="min-h-10 text-sm font-semibold">{dimension.libelle}</p>
            <div className="flex items-baseline justify-between gap-2">
              <span className="font-titre text-[28px] leading-none font-extrabold">{dimension.score === null ? '—' : nombre(dimension.score)}</span>
              <Ecart valeur={dimension.ecart} />
            </div>
            <div className="h-1.5 overflow-hidden rounded-full bg-fond">
              <div className="h-full rounded-full" style={{ width: `${dimension.score ?? 0}%`, backgroundColor: couleurStatut(dimension.statut) }} />
            </div>
          </Link>
        ))}
      </div>
    </Carte>
  )
}

function PointsAttention({ donnees }) {
  const { peut } = useAuth()

  return (
    <Carte titre="Points d’attention" sousTitre={`${donnees.compteurs.non_conformites} non conforme(s)`}>
      {donnees.points_attention.length === 0 && <p className="text-sm text-texte">Aucun indicateur sous les 70 points ce mois-ci.</p>}
      <ul className="flex flex-col">
        {donnees.points_attention.map((point) => (
          <li key={point.code} className="flex items-center gap-3 border-t border-bordure py-2.5 first:border-t-0 first:pt-0">
            <span className="size-2.5 flex-none rounded-full" style={{ backgroundColor: couleurStatut(point.statut) }} />
            <div className="flex min-w-0 flex-1 flex-col">
              <span className="text-sm font-semibold">{point.libelle}</span>
              <span className="text-xs text-texte">
                {point.dimension} · {valeurIndicateur(point)} pour un objectif {objectifIndicateur(point)}
              </span>
            </div>
            <b className="font-titre" style={{ color: couleurStatut(point.statut) }}>
              {nombre(point.score)}
            </b>
          </li>
        ))}
      </ul>
      {peut('voir_plan_action') && (
        <Link to="/plan-action" className="text-sm font-semibold">
          Ouvrir le plan d’action
        </Link>
      )}
    </Carte>
  )
}

function Satisfaction({ donnees, recherche }) {
  const { peut } = useAuth()
  const { resume, objectifs, derniers_commentaires: commentaires } = donnees.satisfaction

  return (
    <Carte titre="Satisfaction client" actions={peut('voir_satisfaction') && <Link to={`/satisfaction${recherche}`} className="text-sm font-semibold">Détail</Link>}>
      <div className="grid grid-cols-3 gap-2">
        {['CSAT', 'NPS', 'CES'].map((cle) => (
          <div key={cle} className="flex flex-col rounded-[10px] bg-fond px-2.5 py-2">
            <span className="text-xs font-semibold text-texte">{cle}</span>
            <b className="font-titre text-lg">{valeurSatisfaction(cle, resume[cle].valeur)}</b>
            {objectifs[cle] !== undefined && <span className="text-[11px] text-texte">objectif ≥ {valeurSatisfaction(cle, objectifs[cle])}</span>}
          </div>
        ))}
      </div>
      {!resume.CSAT.echantillon_suffisant && resume.CSAT.reponses > 0 && <Badge ton="alerte">Échantillon insuffisant ({resume.CSAT.reponses} réponses)</Badge>}
      <h3 className="text-[13px] font-semibold text-encre">Derniers commentaires</h3>
      {commentaires.length === 0 && <p className="text-sm text-texte">Aucun commentaire ce mois-ci.</p>}
      <ul className="flex flex-col gap-2.5">
        {commentaires.map((commentaire) => (
          <li key={commentaire.id} className="flex flex-col gap-0.5">
            <span className="text-xs text-texte">
              {commentaire.point} · {dateCourte(commentaire.date)} · NPS {commentaire.nps}/10
            </span>
            <p className="text-sm">« {commentaire.texte} »</p>
          </li>
        ))}
      </ul>
    </Carte>
  )
}

function PlanAction({ donnees }) {
  const plan = donnees.plan_action
  const total = plan.par_statut.reduce((somme, statut) => somme + statut.total, 0)

  return (
    <Carte titre="Plan d’action" sousTitre={`${plan.total} action(s)`}>
      <div className="flex h-3 overflow-hidden rounded-full bg-fond" role="img" aria-label="Répartition des actions par statut">
        {plan.par_statut.map((statut) =>
          statut.total > 0 ? <div key={statut.code} style={{ width: `${(statut.total / total) * 100}%`, backgroundColor: COULEURS_ACTIONS[statut.code] }} /> : null,
        )}
      </div>
      <ul className="flex flex-col gap-1.5 text-sm">
        {plan.par_statut.map((statut) => (
          <li key={statut.code} className="flex items-center gap-2">
            <span className="size-2.5 rounded-full" style={{ backgroundColor: COULEURS_ACTIONS[statut.code] }} />
            <span className="flex-1">{statut.libelle}</span>
            <b>{statut.total}</b>
          </li>
        ))}
      </ul>
      {plan.premiere_en_retard && (
        <Alerte>
          <b>{plan.en_retard} action(s) en retard</b>, dont « {plan.premiere_en_retard.description} » (échéance {dateCourte(plan.premiere_en_retard.echeance)}).
        </Alerte>
      )}
    </Carte>
  )
}

/** Écran 1 — Tableau de bord (CDC §8.2, maquette 02). */
export default function TableauDeBord() {
  const selection = useSelection()
  const { donnees, chargement, erreur } = useDonnees(selection.site ? `/sites/${selection.site.id}/tableau-de-bord${selection.requete}` : null)
  const tableau = donnees?.data

  if (!selection.site) {
    return <Alerte>Aucun site à afficher pour ce client.</Alerte>
  }

  const recherche = `?site=${selection.site.id}${tableau?.periode ? `&periode=${tableau.periode.id}` : ''}`

  return (
    <div className="flex flex-col gap-5">
      <BarreSelection selection={selection} donnees={tableau} />
      <Alerte>{erreur}</Alerte>
      {chargement && !tableau && <Chargement />}
      {tableau && !tableau.evaluation && (
        <Carte titre={tableau.site.nom_site}>
          <p className="text-sm text-texte">Aucune évaluation publiée pour ce site : le tableau de bord s’affichera après la première évaluation.</p>
        </Carte>
      )}
      {tableau?.evaluation && (
        <>
          <div className="grid gap-5 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
            <ScoreGlobal donnees={tableau} />
            <Evolution donnees={tableau} />
          </div>
          <Dimensions donnees={tableau} recherche={recherche} />
          <div className="grid gap-5 lg:grid-cols-3">
            <PointsAttention donnees={tableau} />
            <Satisfaction donnees={tableau} recherche={recherche} />
            <PlanAction donnees={tableau} />
          </div>
        </>
      )}
    </div>
  )
}
