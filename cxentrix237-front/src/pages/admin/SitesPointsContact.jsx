import { useState } from 'react'
import { api } from '../../api/client.js'
import { useFormulaire } from '../../api/useFormulaire.js'
import { Alerte, Badge, Bouton, Carte, Champ, Modale, PiedFormulaire } from '../../components/ui.jsx'

function FormulaireSite({ idClient, site, surEnregistrement, surAnnulation }) {
  const { valeurs, changer, erreurs, message, envoi, soumettre } = useFormulaire({
    nom_site: site?.nom_site ?? '',
    ville: site?.ville ?? 'Douala',
    adresse: site?.adresse ?? '',
  })

  async function envoyer(evenement) {
    evenement.preventDefault()
    const reponse = await soumettre((donnees) =>
      api(site ? `/sites/${site.id}` : `/clients/${idClient}/sites`, { methode: site ? 'PUT' : 'POST', corps: donnees }),
    )
    if (reponse) {
      surEnregistrement()
    }
  }

  return (
    <form onSubmit={envoyer} noValidate className="flex flex-col gap-4">
      <Alerte>{message}</Alerte>
      <Champ libelle="Nom du site" value={valeurs.nom_site} onChange={(e) => changer('nom_site', e.target.value)} erreur={erreurs.nom_site} placeholder="Salon VIP Douala" />
      <div className="grid gap-4 sm:grid-cols-2">
        <Champ libelle="Ville" value={valeurs.ville} onChange={(e) => changer('ville', e.target.value)} erreur={erreurs.ville} />
        <Champ libelle="Adresse" value={valeurs.adresse} onChange={(e) => changer('adresse', e.target.value)} erreur={erreurs.adresse} />
      </div>
      <PiedFormulaire envoi={envoi} surAnnulation={surAnnulation} libelle={site ? 'Enregistrer' : 'Ajouter le site'} />
    </form>
  )
}

function FormulairePoint({ idSite, point, surEnregistrement, surAnnulation }) {
  const { valeurs, changer, erreurs, message, envoi, soumettre } = useFormulaire({ libelle: point?.libelle ?? '' })

  async function envoyer(evenement) {
    evenement.preventDefault()
    const reponse = await soumettre((donnees) =>
      api(point ? `/points-contact/${point.id}` : `/sites/${idSite}/points-contact`, { methode: point ? 'PUT' : 'POST', corps: donnees }),
    )
    if (reponse) {
      surEnregistrement()
    }
  }

  return (
    <form onSubmit={envoyer} noValidate className="flex flex-col gap-4">
      <Alerte>{message}</Alerte>
      <Champ
        libelle="Libellé du point de contact"
        value={valeurs.libelle}
        onChange={(e) => changer('libelle', e.target.value)}
        erreur={erreurs.libelle}
        placeholder="Entrée du salon"
        aide={point ? undefined : 'Un code QR unique est généré automatiquement.'}
      />
      <PiedFormulaire envoi={envoi} surAnnulation={surAnnulation} libelle={point ? 'Enregistrer' : 'Ajouter le point'} />
    </form>
  )
}

const CLASSE_LIEN_BOUTON =
  'inline-flex min-h-9 items-center justify-center rounded-[10px] border border-champ bg-white px-3 text-[13px] font-semibold text-marine no-underline hover:border-marine'

function PointContact({ point, surModification, surChangement }) {
  const [erreur, setErreur] = useState(null)

  async function basculer() {
    setErreur(null)
    try {
      await api(`/points-contact/${point.id}`, { methode: 'PUT', corps: { actif: !point.actif } })
      surChangement()
    } catch (e) {
      setErreur(e.message)
    }
  }

  async function supprimer() {
    if (!window.confirm(`Supprimer le point « ${point.libelle} » ?`)) {
      return
    }
    setErreur(null)
    try {
      await api(`/points-contact/${point.id}`, { methode: 'DELETE' })
      surChangement()
    } catch (e) {
      setErreur(e.message)
    }
  }

  return (
    <li className="flex flex-col gap-2 rounded-xl border border-bordure p-3.5">
      <div className="flex items-start gap-3">
        <img src={point.qr_url} alt={`QR Code — ${point.libelle}`} className={`size-20 flex-none rounded-lg border border-bordure ${point.actif ? '' : 'opacity-40'}`} />
        <div className="flex min-w-0 flex-1 flex-col gap-0.5">
          <div className="flex flex-wrap items-start justify-between gap-2">
            <span className="font-semibold">{point.libelle}</span>
            <Badge ton={point.actif ? 'succes' : 'neutre'}>{point.actif ? 'Actif' : 'Inactif'}</Badge>
          </div>
          <a href={point.url_questionnaire} target="_blank" rel="noreferrer" className="truncate font-mono text-xs">
            {point.url_questionnaire}
          </a>
          <span className="text-xs text-texte">{point.reponses_count ?? 0} réponse(s) au total</span>
        </div>
      </div>
      <div className="flex flex-wrap gap-1.5">
        <Bouton petit variante="secondaire" onClick={() => navigator.clipboard?.writeText(point.url_questionnaire)}>
          Copier le lien
        </Bouton>
        <a href={`${point.qr_url}?format=png&telechargement=1`} className={CLASSE_LIEN_BOUTON}>
          QR en PNG
        </a>
        <a href={`/chevalet/${point.code_qr}`} target="_blank" rel="noreferrer" className={CLASSE_LIEN_BOUTON}>
          Chevalet
        </a>
        <Bouton petit variante="secondaire" onClick={surModification}>
          Renommer
        </Bouton>
        <Bouton petit variante="secondaire" onClick={basculer}>
          {point.actif ? 'Désactiver' : 'Activer'}
        </Bouton>
        {(point.reponses_count ?? 0) === 0 && (
          <Bouton petit variante="danger" onClick={supprimer}>
            Supprimer
          </Bouton>
        )}
      </div>
      {erreur && <p className="text-xs text-non-conforme">{erreur}</p>}
    </li>
  )
}

/** Sites d'un client et leurs points de collecte QR. */
export default function SitesPointsContact({ client, surChangement }) {
  const [modale, setModale] = useState(null)
  const [erreur, setErreur] = useState(null)

  function apresEnregistrement() {
    setModale(null)
    surChangement()
  }

  async function supprimerSite(site) {
    if (!window.confirm(`Supprimer le site « ${site.nom_site} » et ses points de contact ?`)) {
      return
    }
    setErreur(null)
    try {
      await api(`/sites/${site.id}`, { methode: 'DELETE' })
      surChangement()
    } catch (e) {
      setErreur(e.message)
    }
  }

  return (
    <Carte
      titre={`Sites et points de contact — ${client.raison_sociale}`}
      sousTitre="Un QR unique par point de contact ; chaque réponse est rattachée au site et au point."
      actions={<Bouton onClick={() => setModale({ type: 'site' })}>Ajouter un site</Bouton>}
    >
      <Alerte>{erreur}</Alerte>
      {client.sites.length === 0 && <p className="text-sm text-texte">Aucun site pour ce client.</p>}

      <div className="flex flex-col gap-5">
        {client.sites.map((site) => (
          <div key={site.id} className="flex flex-col gap-3 border-t border-bordure pt-4 first:border-t-0 first:pt-0">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h3 className="font-semibold text-encre">{site.nom_site}</h3>
                <p className="text-[13px] text-texte">{[site.ville, site.adresse].filter(Boolean).join(' · ')}</p>
              </div>
              <div className="flex flex-wrap gap-1.5">
                <Bouton petit variante="secondaire" onClick={() => setModale({ type: 'site', site })}>
                  Modifier
                </Bouton>
                <Bouton petit variante="secondaire" onClick={() => setModale({ type: 'point', site })}>
                  Ajouter un point
                </Bouton>
                {(site.evaluations_count ?? 0) === 0 && (
                  <Bouton petit variante="danger" onClick={() => supprimerSite(site)}>
                    Supprimer
                  </Bouton>
                )}
              </div>
            </div>
            {site.points_contact.length === 0 ? (
              <p className="text-sm text-texte">Aucun point de contact : ajoutez-en un pour collecter les avis.</p>
            ) : (
              <ul className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                {site.points_contact.map((point) => (
                  <PointContact key={point.id} point={point} surChangement={surChangement} surModification={() => setModale({ type: 'point', site, point })} />
                ))}
              </ul>
            )}
          </div>
        ))}
      </div>

      <Modale
        titre={modale?.type === 'point' ? (modale.point ? 'Renommer le point de contact' : `Nouveau point — ${modale.site.nom_site}`) : modale?.site ? 'Modifier le site' : 'Nouveau site'}
        ouverte={modale !== null}
        surFermeture={() => setModale(null)}
      >
        {modale?.type === 'site' && <FormulaireSite idClient={client.id} site={modale.site} surEnregistrement={apresEnregistrement} surAnnulation={() => setModale(null)} />}
        {modale?.type === 'point' && (
          <FormulairePoint idSite={modale.site.id} point={modale.point} surEnregistrement={apresEnregistrement} surAnnulation={() => setModale(null)} />
        )}
      </Modale>
    </Carte>
  )
}
