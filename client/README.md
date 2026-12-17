# Years Apart — Client (React + Vite + Tailwind CSS)

React 19 single-page app built with Vite 8, Tailwind CSS 4, `react-router` v8 and `lucide-react`. Plain JavaScript (`.jsx`), no TypeScript.

- [Run the client](#run-the-client)
- [Learning React with Claude](#learning-react-with-claude)
- [Your first session](#your-first-session)
- [Everyday use](#everyday-use)
- [How a step works](#how-a-step-works)
- [Who writes the code](#who-writes-the-code)
- [Git: you run the commands](#git-you-run-the-commands)
- [The skills](#the-skills)
- [Troubleshooting](#troubleshooting)

---

## Run the client

Everything runs in Docker. From the **repository root**:

```bash
docker compose up -d                         # start the whole stack
docker compose run --rm client npm install   # first time, or after package.json changes
```

- App: http://localhost:5173 (hot reload: save a file and the page updates)
- API documentation (what the backend sends and expects): http://localhost:8000/api/docs
- Vite forwards `/api`, `/sanctum`, `/auth/*`, `/admin` and `/livewire` to the Laravel `api` container. In code, always call **relative** URLs like `/api/categories`, never `http://localhost:8000/...`.

| Task | Command (from the repo root) |
| :--- | :--- |
| Check the production build | `docker compose exec client npm run build` |
| Lint | `docker compose exec client npm run lint` |
| Follow the dev server logs | `docker compose logs -f client` |
| Add a package (agree with the team first) | `docker compose exec client npm install <package>` |

`node_modules` lives in a Docker volume (Linux-native files), so always install packages **through the container**, not on your laptop.

---

## Learning React with Claude

This folder ships **24 Claude Code skills** (in `client/.claude/skills/`) that turn Claude into a **mentor** while you build the real app:

- **You write the code.** Claude explains each new idea, gives you a small task with clear "done when" checks, waits, reviews your work, quizzes you, and tells you which git commands to run.
- **Why:** each of us is examined **individually** in the oral exam, on our own code. Claude makes sure you can explain everything in your files.
- Mentor mode is **on by default** for all work in `client/` (see [`CLAUDE.md`](CLAUDE.md)).

### What you need
- [Claude Code](https://code.claude.com/docs) installed: the terminal app (`claude`) or the VS Code extension
- The stack running (`docker compose up -d`)

### Start Claude in the `client/` folder ⚠️

The skills only load when Claude works inside `client/`. Pick one:

| You use | Do this |
| :--- | :--- |
| Terminal | `cd years-apart/client` then `claude` |
| VS Code | Open the `years-apart/client` folder (**File → Open Folder…**), then open Claude Code |
| A session already started at the repo root | Type `/add-dir client` |

Check: type `/` in Claude. If you see `years-apart-mentor` in the list, you're ready.

---

## Your first session

1. Type **`/years-apart-mentor`**
2. Claude asks **five quick questions** (rate 1–5 how comfortable you are with HTML/CSS, JavaScript, `async/await`, git, the terminal). Be honest: it only decides where to start
3. Claude creates your personal progress file, `years-apart/.learning/PROGRESS.md`. It is **git-ignored**: it stays on your laptop and is never committed
4. You start at **Milestone 0** (run the app, tour the folders), or directly with your Jira ticket: "I got ticket SCRUM-45, the artifact card"

If JavaScript is new to you, Claude first teaches the JavaScript React relies on (arrow functions, destructuring, `map`, `async/await`…).

---

## Everyday use

| Type | What happens |
| :--- | :--- |
| `/years-apart-mentor` | Continue where you left off, or start a ticket |
| `/years-apart-mentor status` | Where you are, what you've covered, your weak spots |
| `/years-apart-mentor quiz` | Five questions on your weak spots |
| `/years-apart-mentor summary` | All your exam answers so far |
| `/years-apart-mentor exam` | Oral exam practice (explain your file, mock exam) |

You can also just talk normally; Claude picks the right skill:

- "I got SCRUM-45, where do I start?" → it helps you **plan** the feature first
- "What is `useEffect`?" → an explanation in three levels: a simple analogy, how it works compared to plain JavaScript, and how to say it in the exam
- "Check my code" → a **review**: what's good first, then up to 5 things to fix, with hints
- "This error makes no sense" → **debugging** together: read the error, find the cause, then fix
- "How do I commit this?" → the exact **git** commands for you to run

You can write to Claude in Greek or English. Code, names and commit messages stay in English.

---

## How a step works

Each step builds one visible thing and follows the same order:

1. **Goal:** what the step adds to the app, in one sentence
2. **Teach:** new concepts only (things you already covered get one line)
3. **Task:** what to write, in which file, and how you know it's done
4. **You write it.** Stuck? Ask for a hint. Claude goes one small hint at a time: a question, then the concept, then the shape of the solution, then the missing lines
5. **Run it** in the browser; Claude reviews it
6. **Quiz:** two short questions
7. **Explain-back:** you explain your code in 3–4 sentences, as you would to the examiner
8. **Commit:** Claude gives you the commands, you run them

When the backend endpoint isn't ready yet, you build with **mock data** shaped like the API docs, and note it in your pull request.

---

## Who writes the code

| Claude writes | You write |
| :--- | :--- |
| Setup and wiring nobody learns much from (router skeleton, Tailwind theme block), explained line by line | **Every feature file** in `client/src`: pages, components, hooks, API calls |
| Tiny standalone examples of a new concept, in the chat | Your project files |

**Out of time?** You can ask Claude to write a piece for you. It will, but then you must explain it back, and it's marked in your progress file for extra exam practice. You're examined alone, so understand everything in your files.

---

## Git: you run the commands

In client work, Claude **never** runs git commands that change the repository. It tells you what to run and why. Team rules:

- One branch per Jira story, named after the key: `git switch -c SCRUM-45`
- Every commit message starts with the key: `SCRUM-45: Add the artifact card image fallback`
- The **first** commit of a story uses the **exact Jira story title**: `SCRUM-45: <story title>`
- Before every commit: `git status` and `git diff`, and read your own changes
- Before a pull request: `npm run build` and `npm run lint` pass, and you tested it on phone and laptop width
- Never push to `main`; never commit `.env`, `node_modules/`, `dist/` or `.learning/`

---

## The skills

You rarely call these yourself: the mentor picks them. Handy to know what exists.

| Skill | Helps with |
| :--- | :--- |
| `years-apart-mentor` | Entry point: sessions, progress, who writes what |
| `years-apart-roadmap` | The 10 milestones; which concepts your ticket needs |
| `planning-a-feature` | Turning a ticket into a plan before coding |
| `years-apart-frontend-spec` | Routes, endpoints, game rules, design tokens, dev environment |
| `explaining-react-concepts` | The three-level explanation and quiz format |
| `javascript-for-react` | Modern JavaScript React relies on |
| `writing-react-components` | JSX, props, lists and keys, conditions, events |
| `managing-react-state` | `useState`, immutability, `useReducer`, Context |
| `using-effects-and-refs` | `useEffect`, cleanup, StrictMode, `useRef` |
| `routing-with-react-router` | Routes, layouts, protected pages |
| `calling-the-laravel-api` | `http.js`, Sanctum cookies and CSRF, status codes |
| `handling-auth-and-sessions` | `AuthContext`, login/register/logout, GitHub button |
| `building-forms` | Controlled inputs, submit, Laravel `422` errors |
| `building-the-game-flow` | `useGameSession`, the reveal, resume after refresh |
| `building-the-dashboard` | KPI cards, pure-Tailwind bars, leaderboard |
| `styling-with-tailwind` | Theme colours, mobile first, focus and motion |
| `building-accessible-ui` | Right elements, keyboard, screen readers, modals |
| `showing-loading-and-errors` | Skeletons, error and empty states, toasts |
| `structuring-react-code` | Where files go, naming, when to split |
| `reviewing-react-code` | How Claude reviews you, and how you review teammates |
| `debugging-react-apps` | Finding the cause before changing code |
| `committing-with-git` | Branches, commits, pull requests, conflicts, rescue |
| `testing-react-components` | Vitest + Testing Library (only if the team adopts it) |
| `preparing-for-the-oral-exam` | Explain-your-file drills, mock exams, question bank |

### Open questions for the backend team

The skills tell Claude **not to guess** these. If your ticket needs one, ask in Jira or the team chat:

- What `POST /api/games` takes for a member game (`category_id`?), and what to send for the `all` category
- Whether years show as `478 BCE` / `1504 CE` (English UI) or `478 π.Χ.` / `1504 μ.Χ.`
- Whether `POST /api/register` also expects `password_confirmation`

---

## Troubleshooting

| Problem | Fix |
| :--- | :--- |
| `/years-apart-mentor` isn't in the `/` menu | Claude was started outside `client/`. Restart it inside `client/`, or type `/add-dir client` |
| Claude writes whole features instead of teaching | Say "mentor mode, please", or start with `/years-apart-mentor` |
| Claude forgot what we did last time | It reads `years-apart/.learning/PROGRESS.md`. Check the file exists, then `/years-apart-mentor status` |
| http://localhost:5173 doesn't load | `docker compose ps`, then `docker compose logs client` |
| A request fails | DevTools → Network: check the status code, then ask Claude ("this request returns 419") |
| Something in the skills is out of date | The architecture docs in `docs/architecture/` win. Tell the team, and update the skill in a small pull request |
