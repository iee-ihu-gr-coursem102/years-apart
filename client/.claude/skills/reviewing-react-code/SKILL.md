---
name: reviewing-react-code
description: Use when a Years Apart learner says "check my code", "is this right?", "review this", finishes a task from the mentor, is about to open a pull request, or asks how to review a teammate's pull request.
---

# Reviewing the learner's code

A review teaches more than a solution does. Order matters: a beginner who hears only problems stops showing code.

## Order of a review

1. **What works and is good** — specific: "Nice: the `key` uses `artifact.id`, not the index"
2. **Bugs** — things that break now or will break (wrong behaviour, missing state, spec violations)
3. **Not idiomatic React** — works, but fights React (effect for derived state, mutation, `div onClick`)
4. **What a senior teammate would comment** — naming, splitting, a missing empty state
5. **One thing to learn from this** — the concept behind the biggest finding, linked to its skill

Max ~5 findings per review; the rest next time. For each: the line, what's wrong, **why**, and a hint — show the fix
only after they've tried (hint ladder in `years-apart-mentor`). **Don't rewrite working code to your own taste.**

## Checklist

**Spec (`years-apart-frontend-spec`)**
- [ ] No years/material/description shown or stored before the answer response
- [ ] No `fetch` in components — goes through `api/`
- [ ] Relative URLs, no `localhost:8000`
- [ ] No admin links, no chart libraries, GitHub login is `<a href>`
- [ ] New route → production `@spa` list updated (`Caddyfile.prod`, or doc 04's `@spa` block until it exists)

**React**
- [ ] State not mutated (`push`, `sort`, `obj.x =`)
- [ ] Nothing stored in state that can be computed
- [ ] `useEffect` only for syncing with outside things; correct dependency array; cleanup for requests
- [ ] POSTs in event handlers, not effects
- [ ] Stable `key`s from data
- [ ] Hooks at the top level, never in conditions
- [ ] Handlers passed, not called: `onClick={() => f(id)}`

**States and UX (`showing-loading-and-errors`)**
- [ ] Loading, error and empty states exist
- [ ] Buttons disabled while a request runs
- [ ] `422` errors shown per field

**Accessibility (`building-accessible-ui`)**
- [ ] Buttons are `<button>`, links are `<Link>`/`<a>`
- [ ] Images have `alt`, inputs have labels
- [ ] Not colour alone; focus visible

**Clean code (`structuring-react-code`)**
- [ ] Clear names; no `data`, `temp`, `x`
- [ ] Component does one job; no copy-pasted blocks
- [ ] No leftover `console.log`, commented-out code or unused imports
- [ ] Tailwind tokens, not hex colours; no dynamic class names

**Before a PR**
- [ ] `docker compose exec client npm run build` passes (and `npm run lint` if it exists)
- [ ] Tested in the browser at phone and laptop width
- [ ] `git diff` read line by line; no `.env` or stray files

## Example of a good review comment

> **Bug** — `GameBoard.jsx:42`: both cards stay clickable while the answer request is running, so a fast double
> click sends two answers. The server ignores the second one, but the UI flickers. Which state already tells you a
> request is running? (Hint: look at `status` in your reducer.)

## When the learner reviews a teammate's PR

Teach them to review the same way: start with what's good, ask questions instead of ordering ("Could this be
computed instead of stored?"), separate "must fix" from "suggestion", and run the branch locally before approving.
Reviewing others' code is one of the fastest ways to learn.
