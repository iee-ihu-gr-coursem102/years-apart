---
name: debugging-react-apps
description: Use when something in the Years Apart client is broken — blank page, error in the console, a request failing, data not showing, a button doing nothing, the app not starting in Docker, or the learner says "it doesn't work" — before changing any code.
---

# Debugging the React app

**Don't change code until you know why it's broken.** Guess-and-change wastes hours and teaches nothing. Teach the
learner to investigate; you ask the questions, they look.

## The process

1. **Reproduce** — exact steps, what they expected, what happened instead
2. **Read the error** — the whole message, and the file:line it points to. Read it aloud together
3. **Find the layer** — browser UI? JavaScript? the request? the server? Docker?
4. **One hypothesis** — "I think `pair` is empty because the request hasn't finished"
5. **Test it** — a `console.log`, a breakpoint, the Network tab. One change at a time
6. **Fix the cause**, not the symptom. Remove the debugging logs. Commit with a message that says what was wrong

## Where to look

| Layer | Tool | What to check |
|---|---|---|
| Rendering / JS | DevTools **Console** | Red errors, the stack trace's first line in **your** code |
| Component data | **React DevTools** (browser extension) → Components | Props and state of the component right now |
| Requests | DevTools **Network** (filter Fetch/XHR) | URL, method, status code, request headers, payload, response |
| Styling | DevTools **Elements** → Styles | Is the class there? Is it crossed out? |
| Laravel | `docker compose logs -f api` · `docker compose exec api tail -n 50 storage/logs/laravel.log` | Exceptions, the real cause of a `500` |
| Dev server | `docker compose ps` · `docker compose logs -f client` | Container up? Vite compile errors? |

## The status code tells you the layer

`401` not logged in · `403` not allowed · `404` wrong URL or expired game · `419` CSRF · `422` validation ·
`429` rate limit · `500` backend bug (check the Laravel log) · `(failed)`/CORS — wrong URL/origin or server down.
Details: `calling-the-laravel-api`.

## Common errors

| Message | Usual cause |
|---|---|
| `Cannot read properties of undefined (reading 'map')` | Rendering before data arrives — handle loading, or wrong field name |
| `Each child in a list should have a unique "key" prop` | Missing/duplicate `key` in `.map()` |
| `Objects are not valid as a React child` | Rendering an object (`{user}`) instead of a field |
| `Too many re-renders` | Calling a setter during render (`onClick={setOpen(true)}`) |
| `Invalid hook call` | Hook called outside a component, inside a condition/loop, or in a normal function |
| `X is not defined` / `does not provide an export named X` | Missing import, or `default` vs named export mixed up |
| `Unexpected token '<'` … `is not valid JSON` | Got HTML, not JSON — wrong URL or missing `Accept: application/json` |
| `CSRF token mismatch` (419) | No `/sanctum/csrf-cookie` or no `X-XSRF-TOKEN` header |
| Two identical requests in Network | StrictMode in dev — fine for GET; a bug if it's a POST |
| Blank white page, no error | Check the Console filter level; the error may be above; check `docker compose logs client` |

## `console.log` well

```js
console.log('answer response', response)     // label it
console.table(leaderboard)                   // arrays of objects
```

Remove them before committing. For stepping through code: DevTools → Sources → click a line number (breakpoint),
or write `debugger` temporarily.

## When stuck for 20 minutes

Write down: what you expected, what happens, what you tried, the exact error. Half the time writing it solves it.
Otherwise share exactly that with a teammate or in the team chat — it's a professional skill, not a weakness.
