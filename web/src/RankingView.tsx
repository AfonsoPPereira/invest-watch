import { keepPreviousData, useQuery } from '@tanstack/solid-query'
import { createSignal, For, Index, Show } from 'solid-js'
import { fetchRanking, type Filters } from './api'
import { ErrorMessage } from './ErrorMessage'
import { date, risk } from './format'
import { InvestmentCard } from './InvestmentCard'
import { TrackRecord } from './TrackRecord'

export function RankingView() {
  const [filters, setFilters] = createSignal<Filters>({ sort: 'balance', kind: '', max_risk: 5 })
  const change = (values: Partial<Filters>) => setFilters({ ...filters(), ...values })
  const ranking = useQuery(() => ({
    queryKey: ['ranking', filters()],
    queryFn: () => fetchRanking(filters()),
    placeholderData: keepPreviousData,
  }))

  return (
    <>
      <form class="panel filters" onSubmit={(event) => event.preventDefault()}>
        <div class="field">
          <label for="sort">Ordenar por</label>
          <select id="sort" value={filters().sort} onChange={(e) => change({ sort: e.target.value as Filters['sort'] })}>
            <optgroup label="Previsão a 3 meses">
              <option value="balance">Equilíbrio ganho e risco</option>
              <option value="expected_return">Maior ganho previsto</option>
            </optgroup>
            <optgroup label="O que já subiu">
              <option value="gain_week">Última semana</option>
              <option value="gain_month">Último mês</option>
              <option value="gain_year">Último ano</option>
            </optgroup>
          </select>
        </div>
        <div class="field">
          <label for="kind">Tipo</label>
          <select id="kind" value={filters().kind} onChange={(e) => change({ kind: e.target.value as Filters['kind'] })}>
            <option value="">Ações e ETFs</option>
            <option value="etf">Só ETFs</option>
            <option value="stock">Só ações</option>
          </select>
        </div>
        <div class="field">
          <label for="max-risk">Risco até</label>
          <select id="max-risk" value={filters().max_risk} onChange={(e) => change({ max_risk: Number(e.target.value) })}>
            <Index each={[1, 2, 3, 4, 5]}>{(level) => <option value={level()}>{risk(level())}</option>}</Index>
          </select>
        </div>
      </form>

      <ErrorMessage error={ranking.error} />
      <Show when={ranking.data} fallback={<p class="help">{ranking.isPending && 'A carregar…'}</p>}>
        {(data) => (
          <>
            <Show
              when={data().updated_at}
              fallback={<p class="panel">Ainda não há previsões. A primeira atualização demora cerca de 2 minutos.</p>}
            >
              {(updatedAt) => (
                <section aria-busy={ranking.isPlaceholderData}>
                  <h2>Top {data().items.length || ''}</h2>
                  <p class="help" role="status">
                    {data().items.length ? `Atualizado em ${date(updatedAt())}.` : 'Nada corresponde a estes filtros.'}
                  </p>
                  <ol class="cards">
                    <For each={data().items}>
                      {(investment) => <InvestmentCard investment={investment} sort={filters().sort} />}
                    </For>
                  </ol>
                </section>
              )}
            </Show>
            <Show when={data().backtest}>{(backtest) => <TrackRecord backtest={backtest()} />}</Show>
          </>
        )}
      </Show>
    </>
  )
}
