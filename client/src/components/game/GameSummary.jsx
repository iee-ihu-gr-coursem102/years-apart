import { useEffect, useRef, useState } from 'react'
import { ArrowRight, CircleCheck, House, LayoutDashboard, LayoutGrid, RotateCcw, Share2, Trophy, UserPlus } from 'lucide-react'
import { Link } from 'react-router'
import Toast from '../common/Toast.jsx'
import { shareScore } from '../../utils/shareScore.js'
import RoundDot from './RoundDot.jsx'

const buttonClass =
  'flex min-h-14 w-full cursor-pointer items-center justify-center gap-2 rounded-2xl border-2 border-ink px-6 text-lg font-bold text-ink shadow-hard transition duration-150 hover:bg-ochre-hover hover:text-white active:translate-x-1 active:translate-y-1 active:shadow-none focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-aegean motion-reduce:transition-none'

function getTier(accuracy) {
  if (accuracy >= 80) return { title: 'Master Historian', message: 'Outstanding! You really know your history.' }
  if (accuracy >= 50) return { title: 'Museum Curator', message: 'Great eye! You are getting close to the top.' }
  return { title: 'Cultural Explorer', message: 'Every explorer starts somewhere. Try again!' }
}

function Stat({ label, value, total, icon }) {
  return (
    <div className="flex flex-col-reverse px-1 py-4 sm:py-5">
      <dt className="flex items-center justify-center gap-1.5 text-sm font-semibold text-slatebody sm:text-base">{icon}{label}</dt>
      <dd className="whitespace-nowrap text-xl font-bold sm:text-4xl">
        {value}
        {total && <span className="text-sm text-slatebody sm:text-xl"> / {total}</span>}
      </dd>
    </div>
  )
}

export default function GameSummary({ isMember, category, history, score, correctCount, maxRounds, onPlayAgain }) {
  const [toastMessage, setToastMessage] = useState('')
  const titleRef = useRef(null)
  const accuracy = Math.round((correctCount / maxRounds) * 100)
  const tier = getTier(accuracy)

  // The button the player pressed is gone, so the focus moves to the new title and screen readers announce it
  useEffect(() => {
    titleRef.current.focus()
  }, [])

  async function handleShare() {
    setToastMessage(await shareScore({ score, correctCount, maxRounds }))
  }

  return (
    <section className="mx-auto w-full max-w-3xl text-center text-ink">
      <h1 ref={titleRef} tabIndex={-1} className="text-3xl font-bold outline-none md:text-4xl">Game complete!</h1>
      <p className="mt-4">
        <span className="inline-block -rotate-1 rounded-xl bg-ochre-hover px-4 py-1 font-heading text-2xl font-bold text-white">{tier.title}</span>
      </p>
      <p className="mt-3 text-lg text-slatebody">{tier.message}</p>

      <div className="mt-5 rounded-2xl border-2 border-ink bg-white shadow-hard">
        <dl className="grid grid-cols-3 divide-x-2 divide-ink/10">
          <Stat label="Points" value={score} total={maxRounds * 100} icon={isMember && <Trophy aria-hidden="true" className="size-4 text-ochre-hover sm:size-5" />} />
          <Stat label="Correct" value={correctCount} total={maxRounds} />
          <Stat label="Accuracy" value={`${accuracy}%`} />
        </dl>
        {isMember && (
          <ol aria-label="Your rounds" className="flex justify-center gap-2 border-t-2 border-ink/10 py-3 sm:gap-3">
            {Array.from({ length: maxRounds }, (_, index) => (
              <RoundDot key={index} number={index + 1} isCorrect={history[index + 1]} />
            ))}
          </ol>
        )}
        {isMember && (
          <div className="flex flex-col items-center justify-center gap-x-10 gap-y-2 border-t-2 border-ink/10 px-3 py-3 sm:flex-row">
            <p className="flex items-center gap-2 text-xl font-bold">
              <span className="sr-only">Category: </span>
              <span aria-hidden="true" className="text-3xl leading-none">{category.icon}</span>
              {category.name}
            </p>
            <p className="flex items-center gap-2 text-sm font-bold text-correct sm:text-base">
              <CircleCheck aria-hidden="true" className="size-5 shrink-0" />
              Saved to your stats and the leaderboard
            </p>
          </div>
        )}
      </div>

      {isMember ? (
        <>
          <div className="mt-8 grid gap-5 sm:grid-cols-2">
            <button type="button" onClick={onPlayAgain} className={`${buttonClass} bg-ochre`}>
              <RotateCcw aria-hidden="true" className="size-5" />Play Again
            </button>
            <button type="button" onClick={handleShare} className={`${buttonClass} bg-white`}>
              <Share2 aria-hidden="true" className="size-5" />Share Score
            </button>
            <Link to="/categories" className={`${buttonClass} bg-white`}>
              <LayoutGrid aria-hidden="true" className="size-5" />Choose Another Category
            </Link>
            <Link to="/dashboard" className={`${buttonClass} bg-white`}>
              <LayoutDashboard aria-hidden="true" className="size-5" />View Dashboard
            </Link>
          </div>
          <Toast message={toastMessage} onClose={() => setToastMessage('')} />
        </>
      ) : (
        <>
          <p className="mt-6 font-bold">Quick Play scores are not saved to the leaderboard.</p>
          <p className="mx-auto mt-1 max-w-2xl text-slatebody">
            With a free account you can choose categories, save your games, get your own dashboard and compete on the global leaderboard.
          </p>
          <div className="mt-5 grid gap-5 sm:grid-cols-2">
            <Link to="/auth?tab=register" className={`${buttonClass} bg-ochre sm:col-span-2`}>
              <UserPlus aria-hidden="true" className="size-5" />Create Free Account<ArrowRight aria-hidden="true" className="size-5" />
            </Link>
            <button type="button" onClick={onPlayAgain} className={`${buttonClass} bg-white`}>
              <RotateCcw aria-hidden="true" className="size-5" />Play Again
            </button>
            <Link to="/" className={`${buttonClass} bg-white`}>
              <House aria-hidden="true" className="size-5" />Back to Home
            </Link>
          </div>
        </>
      )}
    </section>
  )
}