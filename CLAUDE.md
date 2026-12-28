# Invest Watch: instructions for Claude Code

Ranks stocks and ETFs by expected gain and risk, and emails the top. Read `docs/PLAN.md` before changing the model or the data import.

## Structure

- `api/`: Laravel 13, PostgreSQL, PHPUnit. PHP runs in Docker: `docker compose exec api php artisan ...`
- `web/`: SolidJS, TypeScript, Vite, Vitest. Do not destructure props

## Working rules

- Never commit to `main`. Show the diff and ask before you commit, push or open a pull request.
- Write tests with the code, and run tests and linters before saying a step is done.
- Conventional messages (`feat:`, `fix:`, `chore:`, `test:`, `docs:`).
- Code, comments, commits and docs in English. Interface in European Portuguese.

## Domain rules

- Never show an expected gain without its risk.
- Bad data must never replace good data. Imports are transactional and idempotent.
- Do not make forecasts look more certain than the backtest shows.
- Tests never call Yahoo or Google.
- Test settings in `phpunit.xml` must stay as `<server force="true">`. With `<env>`, the tests wipe the development database.
