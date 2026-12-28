export type Kind = 'etf' | 'stock'
export type Sort = 'balance' | 'expected_return' | 'gain_week' | 'gain_month' | 'gain_year'

// Returns are fractions: 0.05 is 5%. Forecasts are for three months, in euros.
export type Investment = {
  symbol: string
  name: string
  kind: Kind
  category: string
  expected_return: number
  low_return: number
  high_return: number
  loss_probability: number
  volatility: number
  max_drawdown: number
  risk_level: number
  momentum: number
  news_score: number
  news_count: number
  gain_week: number
  gain_month: number
  gain_year: number
  price_date: string
}

export type Backtest = {
  from: string
  to: string
  months: number
  range_hits: number
  top_return: number
  average_return: number
  top_wins: number
  top_losses: number
}

export type Ranking = { updated_at: string | null; backtest: Backtest | null; items: Investment[] }
export type Filters = { sort: Sort; kind: Kind | ''; max_risk: number }

export type Headline = { title: string; url: string; source: string; sentiment: number; published_at: string }
export type InvestmentDetail = { prices: [date: string, close: number][]; news: Headline[] }

export type AlertRule = {
  active: boolean
  kind: Kind | null
  max_risk: number
  min_expected_percent: number
  frequency: 'changes' | 'weekly'
}
export type SentAlert = { id: number; sent_at: string; picks: Investment[]; gainers: Investment[] }
export type Alerts = { rule: AlertRule | null; alerts: SentAlert[] }

export type Credentials = { email: string; password: string }
export type Session = { email: string | null }

export class ApiError extends Error {
  readonly status: number

  constructor(status: number, message: string) {
    super(message)
    this.status = status
  }
}

async function request<T>(method: string, path: string, body?: object): Promise<T> {
  const response = await fetch(`/api${path}`, {
    method,
    headers: { Accept: 'application/json', ...(body && { 'Content-Type': 'application/json' }) },
    body: body && JSON.stringify(body),
  })
  if (!response.ok) {
    // Only validation messages are written for the person who reads them.
    const message = response.status === 422 ? (await response.json()).message : ''
    throw new ApiError(response.status, message)
  }

  return response.status === 204 ? (undefined as T) : response.json()
}

export const fetchRanking = ({ sort, kind, max_risk }: Filters) =>
  request<Ranking>('GET', `/ranking?${new URLSearchParams({ sort, kind, max_risk: String(max_risk) })}`)
export const fetchInvestment = (symbol: string) =>
  request<InvestmentDetail>('GET', `/instruments/${encodeURIComponent(symbol)}`)

export const fetchSession = () => request<Session>('GET', '/session')
export const signUp = (credentials: Credentials) => request<Session>('POST', '/users', credentials)
export const logIn = (credentials: Credentials) => request<Session>('POST', '/session', credentials)
export const logOut = () => request<void>('DELETE', '/session')

export const fetchAlerts = () => request<Alerts>('GET', '/alert-rule')
export const saveAlertRule = (rule: AlertRule) => request<Alerts>('PUT', '/alert-rule', rule)
