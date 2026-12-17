---
name: using-effects-and-refs
description: Use when a Years Apart learner writes or debugs useEffect or useRef — fetching on page load, dependency arrays, cleanup, AbortController, timers, focusing an input, effects running twice in development, infinite request loops, or "React Hook useEffect has a missing dependency".
---

# Effects and refs

**An effect synchronises the component with something outside React** — the network, a timer, `document.title`,
the browser's storage. If nothing outside React is involved, you probably don't need an effect.

## Do I need `useEffect`?

| Situation | Use |
|---|---|
| Compute a value from state/props | A variable during render — **no effect** |
| React to a click/submit (start a game, send an answer, log in) | The **event handler** — no effect |
| Load data when a page opens (`GET /api/categories`, `GET /api/games/{token}`) | `useEffect` |
| Subscribe/unsubscribe, start/stop a timer | `useEffect` with cleanup |
| Remember a value without re-rendering, or reach a DOM node | `useRef` |

**Rule for Years Apart:** `GET` requests may run in effects. `POST`/`PATCH`/`DELETE` run in event handlers. A
`POST /api/games` in an effect creates **two games** in development (see StrictMode below) and burns the rate limit.

## The fetch-on-load shape

```jsx
useEffect(() => {
  const controller = new AbortController()
  getCategories({ signal: controller.signal })
    .then(data => setCategories(data))
    .catch(error => { if (error.name !== 'AbortError') setError(error) })
    .finally(() => setLoading(false))
  return () => controller.abort()   // cleanup: page left or effect re-runs
}, [])                               // [] = when the page mounts
```

Teach each part: the function runs **after** the page paints; the array lists what it depends on; the returned
function cleans up. Show it standalone, then the learner writes `CategoriesPage`.

## Dependency array

| Array | Runs |
|---|---|
| none | after **every** render (almost never what you want) |
| `[]` | once after mount (and cleanup on unmount) |
| `[slug]` | after mount and whenever `slug` changes — e.g. `/play/:slug` |

List **every** value from the component that the effect uses. If the linter warns about a missing dependency, the
fix is almost never to silence it — it's a real stale-value bug waiting.

## StrictMode runs effects twice (development only)

In dev, React mounts, unmounts and re-mounts each component once, so every effect runs → cleans up → runs again. It's
a check that your cleanup works. Symptoms: two requests in the Network tab. Fine for `GET` with abort; a bug for
`POST`. Don't remove `<StrictMode>` to "fix" it.

## `useRef`

- **A box that survives renders and doesn't trigger one:** `const timerId = useRef(null)`
- **A DOM node:** `const inputRef = useRef(null)` → `<input ref={inputRef} />` → `inputRef.current.focus()`

Years Apart uses: focusing the first field in `ConfirmModal`, returning focus to the button that opened it.

## Common mistakes

| Symptom | Cause | Fix |
|---|---|---|
| Endless requests | Effect sets state that is in its own dependency array, or no array | Correct deps; `[]` for load-once |
| Two games created | `POST` in an effect + StrictMode | Move to the click handler |
| "Can't perform a React state update on an unmounted component" / stale page | No cleanup | `AbortController` + ignore `AbortError` |
| `async` directly on the effect: `useEffect(async () => ...)` | Effect must return a cleanup function, not a Promise | Define an async function inside and call it, or use `.then` |
| Effect copies props into state | Derived state | Compute during render |
| Using a ref value in JSX and expecting updates | Refs don't re-render | Use state for anything the screen shows |

## Quiz ideas

- "Why does the Network tab show `GET /api/categories` twice in dev but once in production?"
- "Where do you call `POST /api/games/{token}/answer` — in an effect or a click handler? Why?"
- "What happens if the player leaves `/categories` before the request finishes, without cleanup?"
