---
name: years-apart-roadmap
description: Use when a Years Apart learner asks what to build next, has no Jira ticket, picks up a ticket and needs to know which React concepts it requires, or when planning the order of frontend work.
---

# Years Apart learning roadmap

Ten milestones that build the real client **and** teach React in a sensible order. Each milestone ends with a running
app and a commit. Final delivery: **6 January 2027**.

Teammates own different Jira tickets, so the order bends. Use the **ticket → milestone** table to find what a ticket
needs; if a needed concept isn't in the learner's "Concepts covered", teach it first, in a tiny standalone example,
then continue with the ticket.

## Milestones

| # | Builds | New concepts | Topic skills |
|---|---|---|---|
| 0 | Run the app, tour the folders | Docker compose, Vite dev server, `package.json` scripts, `main.jsx` → `App.jsx`, browser DevTools | `debugging-react-apps` |
| 1 | `utils/formatYear.js` | JS refresher: modules, functions, template literals, `Math.abs`, edge cases | `javascript-for-react` |
| 2 | Static `ArtifactCard`, `KpiCard`, `ArtifactSkeleton` with mock data | JSX, components, props, `className`, Tailwind tokens, lists with `.map()` + `key` | `writing-react-components`, `styling-with-tailwind` |
| 3 | Layout, `Navbar`, `HomePage`, all 7 routes as placeholders | React Router: `Routes`, `Link`, `Outlet`, `useParams`; Caddy `@spa` list | `routing-with-react-router` |
| 4 | `api/http.js`, `gameApi.getCategories`, `CategoriesPage` | `fetch`, `async/await`, `useEffect` + cleanup, loading / error / empty states | `calling-the-laravel-api`, `using-effects-and-refs`, `showing-loading-and-errors` |
| 5 | `AuthContext`, `authApi`, `AuthPage`, `ProtectedRoute`, guest vs member `Navbar` | Context, controlled inputs, form submit, `422` errors, CSRF, redirects | `handling-auth-and-sessions`, `building-forms` |
| 6 | `useGameSession`, `GameBoard`, interactive `ArtifactCard`, reveal, `GameSummary`, resume after refresh | `useReducer`, custom hooks, `sessionStorage`, in-flight guard, image prefetch, lifting state | `building-the-game-flow`, `managing-react-state` |
| 7 | `DashboardPage`: KPIs, `ScoreBarChart`, `LeaderboardTable` | Derived values, tables, pure-Tailwind bars, `"-"` rank | `building-the-dashboard` |
| 8 | `ProfilePage`, `ConfirmModal`, `Toast` | Several forms on one page, modal focus, conditional sections (`has_password`) | `building-forms`, `building-accessible-ui` |
| 9 | Polish: phone layout, keyboard, `419`/`429` handling, motion | Responsive Tailwind, accessibility audit, code clean-up | `building-accessible-ui`, `structuring-react-code` |

Split a milestone into steps of **max ~3 new concepts** each. Every step ends running in the browser.

### Milestone 0 — first-day checklist

1. `cp .env.example .env` (if not done), then `docker compose up -d`. Start Claude Code inside `client/` so these
   skills load (see `client/CLAUDE.md`)
2. Open `http://localhost:5173`. If it fails: `docker compose ps`, then `docker compose logs client`
3. Open DevTools: Elements, Console, Network. Reload and find the request for `main.jsx`
4. Change a word in `App.jsx`, save, watch the page update without a reload (hot reload)
5. Read `years-apart-frontend-spec` together; draw the 7 routes on paper
6. Create `years-apart/.learning/PROGRESS.md` (repo root); `.learning/` is git-ignored
7. First branch and commit with `committing-with-git`

## Ticket → milestone

| If the ticket is about... | Needs milestones | Start with skill |
|---|---|---|
| Home page, feature cards, Navbar look | 2, 3 | `writing-react-components` |
| Routing, protected pages | 3, 5 | `routing-with-react-router` |
| Login, register, logout, GitHub button | 4, 5 | `handling-auth-and-sessions` |
| Categories grid | 2, 4 | `calling-the-laravel-api` |
| Game board, rounds, reveal, summary | 2, 4, 6 | `building-the-game-flow` |
| Dashboard, charts, leaderboard | 2, 4, 7 | `building-the-dashboard` |
| Profile, change password, delete account | 4, 5, 8 | `building-forms` |
| Styling, theme, responsive, a11y | 2, 9 | `styling-with-tailwind` |
| Error toasts, expired game, rate limits | 4, 6 | `showing-loading-and-errors` |

## When the backend isn't ready

The learner doesn't wait. Build the UI against **mock data** shaped like the spec (a `mockGame.js` next to the page,
deleted once the endpoint works). Tell them to note the mock in the PR description. Never invent fields the spec
doesn't list — ask the backend owner.

## End of a milestone

1. **Exam answers** — 4-6 spoken answers about what they built, added to `PROGRESS.md` (format:
   `preparing-for-the-oral-exam`)
2. Three mixed questions across the milestone
3. PR opened (or updated) with `committing-with-git`
4. Move `Current` to the next milestone
