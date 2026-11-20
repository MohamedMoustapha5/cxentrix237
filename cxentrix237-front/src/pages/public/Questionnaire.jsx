import { useState } from 'react'
import { useParams } from 'react-router'
import { api } from '../../api/client.js'
import { useDonnees } from '../../api/useDonnees.js'
import Marque from '../../components/Marque.jsx'

const CLE_APPAREIL = 'cxentrix237.appareil'
const LIBELLES_CSAT = ['Très déçu', 'Déçu', 'Moyen', 'Satisfait', 'Ravi']
const MENTION =
  'Réponse anonyme. Vos coordonnées ne sont enregistrées que si vous acceptez d’être recontacté(e). Données traitées par CXENTRIX237 conformément à la loi n° 2024/017 sur la protection des données personnelles.'

/**
 * Identifiant aléatoire propre à ce navigateur, pour l'anti-doublon (même appareil en 10 minutes).
 * crypto.getRandomValues fonctionne aussi hors HTTPS (test sur le Wi-Fi local), contrairement à randomUUID.
 */
function identifiantAppareil() {
  try {
    let identifiant = localStorage.getItem(CLE_APPAREIL)
    if (!identifiant) {
      identifiant = Array.from(crypto.getRandomValues(new Uint8Array(16)), (octet) => octet.toString(16).padStart(2, '0')).join('')
      localStorage.setItem(CLE_APPAREIL, identifiant)
    }
    return identifiant
  } catch {
    return null
  }
}

function Echelle({ numero, question, min, max, valeur, surChoix, libelles, legende, erreur, colonnes }) {
  const options = Array.from({ length: max - min + 1 }, (_, index) => min + index)

  return (
    <fieldset className="flex flex-col gap-3">
      <legend className="mb-3 font-titre text-[17px] leading-snug font-bold text-encre">
        <span className="text-accent">{numero}.</span> {question}
      </legend>
      <div className={`grid gap-1.5 ${colonnes}`}>
        {options.map((option, index) => (
          <button
            key={option}
            type="button"
            aria-pressed={valeur === option}
            aria-label={libelles ? `${option} — ${libelles[index]}` : String(option)}
            onClick={() => surChoix(option)}
            className={`flex cursor-pointer flex-col items-center justify-center gap-0.5 rounded-[10px] border text-[15px] font-bold transition-colors ${
              libelles ? 'min-h-15 px-0.5' : 'min-h-11'
            } ${valeur === option ? 'border-marine bg-marine text-white' : 'border-champ bg-white text-encre active:bg-fond'}`}
          >
            <span>{option}</span>
            {libelles && <span className="text-[10.5px] leading-tight font-medium">{libelles[index]}</span>}
          </button>
        ))}
      </div>
      {legende && (
        <div className="flex justify-between text-xs text-texte">
          <span>{legende[0]}</span>
          <span>{legende[1]}</span>
        </div>
      )}
      {erreur && (
        <p role="alert" className="text-sm font-medium text-non-conforme">
          {erreur}
        </p>
      )}
    </fieldset>
  )
}

function Entete({ questionnaire }) {
  return (
    <header className="flex flex-col gap-5 bg-marine px-5 pt-5 pb-7 text-white">
      <div className="flex items-center justify-between gap-3">
        <Marque />
        {questionnaire?.client.logo_url && (
          <img src={questionnaire.client.logo_url} alt={`Logo ${questionnaire.client.raison_sociale}`} className="h-12 max-w-28 rounded-lg bg-white object-contain p-1" />
        )}
      </div>
      {questionnaire && (
        <div className="flex flex-col gap-1">
          <h1 className="font-titre text-[26px] font-extrabold">Votre avis compte</h1>
          <p className="text-sm text-marine-clair">
            {questionnaire.site.nom_site}
            {questionnaire.site.ville && ` · ${questionnaire.site.ville}`} — 1 minute, 3 questions.
          </p>
        </div>
      )}
    </header>
  )
}

function Remerciement({ questionnaire, message, dejaRepondu }) {
  return (
    <main className="flex flex-col items-center gap-4 px-6 py-10 text-center">
      <span className="flex size-16 items-center justify-center rounded-full bg-excellence-fond text-3xl text-excellence" aria-hidden="true">
        ✓
      </span>
      <h1 className="font-titre text-2xl font-extrabold text-encre">Merci pour votre avis !</h1>
      <p className="text-[15px] text-texte">
        {dejaRepondu
          ? message
          : `Votre réponse a bien été enregistrée. Elle aide l’équipe de ${questionnaire.site.nom_site} à améliorer chaque jour votre expérience.`}
      </p>
      <p className="mt-4 font-titre text-sm font-bold text-marine">Mesurer. Transformer. Élever les standards.</p>
      <p className="text-xs text-texte">CXENTRIX237 by RED TRAVEL ACADEMY · Vos données sont traitées conformément à la loi n° 2024/017.</p>
    </main>
  )
}

/**
 * Questionnaire public ouvert par le QR Code (UC04, maquettes 12 et 13) : sans compte,
 * pensé pour le smartphone, rempli en moins de 2 minutes.
 */
export default function Questionnaire() {
  const { code } = useParams()
  const { donnees, erreur, chargement } = useDonnees(`/questionnaires/${encodeURIComponent(code)}`)
  const [reponses, setReponses] = useState({ csat: null, nps: null, ces: null, commentaire: '', consentement: false, contact: '' })
  const [erreurs, setErreurs] = useState({})
  const [message, setMessage] = useState(null)
  const [envoi, setEnvoi] = useState(false)
  const [resultat, setResultat] = useState(null)

  const questionnaire = donnees?.data

  function changer(champ, valeur) {
    setReponses((precedentes) => ({ ...precedentes, [champ]: valeur }))
    setErreurs((precedentes) => ({ ...precedentes, [champ]: undefined }))
  }

  async function envoyer(evenement) {
    evenement.preventDefault()
    setEnvoi(true)
    setErreurs({})
    setMessage(null)
    try {
      const reponse = await api(`/questionnaires/${encodeURIComponent(code)}/reponses`, {
        methode: 'POST',
        corps: { ...reponses, contact: reponses.consentement ? reponses.contact : null, appareil: identifiantAppareil() },
      })
      setResultat(reponse)
      window.scrollTo({ top: 0 })
    } catch (e) {
      setErreurs(Object.fromEntries(Object.entries(e.erreurs ?? {}).map(([champ, liste]) => [champ, liste[0]])))
      setMessage(Object.keys(e.erreurs ?? {}).length > 0 ? 'Il manque une réponse : vérifiez les questions signalées.' : e.message)
    } finally {
      setEnvoi(false)
    }
  }

  return (
    <div className="mx-auto flex min-h-screen max-w-md flex-col bg-white shadow-sm">
      <Entete questionnaire={questionnaire} />

      {chargement && !donnees && (
        <p role="status" className="p-6 text-texte">
          Chargement du questionnaire…
        </p>
      )}

      {erreur && (
        <main className="flex flex-col gap-2 p-6">
          <h1 className="font-titre text-xl font-bold text-encre">Questionnaire indisponible</h1>
          <p className="text-[15px] text-texte">{erreur}</p>
        </main>
      )}

      {questionnaire && resultat && <Remerciement questionnaire={questionnaire} message={resultat.message} dejaRepondu={!resultat.enregistree} />}

      {questionnaire && !resultat && (
        <form onSubmit={envoyer} noValidate className="flex flex-col gap-7 px-5 py-6">
          <Echelle
            numero={1}
            question="Êtes-vous satisfait de votre expérience ?"
            min={1}
            max={5}
            valeur={reponses.csat}
            surChoix={(v) => changer('csat', v)}
            libelles={LIBELLES_CSAT}
            erreur={erreurs.csat}
            colonnes="grid-cols-5"
          />
          <Echelle
            numero={2}
            question="Recommanderiez-vous ce lieu à un proche ?"
            min={0}
            max={10}
            valeur={reponses.nps}
            surChoix={(v) => changer('nps', v)}
            legende={['0 = pas du tout', '10 = certainement']}
            erreur={erreurs.nps}
            colonnes="grid-cols-6 min-[380px]:grid-cols-11"
          />
          <Echelle
            numero={3}
            question="Il a été facile d’obtenir ce dont j’avais besoin."
            min={1}
            max={7}
            valeur={reponses.ces}
            surChoix={(v) => changer('ces', v)}
            legende={['1 = pas d’accord', '7 = tout à fait']}
            erreur={erreurs.ces}
            colonnes="grid-cols-7"
          />

          <div className="flex flex-col gap-1.5">
            <label htmlFor="commentaire" className="text-[15px] font-semibold text-encre">
              Un commentaire ? <span className="font-normal text-texte">(facultatif)</span>
            </label>
            <textarea
              id="commentaire"
              rows={3}
              maxLength={1000}
              value={reponses.commentaire}
              onChange={(e) => changer('commentaire', e.target.value)}
              placeholder="Dites-nous ce qui vous a plu ou déplu…"
              className="rounded-[10px] border border-champ px-3 py-2.5 text-[15px] outline-none focus:border-marine focus:ring-2 focus:ring-marine/20"
            />
          </div>

          <div className="flex flex-col gap-3">
            <label className="flex cursor-pointer items-start gap-3 text-sm text-encre">
              <input
                type="checkbox"
                checked={reponses.consentement}
                onChange={(e) => changer('consentement', e.target.checked)}
                className="mt-0.5 size-5 flex-none accent-marine"
              />
              J’accepte d’être recontacté(e) au sujet de mon avis. Sans cette case, ma réponse reste anonyme.
            </label>
            {reponses.consentement && (
              <div className="flex flex-col gap-1.5">
                <label htmlFor="contact" className="text-sm font-semibold text-encre">
                  Téléphone ou e-mail
                </label>
                <input
                  id="contact"
                  type="text"
                  autoComplete="email"
                  maxLength={150}
                  value={reponses.contact}
                  onChange={(e) => changer('contact', e.target.value)}
                  aria-invalid={erreurs.contact ? true : undefined}
                  className={`min-h-11 rounded-[10px] border px-3 text-[15px] outline-none focus:border-marine focus:ring-2 focus:ring-marine/20 ${
                    erreurs.contact ? 'border-non-conforme' : 'border-champ'
                  }`}
                />
                {erreurs.contact && <p className="text-sm font-medium text-non-conforme">{erreurs.contact}</p>}
              </div>
            )}
          </div>

          {message && (
            <p role="alert" className="rounded-[10px] bg-non-conforme-fond p-3 text-sm font-medium text-non-conforme">
              {message}
            </p>
          )}

          <button
            type="submit"
            disabled={envoi}
            className="min-h-13 cursor-pointer rounded-xl bg-accent px-4 text-base font-bold text-white transition-colors hover:bg-accent/90 disabled:opacity-60"
          >
            {envoi ? 'Envoi…' : 'Envoyer mon avis'}
          </button>
          <p className="text-xs leading-relaxed text-texte">{MENTION}</p>
        </form>
      )}
    </div>
  )
}
