# Years Apart — Monorepo

Cultural heritage guessing game (MSc course project, 7-person Scrum team). Players see two Europeana artifacts and guess which one is older.

## Where things are
| Path | What | Agent instructions |
| :--- | :--- | :--- |
| `api/` | Laravel 13 (PHP 8.5) REST API, Sanctum, API Platform docs, Filament admin | `api/CLAUDE.md` (Laravel Boost + our rules in `api/.ai/guidelines/`) |
| `client/` | React 19 + Vite 8 + Tailwind CSS 4 SPA | `client/CLAUDE.md` (mentor mode; React skills in `client/.claude/skills/` load when Claude is started in `client/`) |
| `docker/` | FrankenPHP Caddyfiles, PHP ini, MySQL init scripts | — |
| `docs/architecture/` | **Source of truth** for architecture, plus the ADR log (`01_architecture_decision_log.md`) | — |
| `docs/wiki/` | Project description, functional requirements (FR-xx), team roles | — |

## Docker only
- No PHP, Composer or Node on the host. Run everything through the containers from the repo root:
  - `docker compose exec api php artisan …` / `docker compose exec api composer …`
  - `docker compose exec client npm …`
- There is a single root `.env` (from `.env.example`). Never create `api/.env` or `client/.env`, and never commit `.env`.
- Local URLs: SPA http://localhost:5173 · API http://localhost:8000 · API docs http://localhost:8000/api/docs
- The `laravel-boost` MCP server (`.mcp.json`) runs inside the `api` container, so the stack must be up (`docker compose up -d`).

## Git workflow (mandatory)
- Work on the Jira story branch (`SCRUM-XX`). The **first commit** of a story uses the Jira story title exactly, e.g. `SCRUM-59: Integrate API Platform for Interactive OpenAPI / Swagger REST Documentation`. Later commits keep the `SCRUM-XX:` prefix.
- **Ask before every `git add` and `git commit`. Never push.**
- Line endings are LF (`.gitattributes`).
