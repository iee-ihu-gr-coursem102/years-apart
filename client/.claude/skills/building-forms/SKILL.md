---
name: building-forms
description: Use when a Years Apart learner builds a form — login, register, change nickname, change password, delete account — or works on controlled inputs, onChange, onSubmit, showing Laravel 422 validation errors, disabling a button while saving, or a page reloading on submit.
---

# Building forms

A **controlled input** shows the value from state and tells React every keystroke. State is the single source of
truth; the input just displays it.

## Concepts, in teaching order

| Concept | Core idea |
|---|---|
| Controlled input | `value={email}` + `onChange={e => setEmail(e.target.value)}` |
| One state object for a form | `const [form, setForm] = useState({ email: '', password: '' })` + one `handleChange` using `e.target.name` |
| Submit | `<form onSubmit={handleSubmit}>` + `event.preventDefault()` — not `onClick` on the button |
| Labels | `<label htmlFor="email">` ↔ `<input id="email">` — clickable and read by screen readers |
| Submitting state | `isSubmitting` disables the button; prevents double submits |
| Server errors | `422` → `error.errors` → message under each field |
| Client checks | Only cheap ones (required, matching passwords). **The server validates for real** |

## Reference shape

```jsx
function NicknameForm({ currentNickname, onSaved }) {
  const [nickname, setNickname] = useState(currentNickname)
  const [errors, setErrors] = useState({})
  const [isSubmitting, setIsSubmitting] = useState(false)

  async function handleSubmit(event) {
    event.preventDefault()
    setIsSubmitting(true)
    setErrors({})
    try {
      const user = await updateNickname(nickname)
      onSaved(user)
    } catch (error) {
      if (error.status === 422) setErrors(error.errors)
      else throw error                       // or show a toast — see showing-loading-and-errors
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <form onSubmit={handleSubmit} noValidate>
      <label htmlFor="nickname">Nickname</label>
      <input id="nickname" value={nickname} onChange={e => setNickname(e.target.value)}
             aria-invalid={Boolean(errors.nickname)} aria-describedby="nickname-error" />
      {errors.nickname && <p id="nickname-error" className="text-wrong">{errors.nickname[0]}</p>}
      <button type="submit" disabled={isSubmitting}>{isSubmitting ? 'Saving…' : 'Save'}</button>
    </form>
  )
}
```

Show it standalone; the learner builds `AuthPage`'s forms and the three `ProfilePage` sections themselves. When the
same pattern repeats three times, it's a good moment to discuss extracting a small `FormField` component
(`structuring-react-code`) — let the learner propose it.

## Years Apart specifics

- **Register:** `nickname`, `email`, `password` (ask the backend whether it also expects `password_confirmation`)
- **Change password:** `current_password` + new password; the whole section hidden when `has_password === false`
- **Delete account:** a `ConfirmModal` (`building-accessible-ui`). Local users type their current password;
  GitHub-only users confirm. After success: clear the user, go to `/`
- **Auth tabs:** Login / Register on one page; switching tabs keeps neither password

## Common mistakes

| Symptom | Cause | Fix |
|---|---|---|
| Page reloads on submit | No `event.preventDefault()` | Add it first thing in `handleSubmit` |
| "A component is changing an uncontrolled input to be controlled" | Initial value `undefined` | Start with `''` |
| Can't type in the input | `value` without `onChange` | Add `onChange` |
| Double account created | Button not disabled while submitting | `disabled={isSubmitting}` |
| Old error stays after fixing | Errors not cleared | `setErrors({})` before each submit |
| Error colour only | Colour-blind users miss it | Text message + `aria-invalid` |
| Laravel's message shown as `["The email has already been taken."]` | Rendering the array | Show `errors.email[0]` |
| Duplicating server rules in the client | Two places to keep in sync | Server is the truth; client checks only the obvious |

## Quiz ideas

- "Why is `onSubmit` on the form better than `onClick` on the button?"
- "Laravel answers `422` with `{ errors: { email: ['...'] } }`. How does that message reach the screen?"
- "Why validate on the server if the browser already checks the field is filled?"
