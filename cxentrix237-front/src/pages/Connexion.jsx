import { useState } from 'react'
import { Navigate, useLocation, useNavigate } from 'react-router'
import { useAuth } from '../auth/useAuth.js'
import Icone from '../components/Icone.jsx'
import Marque from '../components/Marque.jsx'
import { pageAccueil } from '../navigation.js'

const ATOUTS = [
  { icone: 'graphique', texte: 'Un score global sur 100, calculé automatiquement sur 5 dimensions' },
  { icone: 'alerte', texte: 'Les écarts détectés et signalés dès la saisie' },
  { icone: 'plan', texte: 'Un plan d’action suivi jusqu’à sa clôture' },
]

const CLASSE_CHAMP =
  'min-h-12 w-full rounded-[10px] border border-champ bg-white pl-11 pr-3.5 text-[15px] text-encre outline-none focus:border-marine focus:ring-2 focus:ring-marine/20'

function Presentation() {
  return (
    <section className="relative flex flex-1 basis-[420px] flex-col gap-10 overflow-hidden bg-marine px-6 py-10 text-white sm:px-14 sm:pt-14 sm:pb-10">
      <div className="pointer-events-none absolute -right-30 -bottom-30 size-95 rounded-full border-[36px] border-accent/35" />
      <div className="relative">
        <Marque grande />
      </div>
      <div className="relative flex max-w-[480px] flex-col gap-4">
        <h1 className="font-titre text-3xl leading-tight font-extrabold sm:text-[38px]">
          Pilotez la performance et l’expérience client.
        </h1>
        <p className="leading-relaxed text-[#D6DBEE]">
          La plateforme de diagnostic, de mesure et de pilotage de l’excellence opérationnelle développée par RED TRAVEL
          ACADEMY.
        </p>
      </div>
      <ul className="relative hidden flex-col gap-4 sm:flex">
        {ATOUTS.map(({ icone, texte }) => (
          <li key={icone} className="flex items-start gap-3.5">
            <span className="flex size-10 flex-none items-center justify-center rounded-[10px] bg-white/12">
              <Icone nom={icone} />
            </span>
            <span className="pt-2 text-[15px] leading-normal text-[#E3E7F5]">{texte}</span>
          </li>
        ))}
      </ul>
      <p className="relative mt-auto font-titre text-[15px] font-bold tracking-wide">
        Mesurer. <span className="text-[#FF6B6F]">Transformer.</span> Élever les standards.
      </p>
    </section>
  )
}

export default function Connexion() {
  const { utilisateur, connecter, messageSession } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()

  const [email, setEmail] = useState('')
  const [motDePasse, setMotDePasse] = useState('')
  const [seSouvenir, setSeSouvenir] = useState(false)
  const [afficherMotDePasse, setAfficherMotDePasse] = useState(false)
  const [aideOubli, setAideOubli] = useState(false)
  const [envoi, setEnvoi] = useState(false)
  const [erreur, setErreur] = useState(null)

  if (utilisateur) {
    return <Navigate to={pageAccueil(utilisateur)} replace />
  }

  async function soumettre(evenement) {
    evenement.preventDefault()
    setEnvoi(true)
    setErreur(null)

    try {
      const profil = await connecter(email.trim(), motDePasse, seSouvenir)
      const destination = location.state?.depuis
      navigate(destination && destination !== '/connexion' ? destination : pageAccueil(profil), { replace: true })
    } catch (erreurConnexion) {
      setErreur(erreurConnexion.message)
      setMotDePasse('')
    } finally {
      setEnvoi(false)
    }
  }

  const message = erreur ?? messageSession

  return (
    <div className="flex min-h-screen flex-wrap bg-white">
      <Presentation />
      <section className="flex flex-1 basis-[420px] items-center justify-center bg-fond px-4 py-12 sm:px-6">
        <form
          onSubmit={soumettre}
          noValidate
          className="flex w-full max-w-[420px] flex-col gap-5 rounded-[18px] border border-bordure bg-white px-6 py-10 sm:px-9"
        >
          <div className="flex flex-col gap-1.5">
            <h2 className="font-titre text-2xl font-extrabold text-encre">Connexion</h2>
            <p className="text-sm text-texte">Accédez à votre espace avec vos identifiants.</p>
          </div>

          {message && (
            <div role="alert" className="flex gap-2.5 rounded-[10px] border border-non-conforme/25 bg-non-conforme-fond p-3 text-sm text-non-conforme">
              <Icone nom="alerte" taille={18} className="mt-0.5" />
              <span>{message}</span>
            </div>
          )}

          <div className="flex flex-col gap-2">
            <label htmlFor="email" className="text-sm font-semibold">
              Adresse e-mail
            </label>
            <div className="relative flex items-center">
              <span className="absolute left-3.5 flex text-texte">
                <Icone nom="mail" taille={18} />
              </span>
              <input
                id="email"
                type="email"
                autoComplete="username"
                required
                placeholder="prenom.nom@entreprise.cm"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                className={CLASSE_CHAMP}
              />
            </div>
          </div>

          <div className="flex flex-col gap-2">
            <div className="flex items-baseline justify-between">
              <label htmlFor="mot-de-passe" className="text-sm font-semibold">
                Mot de passe
              </label>
              <button
                type="button"
                onClick={() => setAideOubli((visible) => !visible)}
                className="cursor-pointer text-[13px] font-semibold text-marine hover:text-accent"
              >
                Mot de passe oublié ?
              </button>
            </div>
            <div className="relative flex items-center">
              <span className="absolute left-3.5 flex text-texte">
                <Icone nom="cadenas" taille={18} />
              </span>
              <input
                id="mot-de-passe"
                type={afficherMotDePasse ? 'text' : 'password'}
                autoComplete="current-password"
                required
                value={motDePasse}
                onChange={(e) => setMotDePasse(e.target.value)}
                className={`${CLASSE_CHAMP} pr-12`}
              />
              <button
                type="button"
                onClick={() => setAfficherMotDePasse((visible) => !visible)}
                aria-label={afficherMotDePasse ? 'Masquer le mot de passe' : 'Afficher le mot de passe'}
                className="absolute right-1 flex size-11 cursor-pointer items-center justify-center text-texte hover:text-marine"
              >
                <Icone nom={afficherMotDePasse ? 'oeilBarre' : 'oeil'} taille={18} />
              </button>
            </div>
            {aideOubli && (
              <p className="rounded-lg bg-fond p-3 text-[13px] text-texte">
                Contactez votre administrateur RED TRAVEL ACADEMY pour réinitialiser votre mot de passe.
              </p>
            )}
          </div>

          <label className="flex min-h-8 items-center gap-2.5 text-sm text-texte">
            <input
              type="checkbox"
              checked={seSouvenir}
              onChange={(e) => setSeSouvenir(e.target.checked)}
              className="size-[18px] accent-marine"
            />
            Se souvenir de moi
          </label>

          <button
            type="submit"
            disabled={envoi}
            className="inline-flex min-h-[50px] cursor-pointer items-center justify-center rounded-[10px] bg-marine px-4.5 text-[15px] font-semibold text-white transition-colors hover:bg-marine-fonce disabled:cursor-wait disabled:opacity-70"
          >
            {envoi ? 'Connexion…' : 'Se connecter'}
          </button>

          <p className="flex items-start gap-2 text-xs leading-normal text-texte">
            <Icone nom="info" taille={16} />
            Après 5 tentatives échouées, le compte est bloqué 15 minutes.
          </p>
        </form>
      </section>
    </div>
  )
}
