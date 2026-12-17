---
name: handling-auth-and-sessions
description: Use when a Years Apart learner works on login, register, logout, GitHub sign-in, AuthContext, useAuth, the current user, guest vs member navigation, ProtectedRoute, has_password, or the user getting logged out on refresh.
---

# Auth and the current user

The backend owns the login (Sanctum session cookie). The frontend's job: **know who is logged in, show the right
UI, and send the user to the right page.** It never stores passwords or tokens.

## Pieces and who does what

| Piece | Job |
|---|---|
| `api/authApi.js` | `register`, `login`, `logout`, `me`, profile calls — each a small function over `http.js` |
| `context/AuthContext.jsx` | Holds `user` and `loading`; on app start calls `GET /api/me`; exposes `login`, `register`, `logout` |
| `useAuth()` | `useContext(AuthContext)` with a clear error if used outside the provider |
| `ProtectedRoute` | Waits for `loading`, then shows the page or redirects to `/auth` (`routing-with-react-router`) |
| `GuestOnlyRoute` | Logged-in user on `/auth` → redirect to `/dashboard` |
| `Navbar` | Guest: Home, Quick Play, Log in. Member: Categories, Dashboard, Profile, Log out. **No admin link** |

## Context — teach it here

Context passes a value to any component below a provider without threading props through every layer. Three steps:

```jsx
const AuthContext = createContext(null)                      // 1. create

export function AuthProvider({ children }) {                  // 2. provide
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(true)
  // ...load /api/me once, define login/logout...
  return <AuthContext value={{ user, loading, login, logout }}>{children}</AuthContext>
}

export function useAuth() {                                   // 3. consume
  const auth = useContext(AuthContext)
  if (!auth) throw new Error('useAuth must be used inside <AuthProvider>')
  return auth
}
```

(React 19 renders a context directly as `<AuthContext value>`; older React needs `<AuthContext.Provider value>` —
check the React version in `package.json`.) The learner writes the body.

## The flows the learner implements

**App start:** `GET /api/me` → `200` sets `user`; `401` means guest (not an error!) → `user = null`. Either way
`loading = false`.

**Register / log in:** `await ensureCsrfCookie()` → `POST /api/register` or `/api/login` → set `user` from the
response or by calling `me()` → navigate to where they came from, else `/dashboard`. Show `422` errors per field,
`429` as a toast, and disable the button while submitting.

**Log out:** `POST /api/logout` → `user = null` → navigate to `/`. Also clear the game token from `sessionStorage`.

**GitHub:** `<a href="/auth/github/redirect">Continue with GitHub</a>`. The browser leaves the SPA, GitHub sends it
back to Laravel, Laravel logs in and redirects to the SPA, which then finds the user through `GET /api/me`. Works only
in production; locally use email + password.

**Passwordless users:** `has_password === false` (GitHub-only) → hide "Change password"; delete account asks for a
confirmation instead of a password.

## Common mistakes

| Symptom | Cause | Fix |
|---|---|---|
| Logged out on every refresh | Redirecting before `/api/me` answered | `loading` starts `true`; guards wait for it |
| `419` on login | No `/sanctum/csrf-cookie` first | `ensureCsrfCookie()` before register/login |
| Treating `401` from `/api/me` as a crash | Guest is a normal state | `user = null`, no error message |
| Storing the user in `localStorage` | Gets out of sync with the real session | The cookie is the truth; ask `/api/me` |
| `fetch('/auth/github/redirect')` | OAuth needs a full-page redirect | Plain `<a href>` |
| Password kept in state after submit | Lingers in memory and DevTools | Clear the field after success |
| Navbar checks `user.is_admin` | Admin UI doesn't exist in React | Never show admin links |

## Quiz ideas

- "The player refreshes `/dashboard`. Walk me through what happens until the dashboard shows."
- "Why can't the React app read the session cookie, and why is that good?"
- "What does the app do when `GET /api/me` returns `401`?"
