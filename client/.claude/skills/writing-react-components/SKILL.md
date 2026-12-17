---
name: writing-react-components
description: Use when a Years Apart learner creates or edits a React component — JSX, props, children, rendering lists with map and key, conditional rendering, event handlers, splitting a big component — or hits "Each child in a list should have a unique key", "Objects are not valid as a React child", or "Adjacent JSX elements must be wrapped".
---

# Writing React components

A component is a **function that takes props and returns what the screen should look like**. React calls it again
whenever its props or state change. Everything below follows from that sentence.

## Concepts, in teaching order

| Concept | Core idea | Where in Years Apart |
|---|---|---|
| JSX | HTML-like syntax that compiles to JS. `className`, `htmlFor`, `{expression}`, one root (or `<>...</>`) | every file |
| Component | Capitalised function returning JSX. One file, one main component | `ArtifactCard.jsx` |
| Props | Inputs from the parent, read-only. Destructure in the signature | `<KpiCard label="Accuracy" value="72%" />` |
| `children` | Whatever is between the tags | `ConfirmModal` body |
| Lists | `.map()` returning JSX, each with a stable `key` from the data (`artifact.id`), not the index | categories grid, leaderboard rows |
| Conditional rendering | `&&`, ternary, early `return` | reveal panel only after answering |
| Events | `onClick={handleChoose}` — pass the function, don't call it | choosing an artifact |
| Composition | Small components combined; data down via props, events up via callback props | `GameBoard` → `ArtifactCard` |

## Reference shape

```jsx
// components/dashboard/KpiCard.jsx
export function KpiCard({ label, value, icon: Icon }) {
  return (
    <div className="rounded-xl bg-white p-4 shadow-sm">
      {Icon && <Icon aria-hidden="true" className="size-5 text-aegean" />}
      <p className="text-slatebody">{label}</p>
      <p className="font-heading text-2xl text-ink">{value}</p>
    </div>
  )
}
```

```jsx
// a parent renders a list
{categories.map(category => (
  <CategoryCard key={category.slug} category={category} onPick={handlePick} />
))}
```

Teach the shape, then the learner writes their own component. Use this as a **standalone example**, not their file.

## Presentational vs. container

The spec splits them on purpose — make the learner see why:

- **Presentational** (`GameBoard`, `ArtifactCard`, `KpiCard`): only props in, JSX out, callbacks up. No `fetch`, no
  context. Easy to reuse with mock data
- **Container / page** (`GamePage`, `DashboardPage`): gets the data (hook, API), handles loading/errors, passes plain
  props down

Exam line: "`GameBoard` doesn't know where the data comes from, so Quick Play and member games reuse it."

## Common mistakes

| Mistake | Fix |
|---|---|
| `onClick={handleChoose(id)}` — runs during render | `onClick={() => handleChoose(id)}` |
| `key={index}` on a list that can change | Use the item's id/slug |
| `class=` / `for=` | `className=` / `htmlFor=` |
| Rendering an object: `{user}` | Render a field: `{user.nickname}` |
| Two root elements | Wrap in `<>...</>` |
| Changing a prop: `props.score = 5` | Props are read-only; the parent owns the value |
| Component name in lowercase (`artifactCard`) | React treats lowercase as an HTML tag — capitalise |
| Defining a component inside another component | Move it to the top level of the file; otherwise it's recreated every render and loses state |
| `<div onClick>` as a button | Use `<button type="button">` (see `building-accessible-ui`) |
| A 300-line page | Split by responsibility (`structuring-react-code`) |
| `{count && <Badge />}` shows `0` | `{count > 0 && <Badge />}` |

## Quiz ideas

- "What's wrong: `<button onClick={choose(artifact.id)}>`?"
- "Why does React need a `key` on list items, and why not the index?"
- "Why does `GameBoard` take `onChoose` as a prop instead of calling the API itself?"
