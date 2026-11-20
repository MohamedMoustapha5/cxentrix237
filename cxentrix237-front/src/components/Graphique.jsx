import {
  ArcElement,
  BarController,
  BarElement,
  CategoryScale,
  Chart,
  DoughnutController,
  Filler,
  Legend,
  LinearScale,
  LineController,
  LineElement,
  PointElement,
  Tooltip,
} from 'chart.js'
import { useEffect, useRef } from 'react'

// Seuls les graphiques utilisés sont chargés (courbes, barres, anneaux) pour alléger l'application.
Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Filler, Legend, LinearScale, LineController, LineElement, PointElement, Tooltip)

Chart.defaults.font.family = "'Inter', system-ui, sans-serif"
Chart.defaults.color = '#4f5872'
Chart.defaults.plugins.legend.labels.boxWidth = 12

/**
 * Ligne de seuil pointillée (ex. seuil de non-conformité à 55), activée par
 * options.plugins.ligneSeuil = { valeur, axe: 'x' | 'y', couleur }.
 */
const ligneSeuil = {
  id: 'ligneSeuil',
  afterDatasetsDraw(chart, _arguments, options) {
    if (options?.valeur === undefined || options?.valeur === null) {
      return
    }
    const axe = chart.scales[options.axe ?? 'y']
    if (!axe) {
      return
    }
    const position = axe.getPixelForValue(options.valeur)
    const { ctx, chartArea } = chart
    ctx.save()
    ctx.strokeStyle = options.couleur ?? '#b3121a'
    ctx.lineWidth = 1.5
    ctx.setLineDash([5, 4])
    ctx.beginPath()
    if (axe.isHorizontal()) {
      ctx.moveTo(position, chartArea.top)
      ctx.lineTo(position, chartArea.bottom)
    } else {
      ctx.moveTo(chartArea.left, position)
      ctx.lineTo(chartArea.right, position)
    }
    ctx.stroke()
    ctx.restore()
  },
}

Chart.register(ligneSeuil)

/**
 * Graphique Chart.js. Le graphique n'est recréé que si ses données ou options changent réellement :
 * la configuration (sans fonction) est sérialisée et sert de clé. « libelle » décrit le graphique
 * pour les lecteurs d'écran.
 */
export default function Graphique({ type, donnees, options = {}, hauteur = 260, libelle }) {
  const canvas = useRef(null)
  const cle = JSON.stringify({ type, donnees, options })

  useEffect(() => {
    const { type: t, donnees: d, options: o } = JSON.parse(cle)
    const graphique = new Chart(canvas.current, {
      type: t,
      data: d,
      options: { responsive: true, maintainAspectRatio: false, ...o },
    })

    return () => graphique.destroy()
  }, [cle])

  return (
    <div className="relative w-full" style={{ height: hauteur }}>
      <canvas ref={canvas} role="img" aria-label={libelle} />
    </div>
  )
}
