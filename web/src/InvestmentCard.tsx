import { useQuery } from '@tanstack/solid-query'
import { createSignal, For, Index, Show } from 'solid-js'
import { fetchInvestment, type Investment, type Sort } from './api'
import { ErrorMessage } from './ErrorMessage'
import { date, percent, risk, signedPercent, wholePercent } from './format'
import { PriceChart } from './PriceChart'
import { RangeBar } from './RangeBar'

const HEADLINES = {
  balance: ['expected_return', 'previsto a 3 meses'],
  expected_return: ['expected_return', 'previsto a 3 meses'],
  gain_week: ['gain_week', 'na última semana'],
  gain_month: ['gain_month', 'no último mês'],
  gain_year: ['gain_year', 'no último ano'],
} as const

const tone = (score: number) => (score > 0.1 ? 'positivas' : score < -0.1 ? 'negativas' : 'neutras')

export function InvestmentCard(props: { investment: Investment; sort: Sort }) {
  const [isOpen, setIsOpen] = createSignal(false)
  const headline = () => HEADLINES[props.sort]

  return (
    <li class="card">
      <div class="card-head">
        <div>
          <h3>{props.investment.name}</h3>
          <p class="help">
            {props.investment.kind === 'etf' ? 'ETF' : 'Ação'} · {props.investment.category} · {props.investment.symbol}
          </p>
        </div>
        <p class="gain">
          <strong>{signedPercent(props.investment[headline()[0]])}</strong>
          <small>{headline()[1]}</small>
        </p>
      </div>
      <p class="risk">
        <span class="risk-steps" aria-hidden="true">
          <Index each={[1, 2, 3, 4, 5]}>
            {(step) => <span classList={{ on: step() <= props.investment.risk_level }} />}
          </Index>
        </span>
        <span>
          Risco <strong>{risk(props.investment.risk_level).toLowerCase()}</strong> ·{' '}
          {wholePercent(props.investment.loss_probability)} de hipóteses de perder dinheiro em 3 meses
        </span>
      </p>
      <RangeBar investment={props.investment} />
      <details onToggle={(event) => setIsOpen(event.currentTarget.open)}>
        <summary>Porquê, preço e notícias</summary>
        <Show when={isOpen()}>
          <Detail investment={props.investment} />
        </Show>
      </details>
    </li>
  )
}

function Detail(props: { investment: Investment }) {
  const detail = useQuery(() => ({
    queryKey: ['investment', props.investment.symbol],
    queryFn: () => fetchInvestment(props.investment.symbol),
  }))

  return (
    <>
      <dl class="facts">
        <div>
          <dt>Tendência em 12 meses, sem contar o último</dt>
          <dd>{signedPercent(props.investment.momentum)}</dd>
        </div>
        <div>
          <dt>Notícias da semana ({props.investment.news_count})</dt>
          <dd>{props.investment.news_count ? tone(props.investment.news_score) : 'nenhuma'}</dd>
        </div>
        <div>
          <dt>Oscilação típica num ano</dt>
          <dd>{percent(props.investment.volatility)}</dd>
        </div>
        <div>
          <dt>Maior queda em 3 anos</dt>
          <dd>{percent(props.investment.max_drawdown)}</dd>
        </div>
        <div>
          <dt>Semana, mês e ano</dt>
          <dd>
            {signedPercent(props.investment.gain_week)}, {signedPercent(props.investment.gain_month)},{' '}
            {signedPercent(props.investment.gain_year)}
          </dd>
        </div>
        <div>
          <dt>Último fecho</dt>
          <dd>{date(props.investment.price_date)}</dd>
        </div>
      </dl>
      <ErrorMessage error={detail.error} />
      <Show when={detail.data} fallback={<p class="help">{detail.isPending && 'A carregar…'}</p>}>
        {(data) => (
          <>
            <PriceChart prices={data().prices} />
            <Show when={data().news.length}>
              <h4>Notícias recentes</h4>
              <ul class="news">
                <For each={data().news}>
                  {(item) => (
                    <li>
                      <a href={item.url} target="_blank" rel="noreferrer">
                        {item.title}
                      </a>
                      <span class="help">
                        {' '}
                        {item.source}, {date(item.published_at)}
                      </span>
                    </li>
                  )}
                </For>
              </ul>
            </Show>
          </>
        )}
      </Show>
    </>
  )
}
