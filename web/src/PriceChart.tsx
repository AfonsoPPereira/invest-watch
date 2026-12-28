import { createMemo, createSignal, Show } from 'solid-js'
import type { InvestmentDetail } from './api'
import { date, euros, signedPercent } from './format'

const WIDTH = 600
const HEIGHT = 160

export function PriceChart(props: { prices: InvestmentDetail['prices'] }) {
  const [selected, setSelected] = createSignal<number>()
  const last = () => props.prices.length - 1
  const points = createMemo(() => {
    const closes = props.prices.map(([, close]) => close)
    const low = Math.min(...closes)
    const height = Math.max(...closes) - low || 1

    return closes.map((close, i) => ({ x: (WIDTH * i) / (last() || 1), y: 6 + (HEIGHT - 12) * (1 - (close - low) / height) }))
  })
  const line = () => points().map(({ x, y }) => `${x.toFixed(1)},${y.toFixed(1)}`).join(' ')
  const change = () => props.prices[last()][1] / props.prices[0][1] - 1

  const select = (event: PointerEvent & { currentTarget: SVGSVGElement }) => {
    const box = event.currentTarget.getBoundingClientRect()
    const index = Math.round((last() * (event.clientX - box.left)) / box.width)
    setSelected(Math.min(Math.max(index, 0), last()))
  }
  const shown = () => props.prices[selected() ?? last()]

  return (
    <Show when={props.prices.length > 1}>
      <figure class="chart">
        <figcaption>
          Preço no último ano
          <span class="readout">
            {date(shown()[0])}: <strong>{euros(shown()[1])}</strong>
          </span>
        </figcaption>
        <svg
          viewBox={`0 0 ${WIDTH} ${HEIGHT}`}
          preserveAspectRatio="none"
          role="img"
          aria-label={`De ${euros(props.prices[0][1])} em ${date(props.prices[0][0])} para ${euros(props.prices[last()][1])} em ${date(props.prices[last()][0])}: ${signedPercent(change())}.`}
          onPointerMove={select}
          onPointerDown={select}
          onPointerLeave={() => setSelected()}
        >
          <polyline points={line()} />
          <Show when={selected() !== undefined}>
            <line x1={points()[selected()!].x} x2={points()[selected()!].x} y1="0" y2={HEIGHT} />
          </Show>
        </svg>
        <p class="help">Em euros e ajustado aos dividendos, por isso os preços antigos parecem mais baixos.</p>
      </figure>
    </Show>
  )
}
