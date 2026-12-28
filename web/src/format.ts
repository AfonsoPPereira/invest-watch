const percentFormat = new Intl.NumberFormat('pt-PT', { style: 'percent', minimumFractionDigits: 1, maximumFractionDigits: 1 })
const signedFormat = new Intl.NumberFormat('pt-PT', {
  style: 'percent',
  minimumFractionDigits: 1,
  maximumFractionDigits: 1,
  signDisplay: 'exceptZero',
})
const wholeFormat = new Intl.NumberFormat('pt-PT', { style: 'percent', maximumFractionDigits: 0 })
const euroFormat = new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' })
const dateFormat = new Intl.DateTimeFormat('pt-PT', { day: 'numeric', month: 'short', year: 'numeric' })

export const percent = (fraction: number) => percentFormat.format(fraction)
export const signedPercent = (fraction: number) => signedFormat.format(fraction)
export const wholePercent = (fraction: number) => wholeFormat.format(fraction)
export const euros = (amount: number) => euroFormat.format(amount)
// A date without a time is midnight in UTC, which is still the day before in the Azores.
export const date = (value: string) => dateFormat.format(new Date(value.length === 10 ? `${value}T12:00:00` : value))

export const RISKS = ['Muito baixo', 'Baixo', 'Médio', 'Alto', 'Muito alto']
export const risk = (level: number) => RISKS[level - 1]
