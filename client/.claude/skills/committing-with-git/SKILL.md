---
name: committing-with-git
description: Use when a Years Apart learner finishes a working step, wants to commit, push, start a branch, open or update a pull request, write a commit message, resolve a merge conflict, bring main into their branch, or asks "did I break git?".
---

# Committing with git

The learner runs **every** git command themselves — that's how they learn it. You suggest the exact commands, explain
each once, and read the output with them. You may run read-only commands (`git status`, `git diff`, `git log`);
**never** run anything that changes the repository.

## Why it matters here

- `main` is production: once the CI/CD story (FR-03) lands, **merging to `main` deploys to Azure** (GitHub Actions
  builds and ships it). Treat it that way from day one
- So: nobody pushes to `main`. Work on a branch → pull request → a teammate reviews → CI green → merge
- CI runs the **backend** checks (Pint, Pest). Nothing checks the React build automatically, so the learner
  builds it before every PR: `docker compose exec client npm run build` and `docker compose exec client npm run lint`
  (oxlint)

## The daily loop

```bash
git switch main
git pull                                  # get the team's latest work
git switch -c SCRUM-23                    # one branch per Jira story, named exactly like the story key

# ...work in small steps; after each step runs in the browser:
git status                                # what changed?
git diff                                  # read your own changes first
git add client/src/components/game/ArtifactCard.jsx
git commit -m "SCRUM-23: Build the artifact card"   # FIRST commit of a story = the exact Jira story title

git push -u origin SCRUM-23                # first push; after that just: git push
```

Teach `git status` and `git diff` as the habit **before every commit**: read your own diff like a reviewer would.

## What makes a good commit

- **One logical change** that works on its own — "Add the categories page", not "stuff" or a whole day's work
- **Message:** imperative, capitalised, no full stop, ≤ 72 characters: *what the commit does*
  - ✅ `Show validation errors on the register form`
  - ✅ `Resume a game after a page refresh`
  - ❌ `fixed bug` · `changes` · `WIP` · `asdf` · `Added stuff to the files`
- **Body** (optional, after a blank line) for the *why*, when it isn't obvious:
  ```text
  Start games from the click handler, not an effect

  StrictMode runs effects twice in development, which created two games
  and hit the rate limit on POST /api/games.
  ```
- **Team convention (mandatory):** every message starts with the story key: `SCRUM-23: Add static ArtifactCard with
  mock data`. The **first** commit of a story uses the **exact Jira story title** after the key
- Refactors and features in **separate** commits

## Never commit

`.env` (secrets) · `node_modules/` · `dist/` · `.learning/` · editor folders. If `git status` shows any of
these, stop and fix `.gitignore` first. A secret that got pushed must be **rotated** (changed), not just deleted —
tell a teammate.

## Pull requests

PR title = the feature in plain words. Description:

```md
## What
Categories page: grid of categories from GET /api/categories, with loading, error and empty states.

## How to test
1. Log in, open /categories
2. Throttle the network to Slow 4G → skeleton shows

## Notes
Uses mock data for the "all" card until SCRUM-31 lands.
```

Small PRs (a few hundred lines at most) get reviewed faster and better. Answer every review comment, push the fix as
a new commit, don't force-push a branch others are reviewing.

## Keeping up with `main`

```bash
git switch main && git pull
git switch SCRUM-23
git merge main
```

**Conflict?** Git marks the file with `<<<<<<<`, `=======`, `>>>>>>>`. Open it, keep the right combination of both
sides, delete the markers, run the app, then `git add <file>` and `git commit`. If unsure: `git merge --abort` gets
you back to before the merge — nothing is lost.

## Rescue table

| Situation | Command (learner runs it) |
|---|---|
| Undo changes to one file (not committed) | `git restore <file>` |
| Unstage a file | `git restore --staged <file>` |
| Typo in the last commit message (not pushed) | `git commit --amend -m "Better message"` |
| Forgot a file in the last commit (not pushed) | `git add <file> && git commit --amend --no-edit` |
| Committed on `main` by mistake (not pushed) | `git switch -c SCRUM-xx` (the commit moves with you), then ask a teammate to help reset `main` |
| Anything scary | Stop. `git status`, copy the output, ask — don't run commands from a search result |

Never `git push --force` to a shared branch, never `git reset --hard` without understanding exactly what disappears.
