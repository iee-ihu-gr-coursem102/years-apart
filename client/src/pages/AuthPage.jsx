import { useState } from 'react'
import LoginForm from '../components/auth/LoginForm.jsx'
import RegisterForm from '../components/auth/RegisterForm.jsx'

export default function AuthPage() {
  const [tab, setTab] = useState('login')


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
      </div>



    </div>
  )
}