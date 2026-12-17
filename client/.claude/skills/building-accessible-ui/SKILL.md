---
name: building-accessible-ui
description: Use when a Years Apart learner builds anything interactive — buttons, links, cards you click, images, modals, toasts, tables, form fields, the reveal panel — or works on keyboard navigation, screen readers, alt text, focus, colour contrast, or the ConfirmModal.
---

# Building accessible UI

Accessible = usable by keyboard, by screen reader, by colour-blind players, on a phone in the sun. Most of it is
**choosing the right HTML element** — it brings keyboard and screen-reader support for free.

## The right element

| You want | Use | Not |
|---|---|---|
| Something that does an action | `<button type="button">` | `<div onClick>` |
| Something that goes to a page | `<Link>` / `<a href>` | `<button onClick={navigate}>` |
| A clickable artifact card | A `<button>` wrapping image + title (or a button inside the card) | `<div onClick>` |
| Data in rows and columns | `<table>` with `<caption>`, `<th scope="col">` | a grid of `div`s |
| Field label | `<label htmlFor>` | placeholder text alone |
| Page structure | `<header>`, `<nav>`, `<main>`, `<footer>`, one `<h1>` per page | only `div`s |

Test: unplug the mouse. **Tab** through the page — can you reach and use everything, and always see where focus is?

## Years Apart specifics

- **Artifact images:** `alt` = the artifact's title (it's content). Decorative icons: `aria-hidden="true"`
- **Choosing:** each card's button has an accessible name: "Choose: Bronze helmet"
- **Reveal:** wrap the result in a region with `aria-live="polite"` so screen readers announce "Correct — the bronze
  helmet is from 478 BCE"
- **Correct / wrong:** colour **plus** `✓`/`✕` icon **plus** text. Never colour alone
- **Disabled while answering:** the `disabled` attribute, not just grey styling
- **Toast:** `role="status"` (polite) for info, `role="alert"` for errors; it doesn't steal focus; stays long enough
  to read (~5s), or until closed
- **Motion:** `motion-reduce:` variants on every transition

## `ConfirmModal` (delete account)

Prefer the native `<dialog>` element — `dialog.showModal()` gives focus trapping, `Esc` to close and a backdrop for
free:

```jsx
const dialogRef = useRef(null)
useEffect(() => {
  if (open) dialogRef.current?.showModal()
  else dialogRef.current?.close()
}, [open])

<dialog ref={dialogRef} onClose={onCancel} aria-labelledby="confirm-title" className="rounded-xl p-6 backdrop:bg-ink/50">
  <h2 id="confirm-title">Delete your account?</h2>
  {children}
  <button type="button" onClick={onCancel}>Cancel</button>
  <button type="button" onClick={onConfirm} className="bg-wrong text-white">Delete</button>
</dialog>
```

Checks: focus moves into the dialog on open; `Esc` cancels; focus returns to the button that opened it; the
destructive button says what it does ("Delete account", not "OK").

## Quick audit before a PR

1. Tab through: everything reachable, focus always visible, order makes sense
2. DevTools → Lighthouse → Accessibility: fix everything red
3. Every `<img>` has `alt` (empty `alt=""` only for decoration)
4. Every input has a label; errors are text and linked with `aria-describedby`
5. Zoom to 200%: nothing overlaps or gets cut off
6. Phone width (~390px): buttons at least 48px tall, nothing scrolls sideways except tables

## Common mistakes

| Mistake | Fix |
|---|---|
| `<div onClick>` | `<button type="button">` |
| Icon-only button with no name | `aria-label="Close"` |
| Placeholder as label | A real `<label>` |
| `outline: none` | `focus-visible` styles |
| Modal you can tab out of | `<dialog>` + `showModal()` |
| "Click here" link text | Say where it goes: "View your dashboard" |
| Status only in colour | Add icon + text |
