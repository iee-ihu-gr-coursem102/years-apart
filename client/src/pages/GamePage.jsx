import { DoorOpen } from 'lucide-react'
import { Link, useParams } from 'react-router'
import ArtifactCard from '../components/game/ArtifactCard.jsx'
import ArtifactSkeleton from '../components/game/ArtifactSkeleton.jsx'
import ScoreBoard from '../components/game/ScoreBoard.jsx'
import GameError from '../components/game/GameError.jsx'
import GameSummary from '../components/game/GameSummary.jsx'
import LoadingIndicator from '../components/common/LoadingIndicator.jsx'
import { useAuth } from '../hooks/useAuth.js'
import { useCategory } from '../hooks/useCategory.js'
import { useGameSession } from '../hooks/useGameSession.js'

const buttonClass =
  'col-span-2 mt-4 flex min-h-14 items-center justify-self-end rounded-2xl border-2 border-ink bg-ochre px-8 text-xl font-bold text-ink shadow-hard transition duration-150 enabled:cursor-pointer enabled:hover:bg-ochre-hover enabled:hover:text-white enabled:active:translate-x-1 enabled:active:translate-y-1 enabled:active:shadow-none disabled:invisible disabled:opacity-0 motion-reduce:transition-none lg:col-span-1 lg:col-start-1 lg:row-start-3'

function getStorageKey(slug, isMember, isLoggedIn) {
  if (isMember) return `years-apart:game:member:${slug}`
  // The server saves only games that a logged-in player started, so guests and members keep separate Quick Play games
  return isLoggedIn ? 'years-apart:game:quick:member' : 'years-apart:game:quick'
}

export default function GamePage({ mode }) {
  const { slug } = useParams()
  const { isAuthenticated, isLoading } = useAuth()

  // The game must know who the player is before it starts
  if (isLoading) return <LoadingIndicator />
  return <Game key={`${slug}-${isAuthenticated}`} slug={slug} isMember={mode === 'member'} isLoggedIn={isAuthenticated} />
}

// isMember: a game from /play/:slug. isLoggedIn: the player has an account, also in Quick Play
function Game({ slug, isMember, isLoggedIn }) {
  const backTo = isMember ? '/categories' : '/'
  const storageKey = getStorageKey(slug, isMember, isLoggedIn)
  const { state, answer, next, start, retry } = useGameSession(storageKey, isMember ? slug : null)
  const { status, round, maxRounds, score, correct, pair, selectedId, result, history, error } = state
  const category = useCategory(isMember ? slug : 'all')

  const isLoading = status === 'idle' || status === 'loading' || status === 'advancing'
  const isRevealed = status === 'revealed'
  const isError = status === 'error'

  if (status === 'completed') {
    return (
      <GameSummary
        isMember={isLoggedIn}
        category={category}
        history={history}
        score={score}
        correctCount={correct}
        maxRounds={maxRounds}
        onPlayAgain={start}
      />
    )
  }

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
          category={isMember ? category.name : null}
          history={history}
          showDots={isMember}
        />
      </div>

      {isError && (
        <div className="col-span-2 lg:col-span-1 lg:col-start-1 lg:row-start-2">
          <GameError
            error={error}
            onRetry={retry}
            backTo={backTo}
            backLabel={isMember ? 'Back to categories' : 'Back to home'}
          />
        </div>
      )}

      {!isError && (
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