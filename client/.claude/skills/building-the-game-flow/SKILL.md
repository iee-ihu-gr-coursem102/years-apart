---
name: building-the-game-flow
description: Use when a Years Apart learner works on the game — GamePage, useGameSession, GameBoard, ArtifactCard, the reveal, next round, GameSummary, Quick Play vs member games, resuming after refresh, sessionStorage tokens, double clicks, image prefetching, or an expired game.
---

# Building the game flow

The heart of Years Apart and the part examiners will ask about most. **The server runs the game; the client shows
it.** The client never knows years before answering and never decides if an answer is right.

## The loop

```dot
digraph game {
  "no game" -> "starting" [label="click Start / category"];
  "starting" -> "choosing" [label="POST /api/games"];
  "choosing" -> "answering" [label="click a card"];
  "answering" -> "revealed" [label="POST .../answer"];
  "revealed" -> "choosing" [label="POST .../next (round < 10)"];
  "revealed" -> "finished" [label="POST .../next (round 10)"];
  "choosing" -> "expired" [label="404"];
}
```

Each box is a `status` in the reducer. Have the learner draw this before writing code — it **is** the design.

## Who does what

| Piece | Job |
|---|---|
| `gameApi.js` | `startGame`, `getGame`, `submitAnswer`, `nextRound` (`calling-the-laravel-api`) |
| `hooks/useGameSession.js` | `useReducer` with the statuses above; actions that call the API and dispatch; token in `sessionStorage`; resume; prefetch |
| `pages/GamePage.jsx` | Reads `mode` (and `slug`), calls the hook, shows skeleton / error / board / summary |
| `components/game/GameBoard.jsx` | Presentational: HUD (round x/10, score), question, two cards, reveal, Next button |
| `ArtifactCard.jsx` | One artifact: 4:3 image, title, a button to choose; after reveal: year, material, description, attribution |
| `GameSummary.jsx` | Final score; guests see "Register to save your scores", members see Dashboard / Play again |

## Rules that shape the code

1. **POSTs happen in event handlers, never in effects.** Starting a game is a click (Quick Play button, a category
   card). An effect would create two games under StrictMode and hit the `429` limit
2. **Resume with GET.** Save `{ token, mode, slug }` in `sessionStorage` after starting. On `GamePage` mount, if a
   token exists, `GET /api/games/{token}` and rebuild state from the snapshot (it says if the round is already
   answered). `404` → clear storage, show "Game expired — start a new one"
3. **In-flight guard.** While status is `answering` (or `advancing`), both cards and the Next button are disabled.
   The backend is idempotent too, but the UI shouldn't rely on it
4. **Prefetch.** The answer response includes the next pair's image URLs → `new Image().src = url` for each, so round
   N+1 appears instantly
5. **Image resilience.** `<img onError>` swaps to `/fallback-artifact.svg`; show `ArtifactSkeleton` until loaded
6. **Mode differences come from props, not copies.** One `GamePage`/`GameBoard`; `mode="quick"` sends no
   `category_id` (guests get a `422` if they do)
7. **Clear the token** when the game finishes, on logout, and on `404`

## Reducer skeleton to discuss (the learner fills it in)

```js
const initialState = { status: 'idle', token: null, round: 0, maxRounds: 10, score: 0,
                       pair: [], result: null, summary: null, error: null }

function gameReducer(state, action) {
  switch (action.type) {
    case 'start_requested':   // → 'starting'
    case 'game_loaded':       // snapshot from POST /games or GET /games/{token}
    case 'answer_requested':  // → 'answering'
    case 'answer_revealed':   // result, score, correct id
    case 'next_requested':
    case 'round_loaded':
    case 'game_finished':     // summary
    case 'game_expired':
    case 'request_failed':
    default: throw new Error(`Unknown action: ${action.type}`)
  }
}
```

Every case returns a **new** object. Each action name says what happened, not what to set.

## Suggested steps (split Milestone 6)

1. Static `GameBoard` with a mock pair (no API) — props only
2. Reducer + `startGame` on a button, show round 1
3. Choosing → answer → reveal, with the in-flight guard
4. Next round → finish → `GameSummary`
5. `sessionStorage` + resume on refresh + expired game
6. Prefetching, image fallback, skeleton between rounds
7. Member mode: `/play/:slug`, categories page starts the game

## Common mistakes

| Mistake | Fix |
|---|---|
| Mock data with years in the pair | The pair never has years before answering — mocks must match the real API |
| Comparing years in the client to decide correct | Use `correct_artifact_id` from the response |
| `POST /api/games` in `useEffect` | Event handler (rule 1) |
| Five `useState`s for game state | One reducer — they change together |
| Token in `localStorage` | `sessionStorage`: one game per tab, gone when the tab closes |
| Cards clickable twice | Disable while `answering` |
| Correct/wrong shown only by colour | Colour + `✓`/`✕` icon + text (`building-accessible-ui`) |
| Reveal not announced | Reveal region with `aria-live="polite"` |

## Quiz ideas

- "How does the app make sure the player can't find the answer in DevTools?"
- "The player refreshes in the middle of round 4. What happens, step by step?"
- "Why does the game use `useReducer` instead of several `useState`s?"
- "What stops a double click from scoring an answer twice — in the client and on the server?"
