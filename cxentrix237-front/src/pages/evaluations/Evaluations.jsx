import { useState } from 'react'
import { Link, useNavigate } from 'react-router'
import { api } from '../../api/client.js'
import { useDonnees } from '../../api/useDonnees.js'
import { useFormulaire } from '../../api/useFormulaire.js'
import { useClientActif } from '../../clientActif/useClientActif.js'
import { Alerte, Badge, Bouton, Carte, Champ, Chargement, Modale, PiedFormulaire } from '../../components/ui.jsx'
import { nombre } from '../admin/libelles.js'
import { TON_ETAT, TON_STATUT, dateFr } from './libelles.js'

/** Création d'une évaluation (Brouillon) pour un site et un mois. */
function NouvelleEvaluation({ client, surAnnulation }) {
  const navigate = useNavigate()
  const { donnees: periodes } = useDonnees('/periodes')
  const commencees = periodes?.data.filter((periode) => periode.commencee) ?? []
  const periodeParDefaut = commencees[commencees.length - 1]?.id ?? ''

  const { valeurs, changer, erreurs, message, envoi, soumettre } = useFormulaire({
    id_site: client.sites[0]?.id ?? '',
    id_periode: '',
  })

  async function envoyer(evenement) {
    evenement.preventDefault()
    const reponse = await soumettre((donnees) =>
      api(`/sites/${donnees.id_site}/evaluations`, {
        methode: 'POST',
        corps: { id_periode: Number(donnees.id_periode || periodeParDefaut) },
      }),
    )
    if (reponse) {
      navigate(`/evaluations/${reponse.data.id}`)
    }
  }

  if (client.sites.length === 0) {
    return <Alerte>Ce client n’a aucun site : ajoutez-en un dans « Clients &amp; QR Codes » avant de l’évaluer.</Alerte>
  }

  return (
    <form onSubmit={envoyer} noValidate className="flex flex-col gap-4">
      <Alerte>{message}</Alerte>
      <Champ libelle="Site" as="select" value={valeurs.id_site} onChange={(e) => changer('id_site', e.target.value)} erreur={erreurs.id_site}>
        {client.sites.map((site) => (
          <option key={site.id} value={site.id}>
            {site.nom_site} — {site.ville}
          </option>
        ))}
      </Champ>
      <Champ
        libelle="Période (mois évalué)"
        as="select"
        value={valeurs.id_periode || periodeParDefaut}
        onChange={(e) => changer('id_periode', e.target.value)}
        erreur={erreurs.id_periode}
        aide="L’évaluation est créée en brouillon ; elle s’ouvre à la saisie une fois le mois commencé."
      >
        {(periodes?.data ?? []).map((periode) => (
          <option key={periode.id} value={periode.id}>
            {periode.libelle}
          </option>
        ))}
      </Champ>
      <PiedFormulaire envoi={envoi} surAnnulation={surAnnulation} libelle="Créer l’évaluation" />
    </form>
  )
}

/** Écran « Évaluation terrain » : évaluations du client actif, de la plus récente à la plus ancienne. */
export default function Evaluations() {
  const { clientActif } = useClientActif()
  const { donnees, chargement, erreur } = useDonnees(clientActif ? `/clients/${clientActif.id}/evaluations` : null)
  const [creation, setCreation] = useState(false)

  if (!clientActif) {
    return <Alerte>Choisissez un client dans le menu pour consulter ses évaluations.</Alerte>
  }

  const evaluations = donnees?.data ?? []

  return (
    <Carte
      titre={`Évaluations — ${clientActif.raison_sociale}`}
      sousTitre="Une évaluation par site et par mois : Brouillon → Ouverte → En revue → Clôturée"
      actions={<Bouton onClick={() => setCreation(true)}>Nouvelle évaluation</Bouton>}
    >
      <Alerte>{erreur}</Alerte>
      {chargement && !donnees && <Chargement />}
      {donnees && evaluations.length === 0 && <p className="text-sm text-texte">Aucune évaluation pour ce client. Créez la première avec « Nouvelle évaluation ».</p>}
      {evaluations.length > 0 && (
        <div className="overflow-x-auto">
          <table className="w-full min-w-[720px] text-left text-sm">
            <thead className="text-xs tracking-wide text-texte uppercase">
              <tr>
                {['Période', 'Site', 'État', 'Score global', 'Consultant', ''].map((titre) => (
                  <th key={titre} className="py-2 pr-3 font-semibold">
                    {titre}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {evaluations.map((evaluation) => (
                <tr key={evaluation.id} className="border-t border-bordure">
                  <td className="py-3 pr-3 font-semibold">{evaluation.periode.libelle}</td>
                  <td className="py-3 pr-3">{evaluation.site.nom_site}</td>
                  <td className="py-3 pr-3">
                    <Badge ton={TON_ETAT[evaluation.statut.code]}>{evaluation.statut.libelle}</Badge>
                    {evaluation.date_cloture && <span className="ml-2 text-xs text-texte">le {dateFr(evaluation.date_cloture)}</span>}
                  </td>
                  <td className="py-3 pr-3">
                    {evaluation.score_global === null ? (
                      <span className="text-texte">—</span>
                    ) : (
                      <span className="flex items-center gap-2">
                        <span className="font-titre text-base font-bold">{nombre(evaluation.score_global)}</span>
                        <Badge ton={TON_STATUT[evaluation.statut_global.code]}>{evaluation.statut_global.libelle}</Badge>
                      </span>
                    )}
                  </td>
                  <td className="py-3 pr-3 text-texte">{evaluation.auteur.nom_complet}</td>
                  <td className="py-3 text-right">
                    <Link
                      to={`/evaluations/${evaluation.id}`}
                      className="inline-flex min-h-9 items-center rounded-[10px] border border-champ bg-white px-3 text-[13px] font-semibold no-underline hover:border-marine"
                    >
                      {evaluation.statut.figee ? 'Consulter' : 'Ouvrir la fiche'}
                    </Link>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      <Modale titre="Nouvelle évaluation" ouverte={creation} surFermeture={() => setCreation(false)}>
        {creation && <NouvelleEvaluation client={clientActif} surAnnulation={() => setCreation(false)} />}
      </Modale>
    </Carte>
  )
}
