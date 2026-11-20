import { useEffect, useId, useRef } from 'react'
import Icone from './Icone.jsx'

const VARIANTES_BOUTON = {
  principal: 'bg-marine text-white hover:bg-marine-fonce',
  secondaire: 'border border-champ bg-white text-marine hover:border-marine',
  danger: 'border border-non-conforme/30 bg-white text-non-conforme hover:bg-non-conforme-fond',
  discret: 'text-marine hover:bg-fond',
}

export function Bouton({ variante = 'principal', petit = false, className = '', type = 'button', ...props }) {
  return (
    <button
      type={type}
      className={`inline-flex cursor-pointer items-center justify-center gap-2 rounded-[10px] font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-60 ${
        petit ? 'min-h-9 px-3 text-[13px]' : 'min-h-11 px-4 text-sm'
      } ${VARIANTES_BOUTON[variante]} ${className}`}
      {...props}
    />
  )
}

/** Carte blanche bordée, avec un titre et des actions optionnels. */
export function Carte({ titre, sousTitre, actions, children, className = '' }) {
  return (
    <section className={`flex min-w-0 flex-col gap-4 rounded-[14px] border border-bordure bg-white p-5 ${className}`}>
      {(titre || actions) && (
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div className="flex min-w-0 flex-col gap-1">
            {titre && <h2 className="font-titre text-base font-bold text-encre">{titre}</h2>}
            {sousTitre && <p className="text-[13px] text-texte">{sousTitre}</p>}
          </div>
          {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
        </div>
      )}
      {children}
    </section>
  )
}

const TONS_BADGE = {
  succes: 'bg-excellence-fond text-excellence',
  info: 'bg-conforme-fond text-conforme',
  alerte: 'bg-surveiller-fond text-surveiller',
  danger: 'bg-non-conforme-fond text-non-conforme',
  neutre: 'bg-fond text-texte',
  marine: 'bg-marine text-white',
}

export function Badge({ ton = 'neutre', children }) {
  return (
    <span className={`inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ${TONS_BADGE[ton]}`}>
      {children}
    </span>
  )
}

export function Alerte({ ton = 'danger', children }) {
  if (!children) {
    return null
  }

  const classes = ton === 'succes' ? 'border-excellence/25 bg-excellence-fond text-excellence' : 'border-non-conforme/25 bg-non-conforme-fond text-non-conforme'

  return (
    <div role={ton === 'succes' ? 'status' : 'alert'} className={`flex gap-2.5 rounded-[10px] border p-3 text-sm ${classes}`}>
      <Icone nom={ton === 'succes' ? 'plan' : 'alerte'} taille={18} className="mt-0.5" />
      <span>{children}</span>
    </div>
  )
}

const CLASSE_SAISIE =
  'min-h-11 w-full rounded-[10px] border bg-white px-3 text-sm text-encre outline-none focus:border-marine focus:ring-2 focus:ring-marine/20'

/** Champ libellé avec message d'erreur. `as="select"` pour une liste déroulante. */
export function Champ({ libelle, erreur, aide, as = 'input', children, className = '', ...props }) {
  const id = useId()
  const Element = as

  return (
    <div className={`flex flex-col gap-1.5 ${className}`}>
      <label htmlFor={id} className="text-[13px] font-semibold text-encre">
        {libelle}
      </label>
      <Element
        id={id}
        aria-invalid={erreur ? true : undefined}
        aria-describedby={erreur ? `${id}-erreur` : undefined}
        className={`${CLASSE_SAISIE} ${erreur ? 'border-non-conforme' : 'border-champ'}`}
        {...props}
      >
        {children}
      </Element>
      {aide && !erreur && <p className="text-xs text-texte">{aide}</p>}
      {erreur && (
        <p id={`${id}-erreur`} className="text-xs font-medium text-non-conforme">
          {erreur}
        </p>
      )}
    </div>
  )
}

export function CaseACocher({ libelle, erreur, ...props }) {
  return (
    <div className="flex flex-col gap-1">
      <label className="flex min-h-8 cursor-pointer items-center gap-2.5 text-sm text-encre">
        <input type="checkbox" className="size-[18px] accent-marine" {...props} />
        {libelle}
      </label>
      {erreur && <p className="text-xs font-medium text-non-conforme">{erreur}</p>}
    </div>
  )
}

/** Fenêtre modale accessible (élément <dialog> natif : focus piégé, Échap pour fermer). */
export function Modale({ titre, ouverte, surFermeture, children, large = false }) {
  const reference = useRef(null)

  useEffect(() => {
    const dialogue = reference.current
    if (ouverte && !dialogue.open) {
      dialogue.showModal()
    } else if (!ouverte && dialogue.open) {
      dialogue.close()
    }
  }, [ouverte])

  return (
    <dialog
      ref={reference}
      onClose={surFermeture}
      className={`m-auto w-[calc(100%-2rem)] rounded-[18px] border border-bordure bg-white p-0 text-encre shadow-xl backdrop:bg-encre/50 ${
        large ? 'max-w-3xl' : 'max-w-lg'
      }`}
    >
      {ouverte && (
        <div className="flex max-h-[85vh] flex-col">
          <div className="flex items-center justify-between gap-3 border-b border-bordure px-6 py-4">
            <h2 className="font-titre text-lg font-bold">{titre}</h2>
            <button type="button" onClick={surFermeture} aria-label="Fermer" className="flex cursor-pointer p-1 text-texte hover:text-encre">
              <Icone nom="fermer" />
            </button>
          </div>
          <div className="overflow-y-auto px-6 py-5">{children}</div>
        </div>
      )}
    </dialog>
  )
}

/** Boutons Annuler / Enregistrer en pied de formulaire. */
export function PiedFormulaire({ envoi, surAnnulation, libelle = 'Enregistrer' }) {
  return (
    <div className="mt-2 flex flex-wrap justify-end gap-2">
      <Bouton variante="secondaire" onClick={surAnnulation}>
        Annuler
      </Bouton>
      <Bouton type="submit" disabled={envoi}>
        {envoi ? 'Enregistrement…' : libelle}
      </Bouton>
    </div>
  )
}

export function Chargement({ texte = 'Chargement…' }) {
  return (
    <p role="status" className="text-sm text-texte">
      {texte}
    </p>
  )
}
