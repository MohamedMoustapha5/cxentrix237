import Icone from '../components/Icone.jsx'

/** Écran prévu au plan de développement mais pas encore livré. */
export default function EnPreparation({ lien }) {
  return (
    <section className="flex max-w-2xl flex-col gap-3 rounded-[14px] border border-bordure bg-white p-6">
      <div className="flex items-center gap-3 text-marine">
        <Icone nom="chantier" taille={24} />
        <h2 className="font-titre text-lg font-bold">Écran en préparation</h2>
      </div>
      <p className="text-texte">{lien.description}</p>
      <p className="text-sm text-texte">
        Livraison prévue à l’<strong className="text-encre">étape {lien.etape}</strong> du plan de développement.
      </p>
    </section>
  )
}
