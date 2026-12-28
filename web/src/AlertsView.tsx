import { useMutation, useQuery, useQueryClient } from '@tanstack/solid-query'
import { For, Index, Show } from 'solid-js'
import { fetchAlerts, saveAlertRule, type AlertRule } from './api'
import { ErrorMessage } from './ErrorMessage'
import { date, risk, signedPercent } from './format'

const DEFAULT_RULE: AlertRule = { active: true, kind: null, max_risk: 3, min_expected_percent: 1, frequency: 'changes' }

export function AlertsView() {
  const alerts = useQuery(() => ({ queryKey: ['alerts'], queryFn: fetchAlerts }))

  return (
    <>
      <ErrorMessage error={alerts.error} />
      <Show when={alerts.data} fallback={<p class="help">{alerts.isPending && 'A carregar…'}</p>}>
        {(data) => (
          <>
            <RuleForm rule={data().rule ?? DEFAULT_RULE} />
            <section class="panel">
              <h2>Avisos enviados</h2>
              <Show when={data().alerts.length} fallback={<p>Ainda nenhum. O próximo cálculo é feito de manhã.</p>}>
                <ul class="news">
                  <For each={data().alerts}>
                    {(alert) => (
                      <li>
                        <strong>{date(alert.sent_at)}</strong>:{' '}
                        {alert.picks
                          .map((p) => `${p.name} ${signedPercent(p.expected_return)} (risco ${risk(p.risk_level).toLowerCase()})`)
                          .join(', ')}
                      </li>
                    )}
                  </For>
                </ul>
              </Show>
            </section>
          </>
        )}
      </Show>
    </>
  )
}

function RuleForm(props: { rule: AlertRule }) {
  const queryClient = useQueryClient()
  const save = useMutation(() => ({
    mutationFn: saveAlertRule,
    onSuccess: (alerts) => queryClient.setQueryData(['alerts'], alerts),
  }))
  const submit = (event: SubmitEvent & { currentTarget: HTMLFormElement }) => {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    save.mutate({
      active: data.has('active'),
      kind: (data.get('kind') || null) as AlertRule['kind'],
      max_risk: Number(data.get('max_risk')),
      min_expected_percent: Number(data.get('min_expected_percent')),
      frequency: data.get('frequency') as AlertRule['frequency'],
    })
  }

  return (
    <form class="panel form" onSubmit={submit} onInput={() => save.reset()}>
      <h2>O que quer receber</h2>
      <p>O email traz os 5 maiores ganhos previstos e o que mais subiu no último mês, com o risco de cada um.</p>
      <label class="checkbox">
        <input type="checkbox" name="active" checked={props.rule.active} /> Receber avisos por email
      </label>
      <div class="filters">
        <div class="field">
          <label for="rule-kind">Tipo</label>
          <select id="rule-kind" name="kind" value={props.rule.kind ?? ''}>
            <option value="">Ações e ETFs</option>
            <option value="etf">Só ETFs</option>
            <option value="stock">Só ações</option>
          </select>
        </div>
        <div class="field">
          <label for="rule-risk">Risco até</label>
          <select id="rule-risk" name="max_risk" value={props.rule.max_risk}>
            <Index each={[1, 2, 3, 4, 5]}>{(level) => <option value={level()}>{risk(level())}</option>}</Index>
          </select>
        </div>
        <div class="field">
          <label for="rule-min">Ganho mínimo em 3 meses (%)</label>
          <input
            id="rule-min"
            name="min_expected_percent"
            type="number"
            min="0"
            max="50"
            step="0.1"
            value={props.rule.min_expected_percent}
            aria-describedby="rule-min-help"
            required
          />
        </div>
        <div class="field">
          <label for="rule-frequency">Quando</label>
          <select id="rule-frequency" name="frequency" value={props.rule.frequency}>
            <option value="changes">Quando entra alguém novo no top 5</option>
            <option value="weekly">Uma vez por semana</option>
          </select>
        </div>
      </div>
      <p id="rule-min-help" class="help">
        As previsões costumam ficar entre 0 e 3%. Com um mínimo mais alto pode não receber nada.
      </p>
      <ErrorMessage error={save.error} />
      <button type="submit" disabled={save.isPending}>
        Guardar avisos
      </button>
      <p role="status" class="success">
        {save.isSuccess && 'Guardado.'}
      </p>
    </form>
  )
}
