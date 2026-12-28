import { QueryClient, QueryClientProvider } from '@tanstack/solid-query'
import { render, screen } from '@solidjs/testing-library'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, expect, test, vi } from 'vitest'
import type { Investment } from './api'
import App from './App'

const investment: Investment = {
  symbol: 'EDP.LS',
  name: 'EDP',
  kind: 'stock',
  category: 'Energia',
  expected_return: 0.023,
  low_return: -0.112,
  high_return: 0.164,
  loss_probability: 0.437,
  volatility: 0.21,
  max_drawdown: -0.3,
  risk_level: 3,
  momentum: 0.2,
  news_score: 0.3,
  news_count: 9,
  gain_week: 0.01,
  gain_month: -0.02,
  gain_year: 0.358,
  price_date: '2026-12-24',
}

type Answer = { status?: number; body?: unknown }
let answers: Record<string, Answer>
const requests: { path: string; body?: unknown }[] = []

beforeEach(() => {
  requests.length = 0
  answers = {
    'GET /api/session': { body: { email: null } },
    'GET /api/ranking': { body: { updated_at: '2026-12-28T07:02:00Z', backtest: null, items: [investment] } },
    'GET /api/alert-rule': { body: { rule: null, alerts: [] } },
  }
  vi.stubGlobal('fetch', async (path: string, options: RequestInit) => {
    const key = `${options.method} ${path.split('?')[0]}`
    requests.push({ path: `${options.method} ${path}`, body: options.body && JSON.parse(String(options.body)) })
    const { status = 200, body } = answers[key] ?? { status: 404 }

    return new Response(status === 204 ? null : JSON.stringify(body ?? {}), { status })
  })
  render(() => (
    <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
      <App />
    </QueryClientProvider>
  ))
})
afterEach(() => vi.unstubAllGlobals())

test('shows the forecast with its risk, and the gain that the list is sorted by', async () => {
  expect(await screen.findByRole('heading', { name: 'EDP' })).toBeVisible()
  expect(screen.getByText('+2,3%')).toBeVisible()
  expect(screen.getByText(/44% de hipóteses de perder dinheiro/)).toHaveTextContent('Risco médio')
  expect(screen.getByText(/Intervalo provável/)).toHaveTextContent('-11,2% a +16,4%')

  await userEvent.selectOptions(screen.getByLabelText('Ordenar por'), 'gain_year')
  await userEvent.selectOptions(screen.getByLabelText('Risco até'), '3')
  expect(await screen.findByText('+35,8%')).toBeVisible()
  expect(requests.at(-1)?.path).toBe('GET /api/ranking?sort=gain_year&kind=&max_risk=3')
})

test('loads prices and news only when asked', async () => {
  answers['GET /api/instruments/EDP.LS'] = {
    body: {
      prices: [
        ['2026-01-02', 4],
        ['2026-12-24', 5],
      ],
      news: [
        {
          title: 'EDP sobe',
          url: 'https://news.google.com/a',
          source: 'Jornal',
          sentiment: 1,
          published_at: '2026-12-27T10:00:00Z',
        },
      ],
    },
  }
  await userEvent.click(await screen.findByText('Porquê, preço e notícias'))

  expect(await screen.findByRole('link', { name: 'EDP sobe' })).toHaveAttribute('href', 'https://news.google.com/a')
  expect(screen.getByRole('img')).toHaveAccessibleName(/: \+25,0%\.$/)
  expect(screen.getByText('positivas')).toBeVisible()
})

test('logs in, shows why it failed, and saves the alerts', async () => {
  answers['POST /api/session'] = { status: 422, body: { message: 'O email ou a palavra-passe não estão certos.' } }
  await userEvent.click(screen.getByRole('button', { name: 'Avisos por email' }))
  await userEvent.type(screen.getByLabelText('Email'), 'ana@example.com')
  await userEvent.type(screen.getByLabelText('Palavra-passe'), 'correct horse battery')
  await userEvent.click(screen.getByRole('button', { name: 'Entrar' }))
  expect(await screen.findByRole('alert')).toHaveTextContent('O email ou a palavra-passe não estão certos.')

  answers['POST /api/session'] = { body: { email: 'ana@example.com' } }
  await userEvent.click(screen.getByRole('button', { name: 'Entrar' }))
  await userEvent.selectOptions(await screen.findByLabelText('Risco até'), '2')

  const rule = { active: true, kind: null, max_risk: 2, min_expected_percent: 1, frequency: 'changes' }
  answers['PUT /api/alert-rule'] = { body: { rule, alerts: [] } }
  await userEvent.click(screen.getByRole('button', { name: 'Guardar avisos' }))
  expect(await screen.findByText('Guardado.')).toBeVisible()
  expect(requests.at(-1)?.body).toEqual(rule)
})
