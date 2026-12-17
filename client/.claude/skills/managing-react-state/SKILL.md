---
name: managing-react-state
description: Use when a Years Apart learner adds or changes state — useState, updating objects or arrays, derived values, lifting state up, useReducer, Context — or when the UI doesn't update, shows an old value, "Too many re-renders", or state is duplicated in two places.
---

# Managing state in React

**State is the minimum data that changes over time and can't be computed from something else.** Every render reads
a snapshot of it. Changing state means asking React for a new render with a new value.

## Decide where a value lives

```dot
digraph where_state {
  "Comes from the server?" [shape=diamond];
  "Can be computed from props/state?" [shape=diamond];
  "Needed by many distant components?" [shape=diamond];
  "Fetched data (page/hook state)" [shape=box];
  "Plain variable during render" [shape=box];
  "Context" [shape=box];
  "useState in the closest common parent" [shape=box];
  "Comes from the server?" -> "Fetched data (page/hook state)" [label="yes"];
  "Comes from the server?" -> "Can be computed from props/state?" [label="no"];
  "Can be computed from props/state?" -> "Plain variable during render" [label="yes"];
  "Can be computed from props/state?" -> "Needed by many distant components?" [label="no"];
  "Needed by many distant components?" -> "Context" [label="yes"];
  "Needed by many distant components?" -> "useState in the closest common parent" [label="no"];
}
```

Years Apart examples: the logged-in user → **Context** (`AuthContext`). Current game → **a reducer in a custom hook**
(`useGameSession`). Modal open/closed → **`useState`** in the page. Accuracy % → **computed**, never stored.

## Concepts, in teaching order

| Concept | Core idea |
|---|---|
| `useState` | `const [value, setValue] = useState(initial)`. Setter schedules a re-render |
| Immutable updates | New object/array every time: spread, `map`, `filter`. Never `push` or `obj.x =` |
| Updater function | `setScore(s => s + 100)` when the next value depends on the previous |
| Derived values | `const accuracy = Math.round(correct / total * 100)` — just a variable |
| Lifting state up | Two siblings need it → move it to the parent, pass value + callback down |
| `useReducer` | Many related values that change together → one state object + named actions |
| Custom hook | A function `useSomething()` that uses hooks; shares logic, not state |
| Context | Avoid passing a prop through five layers; for app-wide data (current user) |

## Immutable update patterns

```js
setUser(prev => ({ ...prev, nickname: newNickname }))           // object field
setItems(prev => [...prev, newItem])                             // append
setItems(prev => prev.filter(item => item.id !== id))           // remove
setItems(prev => prev.map(item => item.id === id ? { ...item, done: true } : item)) // change one
```

## `useReducer` — when the game needs it

The game has `status`, `round`, `score`, `pair`, `result`... changing **together** on each server response. With
five `useState`s they drift out of sync. A reducer gives one place where every transition is named:

```js
function reducer(state, action) {
  switch (action.type) {
    case 'answer_sent':     return { ...state, status: 'answering' }
    case 'answer_received': return { ...state, status: 'revealed', result: action.result, score: action.score }
    default: throw new Error(`Unknown action ${action.type}`)
  }
}
```

The full game reducer is the learner's job in `building-the-game-flow`.

## Common mistakes

| Symptom | Cause | Fix |
|---|---|---|
| UI doesn't update | Mutated state (`state.items.push(x)`) | Make a new array/object |
| Value is "one behind" | Reading state right after setting it | Use the value you set, or the updater function |
| "Too many re-renders" | Calling a setter during render: `onClick={setOpen(true)}` | `onClick={() => setOpen(true)}` |
| Two copies that disagree | Same data in two `useState`s, or a prop copied into state | One source of truth; compute the rest |
| `useEffect` that sets state from other state | Derived value stored | Compute it during render instead |
| Context for everything | Every change re-renders all consumers | Context only for app-wide, rarely changing data |
| Hook inside an `if` or loop | Hooks must run in the same order every render | Call hooks at the top level |

## Quiz ideas

- "Why is `accuracy` not state on the dashboard?"
- "This click handler does `game.score += 100; setGame(game)`. Why doesn't the HUD change?"
- "When would you pick `useReducer` over `useState`? Use the game as the example."
