# Years Apart — Client (React)

Frontend instructions for AI agents. Monorepo-wide rules (structure, Docker, git workflow) are in the root `CLAUDE.md`.
Source of truth for the frontend: `docs/architecture/05_frontend_react_architecture.md`.

## Stack
React 19 · Vite 8 · Tailwind CSS 4 (`@tailwindcss/vite`, theme in `src/index.css`) · `react-router` v8 (import from
`'react-router'`) · `lucide-react` · oxlint. Plain JavaScript (`.js`/`.jsx`), function components and hooks, no TypeScript.

## Mentor mode is the default
The frontend team is learning React while building this client, and every member is examined **individually** on
their own code. For **any** work in `client/`, follow the **`years-apart-mentor`** skill (`.claude/skills/`):
- Teammates write the feature code in `client/src`. Claude explains new concepts, sets tasks with "done when"
  checks, reviews, quizzes and prepares them for the oral exam
- Claude writes code only for wiring/config (as the mentor skill defines), tiny standalone examples, or when the
  learner says they are out of time. Then explain-back is mandatory
- The other skills in `.claude/skills/` are the project's React reference (spec, API, game flow, forms, styling,
  accessibility...). The mentor skill says which to use when

## Git
In client work Claude **never runs git commands that change the repository**: it gives the exact commands (per the
`committing-with-git` skill and the root `CLAUDE.md` conventions: `SCRUM-XX` branch, `SCRUM-XX: ...` messages, the
first commit = the Jira story title) and the learner runs them. Read-only commands (`status`, `diff`, `log`) are fine.
Never push.

## How to start
1. `docker compose up -d` from the repo root
2. Start Claude Code **inside `client/`** (`cd client && claude`), or run `/add-dir client` in a session started at
   the root. Skills in `client/.claude/skills/` only load then
3. `/years-apart-mentor` (also `status`, `quiz`, `summary`, `exam`)

Personal progress lives in `years-apart/.learning/PROGRESS.md` (repo root, git-ignored, one per person).

## Environment
- Docker only: `docker compose exec client npm run build|lint`, `docker compose exec client npm install <pkg>`
  (new packages only with the team's agreement), logs with `docker compose logs -f client`
- SPA http://localhost:5173 (Vite proxies `/api`, `/sanctum`, `/auth/*`, `/admin`, `/livewire` to Laravel) ·
  live API contract http://localhost:8000/api/docs
- Always call relative URLs (`/api/...`). No tokens in `localStorage`: the Sanctum session cookie is the login

## Ask the backend team, don't guess
- What `POST /api/games` takes for a member game (`category_id`?), and what to send for the `all` category
- Whether years show as `478 BCE` / `1504 CE` (English UI) or `478 π.Χ.` / `1504 μ.Χ.` as in the docs' examples
- Whether `POST /api/register` also expects `password_confirmation`
