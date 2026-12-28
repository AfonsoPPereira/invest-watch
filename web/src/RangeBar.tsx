import type { Investment } from './api'
import { signedPercent } from './format'

// Every bar uses the same scale, so that a wider bar always means more risk.
const MIN = -0.4
const MAX = 0.5
const position = (value: number) => `${(100 * (Math.min(Math.max(value, MIN), MAX) - MIN)) / (MAX - MIN)}%`

export function RangeBar(props: { investment: Investment }) {
  return (
    <div class="range">
      <div class="range-track" aria-hidden="true">
        <span class="range-zero" style={{ left: position(0) }} />
        <span
          class="range-fill"
          style={{
            left: position(props.investment.low_return),
            right: `calc(100% - ${position(props.investment.high_return)})`,
          }}
        />
        <span class="range-dot" style={{ left: position(props.investment.expected_return) }} />
      </div>
      <p class="help">
        Intervalo provável: {signedPercent(props.investment.low_return)} a {signedPercent(props.investment.high_return)}
      </p>
    </div>
  )
}
