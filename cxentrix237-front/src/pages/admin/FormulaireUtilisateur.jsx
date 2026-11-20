import { api } from '../../api/client.js'
import { useFormulaire } from '../../api/useFormulaire.js'
import { Alerte, CaseACocher, Champ, PiedFormulaire } from '../../components/ui.jsx'
import { estRoleRta, ROLES } from './libelles.js'

/**
 * Création ou modification d'un compte. Les rôles RTA ne sont rattachés à aucun client ;
 * les autres le sont obligatoirement (cloisonnement).
 */
export default function FormulaireUtilisateur({ utilisateur, clients, idClientParDefaut, estMoi, surEnregistrement, surAnnulation }) {
  const { valeurs, changer, erreurs, message, envoi, soumettre } = useFormulaire({
    prenom: utilisateur?.prenom ?? '',
    nom: utilisateur?.nom ?? '',
    email: utilisateur?.email ?? '',
    role: utilisateur?.role.code ?? (idClientParDefaut ? 'MANAGER' : 'CONSULTANT'),
    id_client: utilisateur?.id_client ?? idClientParDefaut ?? '',
    actif: utilisateur?.actif ?? true,
    mot_de_passe: '',
  })

  const rta = estRoleRta(valeurs.role)

  async function envoyer(evenement) {
    evenement.preventDefault()
    const reponse = await soumettre((donnees) =>
      api(utilisateur ? `/utilisateurs/${utilisateur.id}` : '/utilisateurs', {
        methode: utilisateur ? 'PUT' : 'POST',
        corps: {
          ...donnees,
          id_client: rta || donnees.id_client === '' ? null : Number(donnees.id_client),
          mot_de_passe: donnees.mot_de_passe === '' ? null : donnees.mot_de_passe,
        },
      }),
    )
    if (reponse) {
      surEnregistrement(reponse.data)
    }
  }

  return (
    <form onSubmit={envoyer} noValidate className="flex flex-col gap-4">
      <Alerte>{message}</Alerte>
      <div className="grid gap-4 sm:grid-cols-2">
        <Champ libelle="Prénom" value={valeurs.prenom} onChange={(e) => changer('prenom', e.target.value)} erreur={erreurs.prenom} required />
        <Champ libelle="Nom" value={valeurs.nom} onChange={(e) => changer('nom', e.target.value)} erreur={erreurs.nom} required />
      </div>
      <Champ libelle="Adresse e-mail (identifiant de connexion)" type="email" value={valeurs.email} onChange={(e) => changer('email', e.target.value)} erreur={erreurs.email} required />
      <div className="grid gap-4 sm:grid-cols-2">
        <Champ libelle="Rôle" as="select" value={valeurs.role} onChange={(e) => changer('role', e.target.value)} erreur={erreurs.role} disabled={estMoi}>
          {ROLES.map((role) => (
            <option key={role.code} value={role.code}>
              {role.libelle}
            </option>
          ))}
        </Champ>
        {rta ? (
          <div className="flex flex-col justify-end pb-2 text-[13px] text-texte">Personnel RTA : accès à tous les clients.</div>
        ) : (
          <Champ libelle="Client" as="select" value={valeurs.id_client} onChange={(e) => changer('id_client', e.target.value)} erreur={erreurs.id_client}>
            <option value="">— Choisir —</option>
            {clients.map((client) => (
              <option key={client.id} value={client.id}>
                {client.raison_sociale}
              </option>
            ))}
          </Champ>
        )}
      </div>
      <Champ
        libelle={utilisateur ? 'Nouveau mot de passe' : 'Mot de passe initial'}
        type="text"
        autoComplete="new-password"
        value={valeurs.mot_de_passe}
        onChange={(e) => changer('mot_de_passe', e.target.value)}
        erreur={erreurs.mot_de_passe}
        aide={utilisateur ? 'Laisser vide pour conserver le mot de passe actuel. Le changer ferme ses sessions.' : 'Au moins 8 caractères, dont une lettre et un chiffre. À transmettre à l’utilisateur.'}
      />
      {utilisateur && !estMoi && (
        <CaseACocher libelle="Compte actif" checked={valeurs.actif} onChange={(e) => changer('actif', e.target.checked)} erreur={erreurs.actif} />
      )}
      <PiedFormulaire envoi={envoi} surAnnulation={surAnnulation} libelle={utilisateur ? 'Enregistrer' : 'Créer le compte'} />
    </form>
  )
}
