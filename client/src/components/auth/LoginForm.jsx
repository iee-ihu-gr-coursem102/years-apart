import { useState } from 'react'
import { useNavigate } from 'react-router'
import { useAuth } from '../../hooks/useAuth.js'
import PasswordInput from './PasswordInput.jsx'

export default function LoginForm() {
  const { login } = useAuth()
  const navigate = useNavigate()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)
  const [error, setError] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})

  async function handleLogin(e) {
    e.preventDefault()
    if (isSubmitting) return

    setIsSubmitting(true)
    setError('')
    setFieldErrors({})

    try {
      await login({ email, password })
      navigate('/categories')
    } catch (err) {
      if (err.status === 422) {
        setFieldErrors(err.errors)
      } else if (err.status !== 429) {
        // 429 already shows a toast from App.jsx
        setError(err.message)
      }
      setPassword('')
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <form onSubmit={handleLogin} className="mx-auto mt-8 max-w-sm space-y-4 rounded-2xl border-2 border-ink bg-white p-6 text-left shadow-hard-soft">
      <div>
        <label htmlFor="login-email" className="block font-semibold text-ink">Email</label>
        <input
          id="login-email" type="email" required value={email} onChange={(e) => setEmail(e.target.value)}
          aria-invalid={Boolean(fieldErrors.email)} aria-describedby={fieldErrors.email ? 'login-email-error' : undefined}
          className="mt-1 w-full min-h-12 rounded-xl border border-slatebody/30 px-4"
        />
        {fieldErrors.email && <p id="login-email-error" className="mt-1 text-wrong">{fieldErrors.email[0]}</p>}
      </div>

      <div>
        <label htmlFor="login-password" className="block font-semibold text-ink">Password</label>
        <PasswordInput
          id="login-password" required value={password} onChange={(e) => setPassword(e.target.value)}
          aria-invalid={Boolean(fieldErrors.password)} aria-describedby={fieldErrors.password ? 'login-password-error' : undefined}
        />
        {fieldErrors.password && <p id="login-password-error" className="mt-1 text-wrong">{fieldErrors.password[0]}</p>}
      </div>

      {error && <p className="text-wrong" role="alert">{error}</p>}

      <button
        type="submit"
        disabled={isSubmitting}
        className="w-full min-h-12 rounded-xl bg-aegean font-semibold text-white hover:bg-aegean-hover disabled:cursor-not-allowed disabled:opacity-60"
      >
        {isSubmitting ? 'Logging in…' : 'Log in'}
      </button>
    </form>
  )
}