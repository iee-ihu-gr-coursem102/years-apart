---
name: testing-react-components
description: Use when a Years Apart learner asks about frontend tests, Vitest, React Testing Library, testing formatYear or the game reducer, or wants to prove a component works — and before installing any test package.
---

# Testing React code

**Check first:** the architecture only requires backend tests (Pest). Frontend tests are **optional** for Years
Apart. If `client/package.json` has no `vitest`, the team must agree before anyone installs it (it changes
`package.json` for everyone). If they don't adopt it, still teach the ideas below — they're exam material — and
test by hand with the browser checklist at the end.

## What's worth testing (best value first)

| Target | Why | Kind |
|---|---|---|
| `utils/formatYear.js` | Pure function, many edge cases (BCE, CE, large numbers) | unit |
| The game reducer | Pure function: `(state, action) → new state`. The game's rules live here | unit |
| `ScoreBarChart` percentage maths | Division by zero, rounding | unit / component |
| `ArtifactCard` | Shows the reveal only when answered; disabled while answering | component |
| Forms | `422` errors appear under the right field | component, API mocked |

Pure functions first: no DOM, no network, instant feedback. That's a design lesson too — **logic pulled out of
components into pure functions is easier to test and to explain.**

## Setup (only with the team's OK)

```bash
docker compose exec client npm install -D vitest @testing-library/react @testing-library/jest-dom @testing-library/user-event jsdom
```

`vite.config.js`: `test: { environment: 'jsdom', setupFiles: './src/test/setup.js' }`; `setup.js`:
`import '@testing-library/jest-dom/vitest'`; script `"test": "vitest"`. Run: `docker compose exec client npm test`.

## Shapes

```js
// utils/formatYear.test.js
import { describe, it, expect } from 'vitest'
import { formatYear } from './formatYear'

describe('formatYear', () => {
  it('shows BCE years without the minus sign', () => {
    expect(formatYear(-478)).toBe('478 BCE')
  })
})
```

```jsx
// components/game/ArtifactCard.test.jsx
render(<ArtifactCard artifact={artifact} revealed={false} disabled={false} onChoose={onChoose} />)
await userEvent.click(screen.getByRole('button', { name: /bronze helmet/i }))
expect(onChoose).toHaveBeenCalledWith(artifact.id)
expect(screen.queryByText(/478/)).not.toBeInTheDocument()   // year hidden before answering
```

Test **behaviour the player sees** (roles, text, clicks), not internals (state variable names, class names). Query
by role and label — if a test can't find a button by its role, a screen reader can't either.

## Teach the habit: red → green

1. Write the test for the next small behaviour; run it; watch it **fail** (proves the test can fail)
2. Write the least code to pass it
3. Tidy up, tests still green, commit

## Manual checklist when there are no tests

Before every PR, in the browser: happy path · loading (Slow 4G) · error (stop the api container:
`docker compose stop api`, then `start api`) · empty state · phone width · keyboard only · refresh mid-flow.

## Common mistakes

| Mistake | Fix |
|---|---|
| Testing that `useState` was called | Test what appears on screen |
| `getByTestId` everywhere | `getByRole` / `getByLabelText` first |
| Real network in tests | Mock the `api/` function |
| Test written after, never seen failing | Break the code once to see it fail |
