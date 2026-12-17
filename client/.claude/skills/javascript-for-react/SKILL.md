---
name: javascript-for-react
description: Use when a Years Apart learner is unsure about modern JavaScript that React code relies on — arrow functions, destructuring, spread, map/filter/find, template literals, ternaries, optional chaining, modules, promises, async/await, try/catch — or when React code confuses them because of the JavaScript, not React.
---

# JavaScript you need before (and during) React

Most "React is confusing" moments are JavaScript moments. Teach these on demand, with the three levels from
`explaining-react-concepts`, each with a Years Apart example. A learner who rated JavaScript 1-2 does this skill's
**Milestone 1** before any React.

## The list, in teaching order

| # | Concept | Years Apart example |
|---|---|---|
| 1 | `const` / `let` (never `var`) | `const maxRounds = 10` |
| 2 | Arrow functions, implicit return | `const isBce = year => year < 0` |
| 3 | Template literals | `` `${Math.abs(year)} BCE` `` |
| 4 | Ternary and `&&` | `year < 0 ? 'BCE' : 'CE'` |
| 5 | Objects, arrays, destructuring | `const { nickname, email } = user` · `const [left, right] = pair` |
| 6 | Spread / rest — copying, not mutating | `{ ...state, score: state.score + 100 }` |
| 7 | `map`, `filter`, `find`, `some`, `reduce` | `games.map(g => g.score)` |
| 8 | `?.` and `??` | `user?.nickname ?? 'Guest'` |
| 9 | Modules: `export`, `export default`, `import` | `export function formatYear(year) {...}` |
| 10 | Truthy / falsy | `0`, `''`, `null`, `undefined`, `NaN`, `false` |
| 11 | Promises, `async` / `await`, `try` / `catch` / `finally` | `const data = await getCategories()` |
| 12 | `JSON`, `fetch` basics | `await response.json()` |
| 13 | `sessionStorage` / `localStorage` | `sessionStorage.setItem('gameToken', token)` |

## Milestone 1 exercise: `utils/formatYear.js`

The learner writes it; you review. Acceptance criteria (confirm the BCE/CE wording with the team first — see
`years-apart-frontend-spec`, "Open questions"):

- `formatYear(-478)` → `"478 BCE"` · `formatYear(1504)` → `"1504 CE"`
- Named export, one small function, no `if` pyramid
- They try it in the browser console or a quick `console.log` before using it in a component

Good follow-up questions: "What should `formatYear(0)` do, given the database forbids year 0?" "Why `Math.abs`?"

## Gotchas that bite in React

| Gotcha | Why it matters in React |
|---|---|
| `{count && <Badge />}` renders `0` when `count` is `0` | Use `count > 0 && ...` or a ternary |
| `array.sort()` and `array.reverse()` change the original | Copy first: `[...items].sort(...)` — state must not be mutated |
| `push`, `splice`, `obj.x = 1` mutate | React won't see the change. Use spread, `map`, `filter` |
| Comparing objects with `===` compares identity | Two equal-looking objects are `!==`; matters for dependency arrays |
| Forgetting `await` | You get a `Promise`, not data — `Promise {<pending>}` in the console |
| `async` function in `forEach` | `forEach` doesn't wait. Use `for...of` or `Promise.all` |
| `fetch` doesn't throw on `404`/`500` | Check `response.ok` — `calling-the-laravel-api` does it once in `http.js` |
| `export default` vs named export mixed up | `import X from` vs `import { X } from`. The project prefers named exports for utils and hooks |

## How to teach a JS gap mid-React

1. Stop the React step; say "this is a JavaScript thing, not React"
2. Three levels, with a 3-line console example they run in the browser console
3. Return to the React step and point at the exact line that uses it
4. Add it to "Concepts covered" so it isn't taught twice
