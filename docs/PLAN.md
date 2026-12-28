# Invest Watch: design

## 1. Scope

**User story:** I see which stocks and ETFs have the highest expected gain and how risky each one is. I choose the risk that I accept, and I get an email when the top changes.

| Included | Later | Out |
|---|---|---|
| Fixed list of instruments | Watchlist per user | Buying and selling |
| Three-month forecast with a range | Browser notifications | Personal advice |
| News tone from headlines | News tone from a language model | Intraday prices |
| Email alerts | Comparing old forecasts with what happened | Crypto, options |

## 2. Data

| Source | Used for | Checks |
|---|---|---|
| Yahoo Finance chart endpoint | 10 years of adjusted closes, exchange rates | Symbol, currency, positive prices, no daily change above 4 times, history not much shorter than before |
| Google News RSS | Headlines of the last 7 days | Valid feed, recent date, link to Google News |

Facts found in the real answers:

- During a session, the last price is not a closing price. It is dropped until the exchange closes.
- `USDEUR=X` is answered sometimes as `USDEUR=X` and sometimes as `EUR=X`. The app asks for `EUR=X`.
- Xetra answers have a few null prices, which are skipped.

## 3. Model

A pure calculation in `App\Forecasting\Model`, in euros, over 63 sessions:

```
volatility = yearly volatility of the last 252 daily changes, scaled to 63 sessions
premium    = min(0.25 * yearly volatility, 4%) per year
expected   = 2% per year + premium
           + 0.05 * volatility * trend   (-2 to 2)
           + 0.05 * volatility * news    (-1 to 1)
range      = 80% of a log-normal distribution around it
balance    = (expected - 2% per year) / volatility
```

- **Trend** is the gain from 12 months to 1 month ago divided by volatility, ranked against the other instruments.
- **News** is the sum of headline tones divided by the number of headlines plus 5, so few headlines count less.
- **Risk level** comes from yearly volatility: below 8%, 15%, 22%, 32%, or above.
- 2%, 0.25, 4% and 0.05 are assumptions, not fitted values. They keep forecasts modest: most are between 0 and 3%.

**Backtest.** Every update replays the model once a month over the stored history, without news. On 2026-12-28, over 107 months, 81% of the results were inside the 80% range. The top 5 by expected gain made 7.6% in three months on average, against 4.5% for the whole list, and beat it in 61% of the months. Three-month periods overlap and the list was chosen with hindsight, so read these numbers as optimistic.

## 4. Data model

| Table | Content |
|---|---|
| `instruments` | Copy of `config/universe.php`. Removed ones become inactive |
| `prices` | Adjusted closes, in the original currency and in euros |
| `news` | Headlines and tone, kept for 30 days |
| `forecasts` | One row per instrument and day. Past days are kept |
| `market_runs` | Status, failures per source, backtest |
| `alert_rules` | One per user: kind, risk limit, minimum gain, frequency |
| `alerts` | Copy of what each email said |

## 5. Decisions

1. **Bad data never replaces good data.** Each instrument is checked and replaced in one transaction. If most prices fail, the run fails and the last forecasts stay. An instrument without prices for 10 days leaves the ranking.
2. **History is replaced, not appended.** Every dividend or split changes the adjusted past.
3. **Floats for statistics.** Stored prices are decimals. Returns and probabilities are estimates, so floats are enough.
4. **No alert spam.** An email goes out only when someone who was not announced in the last 30 days enters the top 5, or once a week. It is recorded only if the mail server accepts it.
5. **One container in production.** The scheduler runs beside the server and also works through the queue. There is no Redis.
6. **Solid 1.9, not 2.** The stable versions of the Vite plugin, TanStack Query and the testing library do not support Solid 2 yet.
