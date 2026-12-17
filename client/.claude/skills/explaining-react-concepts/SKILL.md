---
name: explaining-react-concepts
description: Use when a learner meets a React, JavaScript or web concept for the first time, asks "what is X", "why does X", "I don't get X", or when quizzing them on a concept in the Years Apart project.
---

# Explaining concepts to a beginner

Every **new** concept gets three explanations, in this order, with these headings. The learner is a beginner: no
framework background. Bridge from plain HTML and JavaScript, never from Vue or Angular.

## The three levels

### 🧸 Like I'm 5
- No code, no jargon, 2-4 sentences
- One everyday analogy that maps to the **real mechanism** (not "it's like magic")

### 🟢 From plain JavaScript
- Open with how you would do it **without React** (DOM: `document.querySelector`, `addEventListener`,
  `element.textContent = ...`), then what React does instead and why
- A small side-by-side snippet (under 10 lines each) when it helps
- Connect to Years Apart: where in the app this concept shows up
- One **gotcha** line: the bug beginners hit with it

### 🎯 For your oral exam
- Something to **say out loud**, in first person, in quotes, 3-5 sentences
- Must cover: what it does, **why** we use it here, one trade-off or pitfall
- Uses the correct words (render, state, props, effect, dependency array, re-render, immutable, controlled input...)
- Ties to a Years Apart decision when there is one ("the server is authoritative, so...")

## Worked example: `useState`

### 🧸 Like I'm 5
> A component is a drawing on a whiteboard. `useState` is a sticky note next to it that remembers something — like the
> player's score. When you change the note, React wipes the whiteboard and draws it again using the new number. The
> note survives the redraw; the drawing doesn't.

### 🟢 From plain JavaScript
> Without React you keep a variable and update the page yourself — and if you forget one place, the page lies:
> ```js
> let score = 0
> button.addEventListener('click', () => {
>   score += 100
>   scoreEl.textContent = score   // you must remember to do this
> })
> ```
> With React you describe what the page looks like **for a given value**, and React redraws when the value changes:
> ```jsx
> const [score, setScore] = useState(0)
> return <button onClick={() => setScore(score + 100)}>Score: {score}</button>
> ```
> In Years Apart, the game HUD's round and score are state. Gotcha: right after `setScore(score + 100)`, `score` is
> still the old value inside the same function — the new value arrives on the next render.

### 🎯 For your oral exam
> "`useState` gives a component a value that survives between renders. Calling the setter doesn't change the variable
> right away; it asks React to render the component again with the new value, and React updates only the parts of the
> page that changed. I keep state small and compute everything else from it during render — for example the accuracy
> percentage is calculated, not stored. When the next value depends on the previous one I use the updater form,
> `setScore(s => s + 100)`, so I never work with an out-of-date value."

## Quiz format (after the explanations and a working step)

1. **Code question** — a short snippet: what does it show, or what's the bug
   > "This button calls `setScore(score + 100)` twice in one click. What does the score show after one click?"
2. **Explain-it question** — phrased the way the examiner might ask
   > "Why doesn't the score update if you write `score = score + 100` instead of calling `setScore`?"

Ask both, then **stop and wait**. A wrong or partial answer goes into "Weak spots" in `.learning/PROGRESS.md`.
Correct answers: say what was right and add one sentence that deepens it.

## Repeated concepts

- Covered and used the same way: one line — "`useState` again, nothing new here"
- Covered but used in a new way (first updater function, first effect cleanup): three levels for the **new part only**

## Common mistakes

| Mistake | Fix |
|---|---|
| Level 2 compares to Vue/Angular | Compare to plain JS and the DOM |
| Level 1 has code or jargon | Analogy only |
| Level 3 is a textbook definition | First person, spoken, with a *why* and a trade-off |
| Five concepts explained in one go | Split the step; max ~3 new concepts per step |
| Explaining without an example | Every level 2 has a snippet or a pointer to the project file |
