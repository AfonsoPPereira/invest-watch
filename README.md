# Invest Watch

Ranks stocks and ETFs by **expected gain over the next three months, always next to the risk**, and emails you the top when it changes. Sibling of [Tarifa Watch](https://github.com/AfonsoPPereira/tarifa-watch). The interface is in European Portuguese.

> Statistical estimates, not financial advice. You can lose money.

## What it does

- Follows 52 instruments: 21 UCITS ETFs and 31 American, European and Portuguese stocks
- Shows for each one the expected gain, the likely range, the chance of a loss and a risk level from 1 to 5
- Sorts by balance between gain and risk, by expected gain, or by what already rose in a week, month or year
- Explains each forecast with the trend, the tone of the news, the price chart and the headlines
- Tests the model on past prices every day and shows the result, good or bad
- Emails the top 5 expected gains and last month's top 5, within the risk you accept
- Installs on phones and computers

## Try it

You need Docker, and ports 3020, 5193, 5452 and 8035 free. They do not clash with Tarifa Watch.

```bash
docker compose up --build --detach --wait
docker compose exec api php artisan market:update
```

The second command downloads real prices and news, and takes about 2 minutes. Then open http://localhost:5193. Emails are not delivered: read them at http://localhost:8035.

While the containers run, the market is updated every morning after 7:00 (Lisbon) and alerts follow. `php artisan alerts:send` checks the alerts now.

To follow other instruments, edit [api/config/universe.php](api/config/universe.php) and run `market:update` again.

## How it works

```mermaid
flowchart LR
  Prices[Yahoo Finance] -->|daily| Check[Check and import]
  News[Google News] -->|daily| Check
  Check --> DB[(PostgreSQL)]
  DB --> Model[Forecast and backtest]
  Model --> API[Laravel API]
  API --> Web[SolidJS app]
  Model -->|one job per user| Email[Alert email]
```

| Part | Technology |
|---|---|
| API and jobs | Laravel 13, PHP 8.5, FrankenPHP, PostgreSQL |
| Web | SolidJS, TypeScript, Vite, TanStack Query |
| Tests | PHPUnit, Vitest, Playwright with axe |

[docs/PLAN.md](docs/PLAN.md) explains the model, the data model and the decisions.

### Known limits

- Neither source is an official API. Yahoo's endpoint is undocumented and can change, and the Google News feed is for personal, non-commercial use. A public version needs licensed data.
- The tone of the news counts words in headlines. It misses context, and its effect cannot be tested on the past, because there is no archive.
- The backtest flatters the model, because the list only has instruments that are well known today.
- Email addresses are not confirmed, and accounts cannot be deleted from the interface.
- The alert email has not been tested with a real mail provider.

## Development

```bash
docker compose exec db createdb -U postgres invest_watch_test # once
docker compose exec api php artisan test
docker compose exec api vendor/bin/pint
docker compose exec web npm test
docker compose exec web npm run lint
```

The end-to-end tests build the production image and test it with invented prices. They need Node.js 26 on your computer:

```bash
cd web
npm install
npx playwright install chromium # once
npm run e2e
```

## Production

One container serves the web app and the API, and runs the scheduler. It listens on port 8000 and expects a proxy that provides HTTPS.

| Variable | Value |
|---|---|
| `APP_KEY` | Output of `php artisan key:generate --show` |
| `APP_URL` | Public address, for the link in the email |
| `DB_URL` | PostgreSQL connection string |
| `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Mail server. Without it, emails only go to the log |

The code is available under the [MIT licence](LICENSE). It does not cover the data.
