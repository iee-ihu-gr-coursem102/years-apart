import { DoorOpen } from 'lucide-react'
import { Link, useParams } from 'react-router'
import ArtifactCard from '../components/game/ArtifactCard.jsx'
import ArtifactSkeleton from '../components/game/ArtifactSkeleton.jsx'
import ScoreBoard from '../components/game/ScoreBoard.jsx'
import GameError from '../components/game/GameError.jsx'
import { useGameSession } from '../hooks/useGameSession.js'

const buttonClass =
    'col-span-2 mt-4 flex min-h-14 items-center justify-self-end rounded-2xl border-2 border-ink bg-ochre px-8 text-xl font-bold text-ink shadow-hard transition duration-150 enabled:cursor-pointer enabled:hover:bg-ochre-hover enabled:hover:text-white enabled:active:translate-x-1 enabled:active:translate-y-1 enabled:active:shadow-none disabled:invisible disabled:opacity-0 motion-reduce:transition-none lg:col-span-1 lg:col-start-1 lg:row-start-3'

export default function GamePage({ mode }) {
  const { slug } = useParams()
  const isMember = mode === 'member'
  const backTo = isMember ? '/categories' : '/'
  const storageKey = isMember ? `years-apart:game:member:${slug}` : 'years-apart:game:quick'
  const { state, answer, next, retry } = useGameSession(storageKey, isMember ? slug : null)
  const { status, round, maxRounds, score, pair, selectedId, result, history, error } = state

  const isLoading = status === 'idle' || status === 'loading' || status === 'advancing'
  const isRevealed = status === 'revealed'
  const isFinished = status === 'completed' || status === 'error'

  return (
    <section className="mx-auto grid w-full max-w-[70rem] content-center lg:min-h-[calc(100dvh-18rem)] grid-cols-[auto_minmax(0,1fr)] gap-x-6 text-ink lg:grid-cols-[minmax(0,1fr)_12rem]">
      <Link
        to={backTo}
        className="inline-flex min-h-12 items-center gap-2 self-center justify-self-start font-bold text-slatebody underline underline-offset-4 hover:text-ink lg:col-span-1 lg:col-start-1 lg:row-start-3 lg:mt-4"
      >
        <DoorOpen aria-hidden="true" className="size-5" />
        Exit
      </Link>

      <div className="lg:col-start-2 lg:row-start-2 lg:mt-4">
        <ScoreBoard
          round={round}
          maxRounds={maxRounds}
          score={score}
          category={slug === 'all' ? 'All Categories' : slug}
          history={history}
          showDots={isMember}
        />
      </div>

      {status === 'error' && (
        <div className="col-span-2 lg:col-span-1 lg:col-start-1 lg:row-start-2">
          <GameError
            error={error}
            onRetry={retry}
            backTo={backTo}
            backLabel={isMember ? 'Back to categories' : 'Back to home'}
          />
        </div>
      )}

      {status === 'completed' && (
        <div className="col-span-2 mt-8 text-center lg:col-span-1 lg:col-start-1 lg:row-start-2">
          <h1 className="text-3xl font-bold">Game complete!</h1>
          <p className="mt-3 text-xl">Final score: {score}</p>
        </div>
      )}

      {!isFinished && (
        <>
          <h1 className="col-span-2 mt-3 text-center text-2xl font-bold lg:col-span-1 lg:col-start-1 lg:row-start-1 lg:mt-0">
            Which of these two artifacts was created earlier?
          </h1>

          <p aria-live="polite" className="sr-only">
            {isRevealed && (result.is_correct ? 'Correct!' : 'Wrong!')}
          </p>

          <div aria-busy={isLoading} className="col-span-2 mt-4 grid gap-6 md:grid-cols-2 lg:col-span-1 lg:col-start-1 lg:row-start-2">
            {isLoading ? (
              <>
                <ArtifactSkeleton />
                <ArtifactSkeleton />
              </>
            ) : (
              pair.map((artifact) => (
                <ArtifactCard
                  key={artifact.id}
                  artifact={artifact}
                  details={isRevealed ? result.revealed_artifacts.find((item) => item.id === artifact.id) : null}
                  onSelect={answer}
                  disabled={status !== 'question'}
                  isSelected={selectedId === artifact.id}
                  isOlder={isRevealed && artifact.id === result.correct_artifact_id}
                />
              ))
            )}
          </div>

          <button type="button" onClick={next} disabled={!isRevealed} className={buttonClass}>
            {round === maxRounds ? 'View Final Score →' : 'Next Round →'}
          </button>
        </>
      )}
    </section>
  )
}