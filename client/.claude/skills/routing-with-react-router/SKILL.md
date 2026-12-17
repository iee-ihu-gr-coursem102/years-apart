---
name: routing-with-react-router
description: Use when a Years Apart learner works on pages and navigation — App.jsx routes, Link, NavLink, Outlet layouts, useParams for /play/:slug, useNavigate, ProtectedRoute or guest-only routes, redirects after login — or a page 404s on refresh in production.
---

# Routing with React Router

The browser only ever loads **one HTML page**. React Router reads the URL and decides which component to show, and
changes the URL without a full reload. That's what "single-page application" means.

## Concepts, in teaching order

| Concept | Core idea | Years Apart |
|---|---|---|
| `<Routes>` / `<Route>` | URL pattern → element | the 7 routes in `App.jsx` |
| `<Link>` / `<NavLink>` | Navigation without reload; `NavLink` knows if it's active | `Navbar` |
| Layout + `<Outlet>` | A parent route renders shared UI; children render in the outlet | `Navbar` on every page |
| `useParams` | Read `:slug` from the URL | `/play/:slug` |
| `useNavigate` | Navigate from code, after something finishes | after login → `/dashboard` |
| `<Navigate>` | Redirect while rendering | `ProtectedRoute` |
| Route guards | A wrapper that checks auth before showing children | `ProtectedRoute`, guest-only `/auth` |

## Shape of `App.jsx`

The project uses **`react-router` v8**: import everything from `'react-router'` (`Routes`, `Route`, `Link`,
`NavLink`, `Outlet`, `Navigate`, `useParams`, `useNavigate`, `useLocation`), not from `react-router-dom`.

```jsx
<Routes>
  <Route element={<Layout />}>
    <Route path="/" element={<HomePage />} />
    <Route path="/quick-play" element={<GamePage mode="quick" />} />
    <Route element={<GuestOnlyRoute />}>
      <Route path="/auth" element={<AuthPage />} />
    </Route>
    <Route element={<ProtectedRoute />}>
      <Route path="/categories" element={<CategoriesPage />} />
      <Route path="/play/:slug" element={<GamePage mode="member" />} />
      <Route path="/dashboard" element={<DashboardPage />} />
      <Route path="/profile" element={<ProfilePage />} />
    </Route>
  </Route>
</Routes>
```

You may write this skeleton for the learner (wiring), explaining it line by line. The pages are theirs.

## `ProtectedRoute`

```jsx
export function ProtectedRoute() {
  const { user, loading } = useAuth()
  const location = useLocation()
  if (loading) return <PageSkeleton />          // don't redirect before /api/me answered
  if (!user) return <Navigate to="/auth" replace state={{ from: location }} />
  return <Outlet />
}
```

After login, send the user back to `location.state?.from?.pathname ?? '/dashboard'`. The `loading` check is the bug
every beginner hits: without it, a logged-in user gets bounced to `/auth` on every refresh.

## Production gotcha: the Caddy `@spa` list

In production, Caddy serves React only for the paths listed in its `@spa` matcher
(`/ /auth /quick-play /categories /dashboard /profile /play/* ...`). Everything else goes to Laravel. The list lives
in `docker/frankenphp/Caddyfile.prod` once it exists (story FR-05); until then it's the `@spa` block in
`docs/architecture/04_devops_docker_frankenphp_azure.md`. So:

- Clicking a `<Link>` to a new route works (no request to the server)
- **Refreshing** or opening that URL directly hits the server → Laravel 404

Adding a route = update `@spa` in the same PR. Never add a React route under `/api`, `/admin`, `/sanctum` or
`/auth/github`.

## Common mistakes

| Mistake | Fix |
|---|---|
| `<a href="/dashboard">` for app pages | `<Link to="/dashboard">` — `<a>` reloads the whole app and loses state |
| `<Link>` for GitHub login | GitHub login **must** be `<a href="/auth/github/redirect">` — it's a server route |
| Redirecting before auth finished loading | Check `loading` first |
| `navigate('/x')` called during render | Call it in an event handler/effect, or render `<Navigate>` |
| Using the slug as the category id | `/play/:slug` gives a slug; the API may need an id — see the spec's open questions |
| No `replace` on guard redirects | Back button loops between `/auth` and the page |

## Quiz ideas

- "You add a `/leaderboard` route and it works on your laptop. In production, refreshing it shows a Laravel 404. Why?"
- "Why must the GitHub button be an `<a>` and not a `<Link>`?"
- "What does `ProtectedRoute` render while `/api/me` is still loading, and why?"
