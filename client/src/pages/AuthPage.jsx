import { useState } from 'react'
import { useSearchParams } from 'react-router'
import LoginForm from '../components/auth/LoginForm.jsx'
import RegisterForm from '../components/auth/RegisterForm.jsx'

// The backend sends the player back to /auth?error=<code> when GitHub sign-in fails
const githubErrors = {
  github_cancelled: 'GitHub sign-in failed. Try again or use your email.',
  github_failed: 'GitHub sign-in failed. Try again or use your email.',
  github_unavailable: 'GitHub sign-in is not available right now. Please use your email.',
  github_email_unverified: 'Your GitHub email is not verified. Verify it on GitHub and try again.',
  github_account_conflict: 'This email is already linked to a different GitHub account.',
}

export default function AuthPage() {
  const [searchParams] = useSearchParams()
  const [tab, setTab] = useState(searchParams.get('tab') === 'register' ? 'register' : 'login')
  const errorCode = searchParams.get('error')
  const githubError = errorCode ? (githubErrors[errorCode] ?? githubErrors.github_failed) : null

  return (
    <div className="bg-papyrus px-6 py-16 text-center md:pt-2">
      <h1 className="sr-only">Sign in or Register</h1>

      <div className="inline-flex gap-1 rounded-2xl border-2 border-ink bg-white p-1 shadow-hard-soft">
        <button
          onClick={() => setTab('login')}
          aria-pressed={tab === 'login'}
          className={tab === 'login'
            ? 'min-h-12 rounded-xl bg-ink px-6 font-semibold text-white'
            : 'min-h-12 rounded-xl px-6 font-semibold text-slatebody hover:bg-papyrus'}
        >
          Log in
        </button>
        <button
          onClick={() => setTab('register')}
          aria-pressed={tab === 'register'}
          className={tab === 'register'
            ? 'min-h-12 rounded-xl bg-ink px-6 font-semibold text-white'
            : 'min-h-12 rounded-xl px-6 font-semibold text-slatebody hover:bg-papyrus'}
        >
          Register
        </button>
      </div>

      {tab === 'login' ? <LoginForm /> : <RegisterForm />}

      <div className="mx-auto mt-6 max-w-sm">
        <p className="text-slatebody">or</p>
        <a
          href="/auth/github/redirect"
          className="mt-4 flex min-h-14 w-full items-center justify-center gap-3 rounded-xl border-2 border-ink bg-ink text-lg font-bold text-white shadow-hard-soft transition duration-150 hover:bg-aegean active:translate-x-1 active:translate-y-1 active:shadow-none motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aegean"
        >
          <img src="/images/GitHub_Invertocat_White.png" alt="" className="size-6" />
          Continue with GitHub
        </a>
        {githubError && <p role="alert" className="mt-4 font-semibold text-wrong">{githubError}</p>}
      </div>
    </div>
  )
}