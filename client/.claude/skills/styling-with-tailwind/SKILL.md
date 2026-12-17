---
name: styling-with-tailwind
description: Use when a Years Apart learner styles a component or page — Tailwind classes, the papyrus/ochre/aegean theme, fonts, responsive layouts for phones, hover and focus states, transitions, conditional classes — or a Tailwind class has no effect.
---

# Styling with Tailwind

Tailwind = small utility classes in `className` instead of a separate CSS file. The design system's colours and
fonts live in **one theme**, so the whole app stays consistent.

## Where the theme lives

The project uses **Tailwind CSS v4** with the `@tailwindcss/vite` plugin: there is **no `tailwind.config.js`**. Tokens
live in `client/src/index.css` with `@theme`, below the existing `@import "tailwindcss";`.

Set up once (you may write this for the learner, explaining it):

```css
@import "tailwindcss";

@theme {
  --color-papyrus: #F7F4EE;
  --color-ochre: #C58B3B;    --color-ochre-hover: #A6722B;
  --color-aegean: #2B5B84;   --color-aegean-hover: #1E4363;
  --color-ink: #1F2428;      --color-slatebody: #4A4F55;
  --color-correct: #2E7D32;  --color-wrong: #B83B2B;
  --font-heading: "Merriweather", serif;
  --font-sans: "Inter", system-ui, sans-serif;
}
```

Then `bg-papyrus`, `text-ink`, `bg-ochre hover:bg-ochre-hover`, `font-heading` work everywhere. **Never** hardcode
`#C58B3B` or `bg-[#C58B3B]` in a component.

Fonts: prefer self-hosting (`@fontsource/merriweather`, `@fontsource-variable/inter`, with the team's OK) over a
Google Fonts `<link>` — no visitor IPs sent to Google, and the app still works offline in the laptop exam fallback.

## Design rules from the spec

| Rule | Classes |
|---|---|
| Body text min 16px | `text-base` and up |
| Buttons 48-56px tall | `min-h-12` (48px) to `min-h-14` (56px), `px-6` |
| Transitions 200-300ms, respect reduced motion | `transition-colors duration-200 motion-reduce:transition-none` |
| Correct / wrong always with an icon | `text-correct` + `<Check />`, `text-wrong` + `<X />` (lucide-react) |
| Visible keyboard focus | `focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aegean` |
| Artifact images 4:3 | `aspect-[4/3] w-full object-cover` |

## Mobile first

Unprefixed classes apply to **all** screens; `sm:` `md:` `lg:` add rules from that width up. Start with the phone
layout, then widen:

```jsx
<div className="grid grid-cols-1 gap-4 md:grid-cols-2">   {/* cards stacked on phones, side by side from md */}
```

Test in DevTools' device toolbar at ~390px, ~800px and ~1440px.

## Conditional classes

```jsx
const stateClass = isCorrect ? 'border-correct' : isWrong ? 'border-wrong' : 'border-transparent'
<div className={`rounded-xl border-4 ${stateClass}`}>
```

Write **full class names** in the source. Tailwind scans the files for complete class names; `border-${color}`
assembled at runtime never gets generated. If the team adds `clsx`, it only tidies this up — the rule still holds.

## Reuse without copy-paste

Same 8 classes on every primary button → make a `Button` component (`structuring-react-code`), not a long copied
string. Avoid `@apply` for everything — it hides the utilities and recreates the CSS-file problem.

## Common mistakes

| Mistake | Fix |
|---|---|
| Class has no effect | Typo, dynamic class name, or token not in the theme — check the element in DevTools → Styles |
| `bg-[#C58B3B]` everywhere | Use the `ochre` token |
| Desktop layout first, phone broken | Mobile first, add `md:` |
| `outline-none` with no replacement | Keyboard users lose their place; keep `focus-visible` styles |
| Animation ignores reduced-motion | `motion-reduce:` variants |
| Text on `ochre` hard to read | Check contrast (DevTools → Accessibility or a contrast checker) |
