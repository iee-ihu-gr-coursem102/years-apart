---
name: showing-loading-and-errors
description: Use when a Years Apart learner adds a data request to a page or component, or works on skeletons, spinners, empty lists, error messages, toasts, a broken artifact image, an expired game, "too many attempts" (429), or a blank page while data loads.
---

# Loading, error and empty states

Every request has **four** outcomes, and each needs its own screen: **loading, error, empty, success.** Beginners
build only success. Reviewers (and examiners) check the other three first.

## The pattern

```jsx
if (loading) return <CategoriesSkeleton />
if (error)   return <ErrorMessage message="Couldn't load categories." onRetry={reload} />
if (categories.length === 0) return <EmptyState text="No categories are ready yet." />
return <CategoryGrid categories={categories} />
```

Model it with one `status` value (`'loading' | 'error' | 'success'`) or `loading` + `error` + `data` — but never
leave a state where none of the branches match.

## Skeletons, not spinners, for content

- A skeleton is a grey placeholder with the **same size and layout** as the real content, `animate-pulse`
  (`motion-reduce:animate-none`). The page doesn't jump when data arrives
- The spec names one: `ArtifactSkeleton` (shown between rounds and until images load)
- Small actions (a Save button) show their state on the button itself: `Saving…` + `disabled`
- Check sizes: DevTools → Network → throttle to "Slow 4G", reload, compare skeleton and real heights at phone and
  laptop widths

## Errors — what the player sees

| Situation | Show |
|---|---|
| Page data failed (5xx / network) | Short message + **Retry** button. Technical details only in the console |
| `404` on a game | "This game has expired. Start a new one" + button; clear the stored token |
| `422` in a form | Message under the field (`building-forms`) |
| `429` | A `Toast`: "Too many attempts — wait a minute and try again" |
| `401` mid-session | Back to `/auth`, then back to where they were |
| Image failed | `onError` → `/fallback-artifact.svg`; the game goes on |

Messages say **what happened and what to do**, in plain English. Never show raw JSON, stack traces or
`[object Object]`.

```jsx
<img
  src={artifact.image_url}
  alt={artifact.title}
  onError={event => { event.currentTarget.onerror = null; event.currentTarget.src = '/fallback-artifact.svg' }}
/>
```

(`onerror = null` stops a loop if the fallback itself fails.)

## `Toast`

One toast area for the app (a small context or a prop from the layout), `role="status"`, auto-hides after ~5s,
closable. Used for: `429`, "Nickname saved", "Password changed", network errors that don't break the page. Not for
form field errors.

## Empty states

Empty is not an error. Say why it's empty and what to do next:

- Dashboard with 0 games → "You haven't played yet" + **Play now**
- Categories empty → "No categories are ready yet" (the backend needs ≥ 20 approved artifacts per category)

## Common mistakes

| Mistake | Fix |
|---|---|
| Blank page while loading | Skeleton |
| `catch (e) {}` swallowing errors | Show something, log the error |
| Spinner that never stops after an error | Set `loading = false` in `finally` |
| `alert()` for errors | Inline message or `Toast` |
| Skeleton much smaller than content | Same layout and heights |
| Empty list renders nothing | Empty state with a next step |
