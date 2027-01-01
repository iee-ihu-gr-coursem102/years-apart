import { useState } from 'react'
import { useNavigate } from 'react-router'
import { useAuth } from '../../hooks/useAuth.js'
import { getRequiredErrors } from '../../utils/requiredErrors.js'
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

  function clearFieldError(name) {
    setFieldErrors((current) => ({ ...current, [name]: undefined }))
  }

  async function handleRegister(e) {
    e.preventDefault()
    if (isSubmitting) return

    const requiredErrors = getRequiredErrors({
      nickname: { label: 'Nickname', value: nickname },
      email: { label: 'Email', value: email },
      password: { label: 'Password', value: password },
      password_confirmation: { label: 'Confirm password', value: passwordConfirmation },
    })
    if (Object.keys(requiredErrors).length > 0) {
      setError('')
      setFieldErrors(requiredErrors)
      return
    }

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
      } else if (err.status !== 429) {
        // 429 already shows a toast from App.jsx
        setError(err.message)
      }
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <form noValidate onSubmit={handleRegister} className="mx-auto mt-8 max-w-sm space-y-4 rounded-2xl border-2 border-ink bg-white p-6 text-left shadow-hard-soft">
      <div>
        <label htmlFor="register-nickname" className="block font-semibold text-ink">Nickname <span aria-hidden="true" className="text-wrong">*</span></label>
        <input
          id="register-nickname" type="text" required value={nickname} onChange={(e) => { setNickname(e.target.value); clearFieldError('nickname') }}
          aria-invalid={Boolean(fieldErrors.nickname)} aria-describedby={fieldErrors.nickname ? 'register-nickname-error' : undefined}
          className="mt-1 w-full min-h-12 rounded-xl border border-slatebody/30 px-4 aria-invalid:border-2 aria-invalid:border-wrong"
        />
        {fieldErrors.nickname && <p id="register-nickname-error" role="alert" className="mt-1 text-wrong">{fieldErrors.nickname[0]}</p>}
      </div>

      <div>
        <label htmlFor="register-email" className="block font-semibold text-ink">Email <span aria-hidden="true" className="text-wrong">*</span></label>
        <input
          id="register-email" type="email" required value={email} onChange={(e) => { setEmail(e.target.value); clearFieldError('email') }}
          aria-invalid={Boolean(fieldErrors.email)} aria-describedby={fieldErrors.email ? 'register-email-error' : undefined}
          className="mt-1 w-full min-h-12 rounded-xl border border-slatebody/30 px-4 aria-invalid:border-2 aria-invalid:border-wrong"
        />
        {fieldErrors.email && <p id="register-email-error" role="alert" className="mt-1 text-wrong">{fieldErrors.email[0]}</p>}
      </div>

      <div>
        <label htmlFor="register-password" className="block font-semibold text-ink">Password <span aria-hidden="true" className="text-wrong">*</span></label>
        <PasswordInput
          id="register-password" required value={password} onChange={(e) => { setPassword(e.target.value); clearFieldError('password'); if (passwordConfirmation) clearFieldError('password_confirmation') }}
          aria-invalid={Boolean(fieldErrors.password)} aria-describedby={fieldErrors.password ? 'register-password-error' : undefined}
        />
        {fieldErrors.password && <p id="register-password-error" role="alert" className="mt-1 text-wrong">{fieldErrors.password[0]}</p>}
      </div>

      <div>
        <label htmlFor="register-password-confirmation" className="block font-semibold text-ink">Confirm password <span aria-hidden="true" className="text-wrong">*</span></label>
        <PasswordInput
          id="register-password-confirmation" required value={passwordConfirmation} onChange={(e) => { setPasswordConfirmation(e.target.value); clearFieldError('password_confirmation') }}
          aria-invalid={Boolean(fieldErrors.password_confirmation)} aria-describedby={fieldErrors.password_confirmation ? 'register-password-confirmation-error' : undefined}
        />
        {fieldErrors.password_confirmation && <p id="register-password-confirmation-error" role="alert" className="mt-1 text-wrong">{fieldErrors.password_confirmation[0]}</p>}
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