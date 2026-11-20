import { useParams } from 'react-router'
import { API_BASE_URL } from '../../api/client.js'
import { useDonnees } from '../../api/useDonnees.js'
import { Alerte, Bouton, Chargement } from '../../components/ui.jsx'
import Marque from '../../components/Marque.jsx'

/**
 * Chevalet de table à imprimer pour un point de contact (CDC §9.2 : chevalets, comptoir, cartes).
 * Page sans menu : « Imprimer » ouvre la boîte d'impression du navigateur.
 */
export default function Chevalet() {
  const { code } = useParams()
  const { donnees, erreur, chargement } = useDonnees(`/questionnaires/${encodeURIComponent(code)}`)

  if (chargement && !donnees) {
    return <Chargement />
  }

  const questionnaire = donnees?.data

  return (
    <div className="flex min-h-screen flex-col items-center gap-5 bg-fond px-4 py-8 print:bg-white print:p-0">
      <div className="flex flex-wrap items-center gap-2 print:hidden">
        <Bouton onClick={() => window.print()} disabled={!questionnaire}>
          Imprimer le chevalet
        </Bouton>
        <Bouton variante="secondaire" onClick={() => window.close()}>
          Fermer
        </Bouton>
      </div>

      {erreur && (
        <div className="w-full max-w-md">
          <Alerte>{erreur} Activez le point de contact (et le client) pour imprimer son chevalet.</Alerte>
        </div>
      )}

      {questionnaire && (
        <article className="flex w-full max-w-[148mm] flex-col overflow-hidden rounded-[18px] border border-bordure bg-white shadow-sm print:rounded-none print:border-0 print:shadow-none">
          <header className="flex items-center justify-between gap-3 bg-marine px-6 py-5 [print-color-adjust:exact]">
            <Marque />
            {questionnaire.client.logo_url && (
              <img src={questionnaire.client.logo_url} alt={`Logo ${questionnaire.client.raison_sociale}`} className="h-14 max-w-32 rounded-lg bg-white object-contain p-1" />
            )}
          </header>
          <div className="flex flex-col items-center gap-3 px-8 py-7 text-center">
            <h1 className="font-titre text-[30px] leading-tight font-extrabold text-encre">Votre avis compte</h1>
            <p className="text-[15px] text-texte">Scannez ce QR Code avec votre téléphone : 1 minute, 3 questions.</p>
            <img src={`${API_BASE_URL}/questionnaires/${encodeURIComponent(code)}/qr`} alt={`QR Code du questionnaire — ${questionnaire.point}`} className="my-2 size-64" />
            <p className="font-titre text-lg font-bold text-marine">
              {questionnaire.site.nom_site} · {questionnaire.point}
            </p>
            <p className="font-mono text-xs break-all text-texte">{questionnaire.url}</p>
          </div>
          <footer className="border-t border-bordure px-6 py-3 text-center text-[11px] text-texte">
            Réponse anonyme · CXENTRIX237 by RED TRAVEL ACADEMY · Mesurer. Transformer. Élever les standards.
          </footer>
        </article>
      )}
    </div>
  )
}
