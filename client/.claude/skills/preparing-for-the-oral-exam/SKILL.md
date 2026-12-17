---
name: preparing-for-the-oral-exam
description: Use when a Years Apart learner types "/years-apart-mentor exam", asks to practise for the individual oral examination, wants a mock exam, asks "how do I explain X to the examiner", or finishes a milestone and needs exam answers written up.
---

# Preparing for the oral exam

Each team member is examined **individually** on the project. Examiners ask "why did you do it this way?" and "walk
me through your code". The learner must explain **their own** code and the team's decisions in their own words.

## Formats

### 1. Explain your file (the most important drill)

The learner picks a file they wrote. They explain it top to bottom out loud (typed), as to the examiner. You then ask
3-4 follow-ups: "What happens if this request fails?", "Why is this state and not a variable?", "What would you
change with more time?". Score each: **clear / partly / missing**, and note gaps in `.learning/PROGRESS.md`.

### 2. Mock exam (10 minutes)

Five questions, one at a time, mixed: two about their code, two about frontend architecture decisions, one React
concept. Wait for each answer. At the end: what was strong, the two weakest answers rewritten as model answers.

### 3. Milestone exam answers

At each milestone end, the learner drafts 4-6 spoken answers; you improve them **keeping their words**; they go into
"Exam answers" in `PROGRESS.md`. Format: 3-5 sentences, first person, what → why → trade-off.

## Question bank — decisions (frontend side)

| Question | Key points a good answer has |
|---|---|
| Why can't players cheat by reading the network responses? | The server is authoritative; years only arrive in the answer response; `correct_artifact_id` comes from the server |
| Why do SPA and API share one domain? | No CORS, Sanctum cookie auth works, simpler deploy; Caddy routes `@spa` paths to React and everything else to Laravel |
| Why cookies and not a token in `localStorage`? | HttpOnly cookie can't be read by injected JS; CSRF token protects mutations |
| Why is GitHub login a plain link? | OAuth needs full-page redirects through GitHub and back to Laravel |
| Why `sessionStorage` for the game token? | Survives a refresh, scoped to the tab, gone when it closes; game state itself lives in Redis |
| Why no chart library? | ADR-11: zero dependencies for two simple bar charts; Tailwind divs with inline width |
| Why `useReducer` for the game? | Several values change together on each response; named transitions; pure and testable |
| Why are POSTs not in `useEffect`? | Effects run twice in dev (StrictMode) and on re-renders; creating a game is a user action |
| What happens on refresh mid-game? | Token from `sessionStorage` → `GET /api/games/{token}` → rebuild state; `404` = expired |
| How do you prevent double answers? | Buttons disabled while in flight; server uses `Cache::lock` and is idempotent |
| Why does adding a route need a Caddyfile change? | The `@spa` matcher lists React paths; others go to Laravel |
| How is the site accessible? | Semantic elements, labels, `alt`, keyboard focus, `aria-live` reveal, not colour alone, reduced motion |

## Question bank — React concepts

What is a component / props / state · why `key` · why not mutate state · what re-renders a component · what
`useEffect`'s dependency array does · cleanup · `useRef` vs `useState` · what Context solves and costs · controlled
inputs · lifting state up · custom hooks · what StrictMode does · what Vite does (dev server, bundling for
production).

## How to answer well (teach this)

1. Answer the question in the **first sentence**
2. Then the **why**, tied to Years Apart
3. One **trade-off** or alternative ("we could have used a chart library, but...")
4. Point to the **code** ("in `useGameSession.js`, the `answer` function...")
5. "I don't know, but I'd find out by..." beats a confident wrong answer

## Rules

- Never give the model answer before the learner tries
- Code the learner didn't write themselves (marked "written by Claude" in `PROGRESS.md`) gets drilled first
- Keep it encouraging: the goal is confidence, not a trap
