import { useEffect, useState } from 'react'

// Temporary SCRUM-32 smoke-test screen: confirms the Vite proxy reaches the
// Laravel API (and through it MySQL + Redis). Replaced by real routes later.
export default function App() {
  const [health, setHealth] = useState(null)
  const [error, setError] = useState(null)

  useEffect(() => {
    fetch('/api/health', { headers: { Accept: 'application/json' } })
      .then((res) => (res.ok ? res.json() : Promise.reject(new Error(`HTTP ${res.status}`))))
      .then(setHealth)
      .catch((err) => setError(err.message))
  }, [])

  return (
    <main className="min-h-screen bg-stone-100 text-stone-800 flex items-center justify-center p-6">
      <section className="w-full max-w-md rounded-2xl bg-white p-8 shadow">
        <h1 className="text-3xl font-bold">Years Apart</h1>
        <p className="mt-1 text-stone-500">Local development stack</p>

        {error && <p className="mt-6 text-red-700">API unreachable: {error}</p>}
        {!health && !error && <p className="mt-6 animate-pulse">Checking API…</p>}
        {health && (
          <dl className="mt-6 grid grid-cols-2 gap-y-2">
            {Object.entries(health).map(([key, value]) => (
              <div key={key} className="contents">
                <dt className="font-medium capitalize">{key}</dt>
                <dd className="text-right font-mono">{String(value)}</dd>
              </div>
            ))}
          </dl>
        )}
      </section>
    </main>
  )
}
