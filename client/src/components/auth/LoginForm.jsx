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

  async function handleLogin(e) {
    e.preventDefault()
    if (isSubmitting) return

    setIsSubmitting(true)
    setError('')

    try {
      await login({ email, password })
      navigate('/categories')
    } catch (err) {
      if (err.status === 429) {
        setError('Too many attempts. Please wait a minute and try again.')
      } else {
        setError(err.errors?.email?.[0] ?? 'Something went wrong. Please try again.')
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
        <input id="login-email" type="email" required value={email} onChange={(e) => setEmail(e.target.value)} className="mt-1 w-full min-h-12 rounded-xl border border-slatebody/30 px-4" />
      </div>

      <div>
        <label htmlFor="login-password" className="block font-semibold text-ink">Password</label>
        <PasswordInput id="login-password" required value={password} onChange={(e) => setPassword(e.target.value)} />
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