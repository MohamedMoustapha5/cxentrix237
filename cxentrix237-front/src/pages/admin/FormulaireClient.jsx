import { api } from '../../api/client.js'
import { useFormulaire } from '../../api/useFormulaire.js'
import { Alerte, CaseACocher, Champ, PiedFormulaire } from '../../components/ui.jsx'

const SECTEURS = ['Aviation', 'Hôtellerie', 'Restauration', 'Mobilité', 'Banque']

/** Création (client = null) ou modification d'un client. */
export default function FormulaireClient({ client, surEnregistrement, surAnnulation }) {
  const { valeurs, changer, erreurs, message, envoi, soumettre } = useFormulaire({
    raison_sociale: client?.raison_sociale ?? '',
    secteur: client?.secteur ?? 'Aviation',
    email: client?.email ?? '',
    telephone: client?.telephone ?? '',
    actif: client?.actif ?? true,
  })

  async function envoyer(evenement) {
    evenement.preventDefault()
    const reponse = await soumettre((donnees) =>
      api(client ? `/clients/${client.id}` : '/clients', { methode: client ? 'PUT' : 'POST', corps: donnees }),
    )
    if (reponse) {
      surEnregistrement(reponse.data)
    }
  }

  return (
    <form onSubmit={envoyer} noValidate className="flex flex-col gap-4">
      <Alerte>{message}</Alerte>
      <Champ libelle="Raison sociale" value={valeurs.raison_sociale} onChange={(e) => changer('raison_sociale', e.target.value)} erreur={erreurs.raison_sociale} required />
      <Champ libelle="Secteur" as="select" value={valeurs.secteur} onChange={(e) => changer('secteur', e.target.value)} erreur={erreurs.secteur}>
        {SECTEURS.map((secteur) => (
          <option key={secteur}>{secteur}</option>
        ))}
      </Champ>
      <div className="grid gap-4 sm:grid-cols-2">
        <Champ libelle="E-mail de contact" type="email" value={valeurs.email} onChange={(e) => changer('email', e.target.value)} erreur={erreurs.email} />
        <Champ libelle="Téléphone" value={valeurs.telephone} onChange={(e) => changer('telephone', e.target.value)} erreur={erreurs.telephone} />
      </div>
      {client && (
        <CaseACocher
          libelle="Client actif (décocher suspend l’accès de tous ses utilisateurs)"
          checked={valeurs.actif}
          onChange={(e) => changer('actif', e.target.checked)}
          erreur={erreurs.actif}
        />
      )}
      <PiedFormulaire envoi={envoi} surAnnulation={surAnnulation} libelle={client ? 'Enregistrer' : 'Créer le client'} />
    </form>
  )
}
