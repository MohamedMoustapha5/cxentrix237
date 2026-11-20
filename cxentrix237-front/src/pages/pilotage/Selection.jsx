import { Badge } from '../../components/ui.jsx'

/** Sélecteurs de site et de mois, avec la mention « provisoire » d'une évaluation non clôturée. */
export default function BarreSelection({ selection, donnees }) {
  const sites = selection.client?.sites ?? []
  const periodes = donnees?.periodes ?? []

  return (
    <div className="flex flex-wrap items-center gap-2">
      {donnees?.client?.logo_url && (
        <img src={donnees.client.logo_url} alt={`Logo ${donnees.client.raison_sociale}`} className="h-10 max-w-28 rounded-md border border-bordure bg-white object-contain p-1" />
      )}
      {sites.length > 1 && (
        <select
          aria-label="Choisir le site"
          value={selection.site?.id ?? ''}
          onChange={(e) => selection.choisir({ site: Number(e.target.value) })}
          className="min-h-10 rounded-[10px] border border-champ bg-white px-3 text-sm font-semibold text-marine"
        >
          {sites.map((s) => (
            <option key={s.id} value={s.id}>
              {s.nom_site}
            </option>
          ))}
        </select>
      )}
      {periodes.length > 0 && (
        <select
          aria-label="Choisir le mois"
          value={donnees?.periode?.id ?? ''}
          onChange={(e) => selection.choisir({ periode: Number(e.target.value) })}
          className="min-h-10 rounded-[10px] border border-champ bg-white px-3 text-sm font-semibold text-marine"
        >
          {periodes.map((p) => (
            <option key={p.id} value={p.id}>
              {p.libelle}
              {p.provisoire ? ' (provisoire)' : ''}
            </option>
          ))}
        </select>
      )}
      {donnees?.evaluation?.provisoire && <Badge ton="alerte">Évaluation {donnees.evaluation.statut.libelle.toLowerCase()} : scores provisoires</Badge>}
    </div>
  )
}
