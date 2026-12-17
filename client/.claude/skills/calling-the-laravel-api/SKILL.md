---
name: calling-the-laravel-api
description: Use when a Years Apart learner writes or changes api/http.js, authApi.js or gameApi.js, calls a backend endpoint, or sees 401, 403, 404, 419 "CSRF token mismatch", 422, 429, 500, CORS errors, cookies not being sent, or "Unexpected token < in JSON".
---

# Calling the Laravel API

All network code lives in `client/src/api/`. **Components never call `fetch` directly** — they call a function like
`getCategories()` from `gameApi.js`, which uses the one wrapper in `http.js`. One place to add headers, one place to
handle errors.

## How the login cookie works (Sanctum SPA auth)

1. The SPA and API share one origin (Vite proxy locally, Caddy in production), so the browser sends cookies itself
2. `GET /sanctum/csrf-cookie` sets an `XSRF-TOKEN` cookie
3. Every `POST`/`PATCH`/`DELETE` must send that value back in the `X-XSRF-TOKEN` header. Laravel compares them —
   that's the CSRF protection. Missing or stale → **`419`**
4. After login, the session cookie (HttpOnly — JavaScript can't read it, on purpose) identifies the user

No tokens in `localStorage`. Exam line: "HttpOnly cookies can't be stolen by injected JavaScript; the CSRF token
proves the request came from our own page."

## Reference wrapper (`api/http.js`)

You may show this as the reference, then have the learner type it and explain each part back. If the team chose
axios instead, it sends `X-XSRF-TOKEN` automatically — adapt.

```js
export class ApiError extends Error {
  constructor(status, body) {
    super(body?.message ?? `Request failed (${status})`)
    this.status = status
    this.errors = body?.errors ?? {}       // Laravel 422 field errors: { email: ['...'] }
  }
}

function xsrfToken() {
  const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)
  return match ? decodeURIComponent(match[1]) : null
}

export async function ensureCsrfCookie() {
  await fetch('/sanctum/csrf-cookie', { credentials: 'include' })
}

export async function http(path, { method = 'GET', body, signal, retried = false } = {}) {
  const headers = { Accept: 'application/json' }
  if (body !== undefined) headers['Content-Type'] = 'application/json'
  if (method !== 'GET') headers['X-XSRF-TOKEN'] = xsrfToken() ?? ''

  const response = await fetch(path, {
    method, headers, signal, credentials: 'include',
    body: body === undefined ? undefined : JSON.stringify(body),
  })

  if (response.status === 419 && !retried) {          // CSRF expired: refresh once, retry once
    await ensureCsrfCookie()
    return http(path, { method, body, signal, retried: true })
  }
  if (response.status === 204) return null
  const data = await response.json().catch(() => null)
  if (!response.ok) throw new ApiError(response.status, data)
  return data
}
```

Then one function per endpoint, small and named for what it does:

```js
// api/gameApi.js
export const getCategories = ({ signal } = {}) => http('/api/categories', { signal })
export const submitAnswer = (token, artifactId) =>
  http(`/api/games/${token}/answer`, { method: 'POST', body: { artifact_id: artifactId } })
```

## Status codes — what the UI does

| Code | Meaning | UI |
|---|---|---|
| `401` | Not logged in / session gone | Clear the user in `AuthContext` → `ProtectedRoute` sends them to `/auth` |
| `403` | Logged in, not allowed (someone else's game) | Message + link home |
| `404` on `/api/games/{token}` | Game expired (1-hour TTL) or unknown | "Game expired — start a new one", clear `sessionStorage` |
| `419` | CSRF token expired | Handled in `http.js`: refresh cookie, retry once |
| `422` | Validation failed | Show `error.errors[field][0]` under each field (`building-forms`) |
| `429` | Rate limited (login, register, new game) | A `Toast`: "Too many attempts, wait a minute" |
| `5xx` / network | Server or connection problem | Generic message + retry button; details in console only |

Where the `401` → "clear the user" hook lives is a design choice: `http.js` can accept an `onUnauthorized` callback
that `AuthContext` registers. Let the learner reason about it rather than handing over the answer.

## Common mistakes

| Symptom | Cause | Fix |
|---|---|---|
| `419` on every POST | No `X-XSRF-TOKEN` header, or `/sanctum/csrf-cookie` never called | Call `ensureCsrfCookie()` before login/register; send the header |
| CORS error | Calling `http://localhost:8000/...` directly | Relative `/api/...` through the Vite proxy |
| "Unexpected token < in JSON" | Got an HTML page (Laravel error page, or the SPA's index.html) | Missing `Accept: application/json`, or wrong path / proxy not covering it |
| Login works, `/api/me` is `401` | Cookie not sent / different origin | `credentials: 'include'`, same origin, check `SANCTUM_STATEFUL_DOMAINS` with the backend |
| `fetch` "succeeds" on 422 | `fetch` only rejects on network failure | `if (!response.ok) throw` — done once in `http.js` |
| Year visible before answering | Reading the wrong field / mocking with years | The API never sends it; don't add it to mocks either |
| URLs built by hand in components | Logic spread everywhere | One function per endpoint in `api/` |

## Debugging a request

Network tab → click the request → **Headers** (URL, method, status, request headers incl. `X-XSRF-TOKEN`, cookies)
→ **Payload** → **Response**. Laravel's side: `docker compose logs -f api` and
`docker compose exec api tail -n 50 storage/logs/laravel.log`. More in `debugging-react-apps`.
