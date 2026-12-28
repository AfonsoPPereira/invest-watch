import { useMutation, useQuery, useQueryClient } from '@tanstack/solid-query'
import { createEffect, createSignal, Match, on, Show, Switch } from 'solid-js'
import { AlertsView } from './AlertsView'
import { fetchSession, logOut } from './api'
import { AuthForm } from './AuthForm'
import { ErrorMessage } from './ErrorMessage'
import { RankingView } from './RankingView'

export default function App() {
  const queryClient = useQueryClient()
  const [isOnAlerts, setIsOnAlerts] = createSignal(false)
  // If this fails, the public page still works.
  const session = useQuery(() => ({ queryKey: ['session'], queryFn: fetchSession, staleTime: Infinity }))
  const leave = useMutation(() => ({
    mutationFn: logOut,
    onSuccess: () => {
      setIsOnAlerts(false)
      // Nothing of this account may stay for the next person on this browser.
      queryClient.removeQueries({ queryKey: ['alerts'] })
      queryClient.setQueryData(['session'], { email: null })
    },
  }))
  const email = () => session.data?.email

  // The button that was used may be gone, and keyboard users would start from the top.
  let title!: HTMLHeadingElement
  createEffect(on([isOnAlerts, email], () => document.activeElement === document.body && title.focus(), { defer: true }))

  return (
    <>
      <header>
        <div class="top">
          <p class="brand">Invest Watch</p>
          <nav>
            <button type="button" class="link" onClick={() => setIsOnAlerts(!isOnAlerts())}>
              {isOnAlerts() ? 'Ver investimentos' : 'Avisos por email'}
            </button>
            <Show when={email()}>
              <button type="button" class="link" disabled={leave.isPending} onClick={() => leave.mutate()}>
                Sair
              </button>
            </Show>
          </nav>
        </div>
        <ErrorMessage error={leave.error} />
        <h1 ref={title} tabIndex={-1}>
          {isOnAlerts() ? 'Avisos por email' : 'Que ações e ETFs podem render mais, e com que risco?'}
        </h1>
        <Show when={isOnAlerts()} fallback={<p>Previsões a 3 meses, calculadas todos os dias a partir de preços e notícias.</p>}>
          <p class="help">{email()}</p>
        </Show>
      </header>

      <main>
        <Switch fallback={<RankingView />}>
          <Match when={isOnAlerts() && email()}>
            <AlertsView />
          </Match>
          <Match when={isOnAlerts()}>
            <AuthForm />
          </Match>
        </Switch>
      </main>

      <footer>
        <h2>Antes de investir</h2>
        <ul>
          <li>Isto são estimativas estatísticas, não é aconselhamento financeiro. Pode perder dinheiro.</li>
          <li>A previsão junta o ganho habitual para aquele risco, a tendência do último ano e o tom das notícias.</li>
          <li>O tom das notícias vem de contar palavras nos títulos. Pesa pouco, porque falha muitas vezes.</li>
          <li>Os ganhos estão em euros e incluem dividendos, mas não comissões nem impostos.</li>
          <li>Só acompanha uma lista escolhida de ETFs e ações, não o mercado todo.</li>
        </ul>
        <p>Preços do Yahoo Finance e títulos do Google Notícias, para uso pessoal. Projeto independente.</p>
      </footer>
    </>
  )
}
