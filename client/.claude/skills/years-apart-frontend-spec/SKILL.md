---
name: years-apart-frontend-spec
description: Use when building or changing anything in the Years Apart client — to check a route, an API endpoint, a request or response field, a game rule, a design token, the folder structure, or how the dev environment runs.
---

# Years Apart frontend spec

The frontend's facts, from the team's architecture docs (`docs/architecture/`). **Those docs win** if this skill and
they disagree — re-read them, and tell the learner. If neither answers a question, don't invent it: the learner asks
the backend team in Jira/Scrum.

## The game in one paragraph

Two cultural-heritage artifacts from the same category. The player picks the one created **earlier**. Then both
years, materials, descriptions and Europeana attribution are revealed. 10 rounds per game. Guests play **Quick
Play**; members also choose a category, see a dashboard and a profile. English only.

## Golden rules

1. **The server is authoritative.** The client never knows an artifact's `year`, `material`, `description` or
   attribution before `POST /api/games/{token}/answer` returns. Never compute "correct" in the browser
2. **Same origin.** The SPA and the API share one domain. Call relative URLs (`/api/...`), never
   `http://localhost:8000/...`. Cookies carry the login — no tokens in `localStorage`
3. **No admin UI in React.** `/admin` is Filament on the backend. No links, no routes
4. **Zero chart libraries.** Dashboard bars are Tailwind `div`s with `style={{ width: `${pct}%` }}`
5. **GitHub login is a plain link:** `<a href="/auth/github/redirect">`, never `fetch`

## Routes (7 routes, 9 player flows)

| Route | Access | Page | Purpose |
|---|---|---|---|
| `/` | Public | `HomePage` | Hero, Quick Play CTA, Register CTA, 3 feature cards |
| `/auth` | Guest only | `AuthPage` | Login / Register tabs + GitHub link |
| `/quick-play` | Public | `GamePage mode="quick"` | Guest game |
| `/categories` | Member | `CategoriesPage` | Category grid incl. synthetic `all` |
| `/play/:slug` | Member | `GamePage mode="member"` | Game in a category (`all` included) |
| `/dashboard` | Member | `DashboardPage` | 4 KPIs, bar charts, leaderboard |
| `/profile` | Member | `ProfilePage` | Nickname, password, delete account |

**Adding a route also needs the production `@spa` list:** Caddy's `@spa` matcher lists the React paths. A path
missing there works locally but returns Laravel's 404 in production on refresh. Update it in the same PR: in
`docker/frankenphp/Caddyfile.prod` once it exists (story FR-05); until then in the `@spa` block of
`docs/architecture/04_devops_docker_frankenphp_azure.md` and the routing table of `06_system_overview.md`.

## API endpoints

| Method | Endpoint | Who | Notes |
|---|---|---|---|
| GET | `/sanctum/csrf-cookie` | Public | Call before login/register/any mutation if no XSRF cookie yet |
| POST | `/api/register` | Guest | `nickname`, `email`, `password` → `201`, logged in |
| POST | `/api/login` | Guest | `email`, `password` → `200` |
| POST | `/api/logout` | Member | → `204` |
| GET | `/api/me` | Member | `id`, `nickname`, `email`, `has_password`; `401` if logged out |
| PATCH | `/api/profile/nickname` | Member | |
| PATCH | `/api/profile/password` | Member | needs `current_password`; hide the form if `has_password === false` |
| DELETE | `/api/profile` | Member | current password for local users; confirmation modal for GitHub-only |
| GET | `/api/categories` | Public | categories with ≥ 20 artifacts + synthetic `{ slug: "all" }` |
| POST | `/api/games` | Guest/Member | returns `session_token` + round 1 pair (no years). Guests must **not** send `category_id` (`422`) |
| GET | `/api/games/{token}` | Owner | full snapshot: `round`, `score`, pair, `answered`, reveal data if answered — used to resume after refresh |
| POST | `/api/games/{token}/answer` | Owner | `artifact_id` → reveals both artifacts, `correct_artifact_id`, next pair's image URLs. Idempotent |
| POST | `/api/games/{token}/next` | Owner | only after answering; advances, or ends round 10 with the final summary |
| GET | `/api/dashboard` | Member | `total_games`, `total_points`, `accuracy`, `rank` (`"-"` with 0 games), `recent_games` (5), leaderboard |

Status codes to handle: `200 201 204 401 403 404 419 422 429` (see `calling-the-laravel-api`).
Exact JSON field names beyond these: check the **live API docs at http://localhost:8000/api/docs** (Swagger UI,
kept up to date by the backend team), the real response in the browser's Network tab, or the Laravel API Resources
in `api/app/Http/Resources/`. Endpoints not listed in `/api/docs` yet don't exist yet: build with mock data.

## Open questions — ask the backend team, don't guess

- What `POST /api/games` takes for a member game: `category_id` from the categories list? What for the synthetic
  `all` (omit it)?
- Year format: the docs say English-only but show `formatYear(-478) → "478 π.Χ."`. Confirm whether the English UI
  shows `478 BCE` / `1504 CE`
- Category names: the database columns are `name_el` / `description_el`; display whatever field the API returns

## Folder structure (`client/src`)

```text
api/        http.js (wrapper) · authApi.js · gameApi.js
context/    AuthContext.jsx
hooks/      useGameSession.js
components/ layout/ (Navbar, ProtectedRoute) · game/ (GameBoard, ArtifactCard, ArtifactSkeleton, GameSummary)
            dashboard/ (KpiCard, ScoreBarChart, LeaderboardTable) · common/ (ConfirmModal, Toast)
pages/      HomePage · AuthPage · CategoriesPage · GamePage · DashboardPage · ProfilePage
utils/      formatYear.js
App.jsx · main.jsx
```

## Design tokens

| Token | Value | Use |
|---|---|---|
| `papyrus` | `#F7F4EE` | page background |
| `ochre` | `#C58B3B` (hover `#A6722B`) | primary buttons |
| `aegean` | `#2B5B84` (hover `#1E4363`) | accent, links |
| `ink` / `slatebody` | `#1F2428` / `#4A4F55` | headings / body text |
| `correct` / `wrong` | `#2E7D32` / `#B83B2B` | feedback — **always** with a `✓` / `✕` icon |

Fonts: Merriweather (headings), Inter (body, min 16px). Buttons 48-56px tall. Transitions 200-300ms with
`motion-reduce:transition-none`. Icons: `lucide-react`. Details: `styling-with-tailwind`.

## Dev environment

- Everything runs in Docker: `docker compose up -d`. The React dev server (Vite) is the `client` container at
  `http://localhost:5173`
- Vite proxies `/api`, `/sanctum`, `/auth/*` (GitHub OAuth), `/admin` and `/livewire` to the Laravel `api`
  container, so the browser sees one origin. The bare `/auth` path stays in React (the login page)
- Stack: React 19, Vite 8, Tailwind CSS 4 (already wired: `@import "tailwindcss"` in `src/index.css`),
  **`react-router` v8** (import from `'react-router'`, not `react-router-dom`), `lucide-react`, oxlint
  (`npm run lint`). Plain JavaScript, no TypeScript
- npm inside the container: `docker compose exec client npm run <script>` (or `npm install` with the team's OK)
- Logs: `docker compose logs -f client` · `docker compose logs -f api`
- GitHub OAuth works **only in production**. Locally, log in with email + password
- Once the CI/CD story (FR-03) lands, merging to `main` deploys to Azure. That's why everything goes through a PR
  with green CI
