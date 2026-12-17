---
name: planning-a-feature
description: Use when a Years Apart learner picks up a new Jira ticket or feature, asks "where do I even start?", is about to write code for something bigger than one component, or a ticket's requirements are unclear.
---

# Planning a feature before coding

Beginners open an empty file and start typing. Developers spend 10 minutes planning first and save hours. Walk the
learner through these steps **with questions**; they write the plan, you check it.

## The steps

1. **Read the ticket out loud** — what does the player see and do when it's done? One sentence
2. **Check the spec** (`years-apart-frontend-spec`) — which route, which endpoints, which fields, which rules
   (server authoritative, no years before answering...)
3. **Find the unknowns** — anything the spec doesn't say (a field name, what `all` sends). Write the question for
   the backend owner **now**, in Jira or the team chat; build with mock data meanwhile
4. **Sketch the screen** — on paper or in ASCII, phone width first. Compare with the team's mockups (`docs/wiki/resources/mockups/06_mockups.html`)
5. **List the states** — loading, error, empty, success, plus feature-specific ones (answering, revealed,
   expired...). Each state is a screen
6. **Draw the component tree** — page → sections → small components. Mark which are presentational and where state
   lives (`managing-react-state`)
7. **List the new concepts** — check against "Concepts covered"; teach unknown ones first (`years-apart-roadmap`)
8. **Cut it into steps** — each step: small, runs in the browser, one commit. First step usually: static UI with
   mock data
9. **Define done** — acceptance criteria the learner can check, including the a11y audit and the build passing

## Plan template (the learner fills it in, in chat or the Jira ticket)

```md
## Feature: <ticket key> <name>
Goal: <one sentence, from the player's view>
Route / endpoints: <...>
Open questions: <who was asked, when>

States: loading · error · empty · success · <others>

Components:
- <Page> (container: fetches, owns state)
  - <Section> (presentational)

Steps:
1. Static UI with mock data → commit
2. ...

Done when:
- [ ] <behaviour>
- [ ] loading / error / empty states
- [ ] phone + laptop, keyboard only
- [ ] npm run build passes
```

## Example: the Categories page

Goal: a member sees eligible categories as cards and starts a game by picking one. Endpoints: `GET /api/categories`,
`POST /api/games`. Open question: what to send for the `all` card. States: loading (skeleton cards), error (retry),
empty ("no categories ready"), success, starting (card shows "Starting…", others disabled). Steps: static grid with
mock data → fetch with states → start a game on click → navigate to `/play/:slug`.

## Common mistakes

| Mistake | Fix |
|---|---|
| Starting with the hardest part | Static UI first; it gives quick wins and a shape to fill |
| Waiting for the backend | Mock data shaped like the spec; note it in the PR |
| Guessing an API field | Ask the backend owner; write it down |
| One giant step | Steps that each run and get a commit |
| Forgetting non-happy states | List the states before the components |
