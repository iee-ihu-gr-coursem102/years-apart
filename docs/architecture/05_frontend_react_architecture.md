# 04 — Frontend Architecture (React + Tailwind CSS)

## 1. Scope & Visual Identity

* **Framework:** React 19 (Vite 8) + Tailwind CSS 4 + `react-router` v8 (imported from `'react-router'`) + `lucide-react`.
* **AI mentoring:** Frontend work with Claude Code runs in mentor mode (`client/CLAUDE.md`, skills in `client/.claude/skills/`, ADR-21): teammates write the code, Claude teaches and reviews.
* **Language:** English only (`en`) for the MVP.
* **Admin Panel Exclusion:** The client implements the **9 player-facing user flows** across **7 routes**. There are **no** `/admin` routes, components, or navigation links in React.
* **Design System (Tailwind Theme):**
  * Background (`papyrus`): `#F7F4EE`
  * Primary (`ochre`): `#C58B3B` (hover `#A6722B`)
  * Accent (`aegean`): `#2B5B84` (hover `#1E4363`)
  * Text (`ink` / `slatebody`): `#1F2428` / `#4A4F55`
  * Feedback (`correct` / `wrong`): `#2E7D32` / `#B83B2B` (always paired with `✓` / `✕` icons)
  * Typography: `Merriweather` (headings) + `Inter` (body/UI, min 16px).
  * Accessibility: Min `48px–56px` button heights, `200–300ms` transitions respecting `motion-reduce:transition-none`.

---

## 2. Routes & Page Mapping (7 Routes Covering 9 User Flows)

| Route | Access | Component | Purpose |
| :--- | :--- | :--- | :--- |
| `/` | Public | `HomePage` | Hero, Quick Play CTA, Register CTA, 3 feature cards. |
| `/auth` | Guest only | `AuthPage` | Tabbed Login / Register + full-page `<a href="/auth/github/redirect">` GitHub button. |
| `/quick-play` | Public | `GamePage` (`mode="quick"`) | Reuses `<GameBoard/>` + `<GameSummary/>` (Guest flow). |
| `/categories` | Member | `CategoriesPage` | Grid of eligible categories. There is no `all` card. |
| `/play/:slug` | Member | `GamePage` (`mode="member"`) | Reuses `<GameBoard/>` + `<GameSummary/>` using category slug. `all` is not a category: the API answers `422`. |
| `/dashboard` | Member | `DashboardPage` | 4 KPI cards, pure-Tailwind bar charts (Last 5 Games + Accuracy %), Leaderboard table. |
| `/profile` | Member | `ProfilePage` | Change Nickname, Change Password (hidden if `has_password === false`), Delete Account modal. |

---

## 3. Folder Structure (`/client/src`)

```text
client/src/
├── api/
│   ├── http.js                  # Fetch/Axios wrapper (credentials: include, Accept: application/json, central error handler)
│   ├── authApi.js               # csrf, register, login, logout, me, profile updates
│   └── gameApi.js               # categories, startGame, getGame, submitAnswer, nextRound, dashboard
├── context/
│   └── AuthContext.jsx          # Holds current user state, loading flag, login/logout helpers
├── hooks/
│   └── useGameSession.js        # useReducer-backed game state, sessionStorage token resume, image prefetching
├── components/
│   ├── layout/
│   │   ├── Navbar.jsx           # Dynamic Guest vs. Member nav (no Admin link)
│   │   └── ProtectedRoute.jsx   # Redirects unauthenticated users to /auth
│   ├── game/
│   │   ├── GameBoard.jsx        # Presentational 10-round board (HUD, question, 2 cards, reveal, next button)
│   │   ├── ArtifactCard.jsx     # Single card with 4:3 image, onError fallback, disabled-in-flight state, reveal panel
│   │   ├── ArtifactSkeleton.jsx # Tailwind animate-pulse placeholder between rounds
│   │   └── GameSummary.jsx      # Shared end-of-game screen (Guest CTA vs. Member Share/Dashboard)
│   ├── dashboard/
│   │   ├── KpiCard.jsx          # Reusable stat card
│   │   ├── ScoreBarChart.jsx    # Pure-Tailwind horizontal bars (zero chart libraries)
│   │   └── LeaderboardTable.jsx
│   └── common/
│       ├── ConfirmModal.jsx     # Accessible confirmation modal for Delete Account
│       └── Toast.jsx            # Brief feedback notifications
├── pages/
│   ├── HomePage.jsx
│   ├── AuthPage.jsx
│   ├── CategoriesPage.jsx
│   ├── GamePage.jsx
│   ├── DashboardPage.jsx
│   └── ProfilePage.jsx
├── utils/
│   └── formatYear.js            # Converts -478 -> "478 π.Χ.", 1504 -> "1504 μ.Χ."
├── App.jsx
└── main.jsx
```

---

## 4. Key Frontend Engineering Rules

* **Server Is Authoritative:** React never knows artifact years before `POST /api/games/{token}/answer` returns. `useGameSession` stores the active `session_token` in `sessionStorage` and calls `GET /api/games/{token}` on page reload to resume cleanly.
* **Centralized HTTP Error Handling (`http.js`):**
  * `419` (CSRF expired): call `GET /sanctum/csrf-cookie` and retry once.
  * `401` (Unauthenticated): clear `AuthContext`.
  * `404` (Game token expired): show "Game expired, start a new one" prompt.
  * `429` (Rate limited): show a `<Toast/>`.
* **In-Flight Guard & Image Prefetching:** Disable both `<ArtifactCard/>` buttons while `POST /answer` is in flight. When the answer response returns the next pair's image URLs, preload them immediately via `new Image()`.
* **Image Resilience:** Every `<ArtifactCard/>` uses an `onError` handler pointing to `/fallback-artifact.svg` and renders `<ArtifactSkeleton/>` while loading.
* **GitHub OAuth Link:** Must be a standard `<a href="/auth/github/redirect">` (never `fetch`/`axios`).
* **Zero Chart Libraries:** Dashboard bars use plain Tailwind `div` width bars (`style={{ width: `${pct}%` }}`).