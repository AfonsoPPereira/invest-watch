import type { Backtest } from './api'
import { date, signedPercent, wholePercent } from './format'

export function TrackRecord(props: { backtest: Backtest }) {
  return (
    <section class="panel">
      <h2>Estas previsões acertam?</h2>
      <p>
        Repetimos o cálculo em {props.backtest.months} meses do passado, de {date(props.backtest.from)} a{' '}
        {date(props.backtest.to)}, só com os preços conhecidos em cada dia.
      </p>
      <dl class="facts">
        <div>
          <dt>Resultados dentro do intervalo provável (o objetivo é 80%)</dt>
          <dd>{wholePercent(props.backtest.range_hits)}</dd>
        </div>
        <div>
          <dt>Ganho médio do top 5 em 3 meses</dt>
          <dd>{signedPercent(props.backtest.top_return)}</dd>
        </div>
        <div>
          <dt>Ganho médio de toda a lista em 3 meses</dt>
          <dd>{signedPercent(props.backtest.average_return)}</dd>
        </div>
        <div>
          <dt>Vezes em que o top 5 ganhou à lista</dt>
          <dd>{wholePercent(props.backtest.top_wins)}</dd>
        </div>
        <div>
          <dt>Vezes em que o top 5 perdeu dinheiro</dt>
          <dd>{wholePercent(props.backtest.top_losses)}</dd>
        </div>
      </dl>
      <p class="help">
        O passado parece melhor do que foi: a lista só tem empresas que hoje conhecemos por terem corrido bem. O teste
        também não inclui notícias, comissões nem impostos.
      </p>
    </section>
  )
}
