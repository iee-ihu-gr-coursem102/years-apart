import { useState } from 'react'
import { useNavigate } from 'react-router'
import { useAuth } from '../../hooks/useAuth.js'
import PasswordInput from './PasswordInput.jsx'

export default function RegisterForm() {
  const { register } = useAuth()
  const navigate = useNavigate()
  const [nickname, setNickname] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [passwordConfirmation, setPasswordConfirmation] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)
  const [error, setError] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})

  async function handleRegister(e) {
    e.preventDefault()
    if (isSubmitting) return

    if (password !== passwordConfirmation) {
      setError('')
      setFieldErrors({ password_confirmation: ['Passwords do not match.'] })
      return
    }

    setIsSubmitting(true)
    setError('')
    setFieldErrors({})

    try {
      await register({ nickname, email, password, password_confirmation: passwordConfirmation })
      navigate('/categories')
    } catch (err) {
      if (err.status === 422) {
        setFieldErrors(err.errors ?? {})
      } else if (err.status === 429) {
        setError('Too many attempts. Please wait a minute and try again.')
      } else {
        setError('Something went wrong. Please try again.')
      }
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <form onSubmit={handleRegister} className="mx-auto mt-8 max-w-sm space-y-4 rounded-2xl border-2 border-ink bg-white p-6 text-left shadow-hard-soft">
      <div>
        <label htmlFor="register-nickname" className="block font-semibold text-ink">Nickname</label>
        <input
          id="register-nickname" type="text" required value={nickname} onChange={(e) => setNickname(e.target.value)}
          aria-invalid={Boolean(fieldErrors.nickname)} aria-describedby={fieldErrors.nickname ? 'register-nickname-error' : undefined}
          className="mt-1 w-full min-h-12 rounded-xl border border-slatebody/30 px-4"
        />
        {fieldErrors.nickname && <p id="register-nickname-error" className="mt-1 text-wrong">{fieldErrors.nickname[0]}</p>}
      </div>

      <div>
        <label htmlFor="register-email" className="block font-semibold text-ink">Email</label>
        <input
          id="register-email" type="email" required value={email} onChange={(e) => setEmail(e.target.value)}
          aria-invalid={Boolean(fieldErrors.email)} aria-describedby={fieldErrors.email ? 'register-email-error' : undefined}
          className="mt-1 w-full min-h-12 rounded-xl border border-slatebody/30 px-4"
        />
        {fieldErrors.email && <p id="register-email-error" className="mt-1 text-wrong">{fieldErrors.email[0]}</p>}
      </div>

      <div>
        <label htmlFor="register-password" className="block font-semibold text-ink">Password</label>
        <PasswordInput
          id="register-password" required value={password} onChange={(e) => setPassword(e.target.value)}
          aria-invalid={Boolean(fieldErrors.password)} aria-describedby={fieldErrors.password ? 'register-password-error' : undefined}
        />
        {fieldErrors.password && <p id="register-password-error" className="mt-1 text-wrong">{fieldErrors.password[0]}</p>}
      </div>

      <div>
        <label htmlFor="register-password-confirmation" className="block font-semibold text-ink">Confirm password</label>
        <PasswordInput
          id="register-password-confirmation" required value={passwordConfirmation} onChange={(e) => setPasswordConfirmation(e.target.value)}
          aria-invalid={Boolean(fieldErrors.password_confirmation)} aria-describedby={fieldErrors.password_confirmation ? 'register-password-confirmation-error' : undefined}
        />
        {fieldErrors.password_confirmation && <p id="register-password-confirmation-error" className="mt-1 text-wrong">{fieldErrors.password_confirmation[0]}</p>}
      </div>

      {error && <p className="text-wrong" role="alert">{error}</p>}

      <button
        type="submit"
        disabled={isSubmitting}
        className="w-full min-h-12 rounded-xl bg-aegean font-semibold text-white hover:bg-aegean-hover disabled:cursor-not-allowed disabled:opacity-60"
      >
        {isSubmitting ? 'Creating account…' : 'Create account'}
      </button>
    </form>
  )
}