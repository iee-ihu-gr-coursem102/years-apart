---
name: structuring-react-code
description: Use when a Years Apart learner's component or file grows long, logic is copy-pasted between files, they're unsure where a new file or function belongs, how to name things, when to extract a component or custom hook, or before refactoring.
---

# Structuring React code

The course grades **clean, modular code** (the backend's target is methods ≤ 15 lines). The same spirit applies to
the client: **small pieces, each with one job, named for what they do.**

## Where things go

| It is... | It goes in | Example |
|---|---|---|
| A route-level screen | `pages/` | `DashboardPage.jsx` |
| A reusable piece of UI | `components/<area>/` | `components/game/ArtifactCard.jsx` |
| Generic UI used everywhere | `components/common/` | `ConfirmModal.jsx`, `Toast.jsx`, `Button.jsx` |
| Reusable stateful logic (uses hooks) | `hooks/` | `useGameSession.js` |
| App-wide shared state | `context/` | `AuthContext.jsx` |
| Talking to the server | `api/` | `gameApi.js` |
| A pure function (no React) | `utils/` | `formatYear.js` |

If a file is used by **one** page only, keeping it next to that page's area is fine. Don't create folders "just in
case".

## When to split

Split a component when one of these is true:

- It's past ~100-150 lines, or the JSX doesn't fit on one screen
- It does two jobs (fetching **and** rendering a complex list)
- A piece of the JSX has its own name in conversation ("the reveal panel", "the HUD")
- The same markup appears twice

Extract a **custom hook** when the logic (state + effects + handlers) is the complicated part and the JSX is simple,
or two components need the same logic. A hook shares **logic**, not state: two components calling
`useGameSession()` each get their own game.

Extract a **util** when it's a pure calculation (`formatYear`, `percentage`). Pure functions are the easiest code to
test and to explain in the exam.

## Naming

| Thing | Convention | Example |
|---|---|---|
| Component + its file | PascalCase | `LeaderboardTable.jsx` |
| Hook | `use` + PascalCase | `useGameSession` |
| Event handler inside a component | `handle` + event | `handleChoose`, `handleSubmit` |
| Callback prop | `on` + event | `onChoose`, `onConfirm` |
| Boolean | `is`/`has`/`can` | `isAnswering`, `hasPassword` |
| API function | verb + noun | `getCategories`, `submitAnswer` |

## Principles to teach (with Years Apart examples)

- **Single responsibility:** `GameBoard` shows; `useGameSession` decides; `gameApi` talks to the server
- **DRY, but not too early:** copy once is fine; the third copy means extract. Premature abstractions are harder
  to change than duplication
- **Props down, events up:** children never reach into a parent's state
- **Single source of truth:** one place owns each piece of data; everything else derives from it
- **Explicit over clever:** a readable `if` beats a nested ternary
- **Delete dead code:** commented-out blocks and unused imports go; git remembers them

## Refactoring safely

1. It works now — commit first
2. Change structure **or** behaviour, never both in one step
3. Run the app after each move; check the browser console
4. Commit the refactor separately: `Extract RevealPanel from GameBoard`

## Common mistakes

| Mistake | Fix |
|---|---|
| One 400-line `GamePage` | Hook for logic, components for UI parts |
| `utils.js` with 30 unrelated functions | One file per topic |
| `data`, `info`, `temp`, `flag` names | Say what it is |
| Abstracting after the first use | Wait for the second or third |
| Refactor + new feature in one commit | Two commits |
