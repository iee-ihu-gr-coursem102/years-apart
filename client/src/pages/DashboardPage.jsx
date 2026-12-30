import { useEffect, useState } from 'react'
import { Link } from 'react-router'
import { getDashboard } from '../api/dashboardApi'
import Button from '../components/common/Button'

// Κοινή εμφάνιση για τις κάρτες και τις ενότητες του dashboard.
const panel = 'rounded-2xl border border-ochre/20 bg-white/80 p-5 shadow-sm sm:p-6'
const numberFormat = new Intl.NumberFormat('en', { maximumFractionDigits: 1 })
const dateFormat = new Intl.DateTimeFormat('en', { month: 'short', day: 'numeric', year: 'numeric', timeZone: 'UTC' })

// Μορφοποιούμε τους αριθμούς για την αγγλική διεπαφή.
function number(value) {
  return numberFormat.format(Number(value) || 0)
}

// Οι μπάρες περιορίζονται στο 0–100 ώστε να μην ξεφεύγουν από το πλαίσιο.
function percent(value) {
  return Math.min(100, Math.max(0, Number(value) || 0))
}

// Εμφανίζουμε την ημερομηνία σε σταθερή μορφή και καλύπτουμε μη έγκυρες τιμές.
function dateLabel(value) {
  const date = new Date(value)
  return value && !Number.isNaN(date.getTime()) ? dateFormat.format(date) : 'Date unavailable'
}

// Κάθε κάρτα δείχνει έναν τίτλο και μία συγκεντρωτική τιμή.
function KpiCard({ label, value, color }) {
  return (
    <div className={panel}>
      <p className="text-sm font-semibold text-slatebody">{label}</p>
      <p className={'mt-2 font-heading text-2xl font-bold sm:text-3xl ' + color}>{value}</p>
    </div>
  )
}

// Το πλάτος της πράσινης μπάρας δείχνει το συνολικό ποσοστό ακρίβειας.
function AccuracyBar({ accuracy }) {
  const value = percent(accuracy)
  return (
    <div className="mt-6 border-t border-ink/10 pt-5">
      <div className="mb-2 flex justify-between gap-3 text-sm font-semibold">
        <span>Overall Accuracy</span>
        <span className="text-correct">{number(value)}%</span>
      </div>
      <div role="progressbar" aria-label="Overall accuracy" aria-valuenow={value} aria-valuemin={0} aria-valuemax={100}
        className="h-3 overflow-hidden rounded-full bg-papyrus">
        <div className="h-full rounded-full bg-correct" style={{ width: value + '%' }} />
      </div>
    </div>
  )
}

// Δείχνουμε έως πέντε παιχνίδια και σύνδεσμο έναρξης όταν δεν υπάρχουν ακόμη.
function RecentGames({ games, accuracy }) {
  return (
    <section className={panel} aria-labelledby="recent-title">
      <h2 id="recent-title" className="font-heading text-xl font-bold">Last 5 Games</h2>
      {games.length === 0 ? (
        <div className="mt-4">
          <p className="text-slatebody">You have not played any games yet. Start your first game to see your progress here.</p>
          <Link to="/categories" className="mt-4 inline-flex min-h-12 items-center rounded-lg bg-ochre px-6 font-semibold text-ink hover:bg-ochre-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aegean">Start Game</Link>
        </div>
      ) : (
        <ul className="mt-4 space-y-4">
          {games.slice(0, 5).map((game) => {
            // Υπολογίζουμε το μέγιστο σκορ και το ποσοστό πλάτους της μπάρας.
            const maximum = Math.max(0, Number(game.total_rounds) * 100 || 0)
            const width = maximum ? percent(Number(game.score) / maximum * 100) : 0
            return (
              <li key={game.id}>
                <div className="flex flex-wrap justify-between gap-x-3 gap-y-1 text-sm">
                  <span className="font-semibold">{game.category?.name || 'All Categories'}</span>
                  <span className="font-semibold text-ochre-hover">{number(game.score)} / {number(maximum)}</span>
                </div>
                <p className="mt-1 text-xs text-slatebody">{dateLabel(game.completed_at)} · {game.correct_answers} / {game.total_rounds} correct</p>
                <div className="mt-2 h-3 overflow-hidden rounded-full bg-papyrus" aria-hidden="true">
                  <div className="h-full rounded-full bg-ochre" style={{ width: width + '%' }} />
                </div>
              </li>
            )
          })}
        </ul>
      )}
      <AccuracyBar accuracy={accuracy} />
    </section>
  )
}

// Ο πίνακας επισημαίνει τον συνδεδεμένο παίκτη με βάση το is_current_user.
function Leaderboard({ entries }) {
  return (
    <section className={panel} aria-labelledby="leaderboard-title">
      <h2 id="leaderboard-title" className="font-heading text-xl font-bold">Global Leaderboard</h2>
      {entries.length === 0 ? (
        <p className="mt-4 text-slatebody">No players have completed a game yet.</p>
      ) : (
        <div className="mt-4 overflow-x-auto focus-visible:outline-2 focus-visible:outline-aegean" tabIndex={0} aria-label="Scrollable leaderboard table">
          <table className="w-full min-w-[380px] text-left text-sm">
            <thead className="border-b border-ink/15 text-slatebody">
              <tr>
                {['Rank', 'Player', 'Points', 'Games', 'Accuracy'].map((label) => <th key={label} scope="col" className="py-3 pr-3 font-semibold">{label}</th>)}
              </tr>
            </thead>
            <tbody className="divide-y divide-ink/10">
              {entries.map((entry) => (
                <tr key={entry.user_id} className={entry.is_current_user ? 'bg-ochre/15 font-semibold text-ink' : 'text-slatebody'}>
                  <td className={'py-3 pr-3 ' + (entry.rank <= 3 ? 'font-bold text-ochre-hover' : '')}>#{entry.rank}</td>
                  <th scope="row" className="py-3 pr-3 font-medium">{entry.nickname}{entry.is_current_user ? ' (You)' : ''}</th>
                  <td className="py-3 pr-3">{number(entry.total_points)}</td>
                  <td className="py-3 pr-3">{number(entry.total_games)}</td>
                  <td className="py-3 pr-3">{number(percent(entry.accuracy))}%</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </section>
  )
}

// Προσωρινά πλαίσια που κρατούν τη θέση των στοιχείων κατά τη φόρτωση.
function DashboardSkeleton() {
  const pulse = ' animate-pulse motion-reduce:animate-none'

  return (
    <div role="status" aria-label="Loading dashboard" className="space-y-5">
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {Array.from({ length: 4 }, (_, i) => (
          <div key={i} className={panel + pulse}>
            <div className="h-5 w-3/4 rounded bg-ink/10" />
            <div className="mt-2 h-8 w-1/2 rounded bg-ink/10 sm:h-9" />
          </div>
        ))}
      </div>
      <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
        <div className={panel + pulse}>
          <div className="h-7 w-1/2 rounded bg-ink/10" />
          <div className="mt-4 space-y-4">
            {Array.from({ length: 5 }, (_, i) => (
              <div key={i}>
                <div className="h-5 w-2/3 rounded bg-ink/10" />
                <div className="mt-1 h-4 w-1/2 rounded bg-ink/10" />
                <div className="mt-2 h-3 rounded-full bg-ink/10" />
              </div>
            ))}
          </div>
          <div className="mt-6 border-t border-ink/10 pt-5">
            <div className="mb-2 h-5 w-1/2 rounded bg-ink/10" />
            <div className="h-3 rounded-full bg-ink/10" />
          </div>
        </div>
        <div className={panel + pulse}>
          <div className="h-7 w-1/2 rounded bg-ink/10" />
          <div className="mt-4 divide-y divide-ink/10">
            {Array.from({ length: 6 }, (_, i) => (
              <div key={i} className="py-3"><div className="h-5 rounded bg-ink/10" /></div>
            ))}
          </div>
        </div>
      </div>
    </div>
  )
}

export default function DashboardPage({ loadDashboard = getDashboard }) {
  const [data, setData] = useState(null)
  const [status, setStatus] = useState('loading')
  const [attempt, setAttempt] = useState(0)

  // Φορτώνουμε τα δεδομένα στην είσοδο και ακυρώνουμε την κλήση όταν φύγουμε.
  useEffect(() => {
    const controller = new AbortController()
    loadDashboard(controller.signal)
      .then((result) => {
        if (controller.signal.aborted) return
        setData(result)
        setStatus('success')
      })
      .catch(() => {
        if (!controller.signal.aborted) setStatus('error')
      })
    return () => controller.abort()
  }, [attempt, loadDashboard])

  // Η αλλαγή του attempt προκαλεί νέα προσπάθεια μέσω του useEffect.
  function retry() {
    setStatus('loading')
    setAttempt((previous) => previous + 1)
  }

  return (
    <section className="mx-auto max-w-[1100px] py-2" aria-labelledby="dashboard-title">
      <header className="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 id="dashboard-title" className="font-heading text-2xl font-bold text-ink sm:text-3xl">Member Dashboard</h1>
          <p className="mt-2 text-slatebody">Your stats, recent games, and global standings.</p>
        </div>
        <Link to="/categories" className="inline-flex min-h-12 items-center rounded-lg bg-ochre px-6 font-semibold text-ink hover:bg-ochre-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aegean">New Game</Link>
      </header>

      {/* Εμφανίζουμε διαφορετικό περιεχόμενο για φόρτωση, σφάλμα και επιτυχία. */}
      {status === 'loading' && <DashboardSkeleton />}
      {status === 'error' && (
        <div role="alert" className={panel}>
          <p className="text-slatebody">We could not load your dashboard. Please try again.</p>
          <Button className="mt-4" onClick={retry}>Try Again</Button>
        </div>
      )}
      {status === 'success' && data && (
        <div className="space-y-5">
          {/* Οι τέσσερις κάρτες προσαρμόζονται στο πλάτος της οθόνης. */}
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <KpiCard label="Total Games" value={number(data.total_games)} color="text-ink" />
            <KpiCard label="Total Points" value={number(data.total_points)} color="text-ochre-hover" />
            <KpiCard label="Global Accuracy" value={number(percent(data.accuracy)) + '%'} color="text-correct" />
            <KpiCard label="Leaderboard Rank" value={data.rank == null || data.rank === '-' ? '-' : '#' + data.rank} color="text-aegean" />
          </div>
          <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
            <RecentGames games={data.recent_games ?? []} accuracy={data.accuracy} />
            <Leaderboard entries={data.leaderboard ?? []} />
          </div>
        </div>
      )}
    </section>
  )
}