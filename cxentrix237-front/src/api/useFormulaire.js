import { useState } from 'react'

/**
 * État d'un formulaire envoyé à l'API : valeurs, erreurs par champ (réponse 422) et message général.
 */
export function useFormulaire(valeursInitiales) {
  const [valeurs, setValeurs] = useState(valeursInitiales)
  const [erreurs, setErreurs] = useState({})
  const [message, setMessage] = useState(null)
  const [envoi, setEnvoi] = useState(false)

  function changer(champ, valeur) {
    setValeurs((precedentes) => ({ ...precedentes, [champ]: valeur }))
    setErreurs((precedentes) => ({ ...precedentes, [champ]: undefined }))
  }

  async function soumettre(action) {
    setEnvoi(true)
    setErreurs({})
    setMessage(null)

    try {
      return await action(valeurs)
    } catch (erreur) {
      const parChamp = Object.fromEntries(Object.entries(erreur.erreurs ?? {}).map(([champ, liste]) => [champ, liste[0]]))
      setErreurs(parChamp)
      setMessage(Object.keys(parChamp).length > 0 ? 'Corrigez les champs signalés.' : erreur.message)
      return null
    } finally {
      setEnvoi(false)
    }
  }

  return { valeurs, changer, erreurs, message, envoi, soumettre }
}
