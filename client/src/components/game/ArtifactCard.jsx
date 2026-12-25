import { useState } from 'react'
import ArtifactReveal from './ArtifactReveal.jsx'
import ResultStamp from './ResultStamp.jsx'

export default function ArtifactCard({ artifact, details, onSelect, disabled, isSelected, isOlder }) {
  const [hasImageError, setHasImageError] = useState(false)

  let stateClass = 'border-ink'
  if (isOlder) {
    stateClass = 'border-correct ring-2 ring-correct shadow-green-300'
  } else if (isSelected && details) {
    stateClass = 'border-wrong ring-2 ring-wrong shadow-red-300'
  } else if (isSelected) {
    stateClass = 'translate-x-1 translate-y-1 border-purple-800 ring-4 ring-purple-800 shadow-none'
  } else if (!disabled) {
    stateClass = 'border-ink hover:border-purple-600 hover:ring-2 hover:ring-purple-600 hover:shadow-purple-600 active:translate-x-1 active:translate-y-1 active:shadow-none'
  }

  return (
    <div className={`group relative rounded-2xl border-2 bg-white p-3 text-ink shadow-hard transition duration-150 motion-reduce:transition-none ${stateClass}`}>
      {isOlder && (
        <p className="absolute top-0 right-0 z-10 rounded-tr-[14px] rounded-bl-2xl bg-correct px-4 py-1 font-ancient text-3xl text-white">
          OLDER
        </p>
      )}
      <button
        type="button"
        disabled={disabled}
        onClick={() => onSelect(artifact.id)}
        className="flex w-full flex-col gap-2 rounded-xl enabled:cursor-pointer enabled:after:absolute enabled:after:inset-0 enabled:after:z-10"
      >
        <img
          src={hasImageError ? '/fallback-artifact.svg' : artifact.image_url}
          alt={hasImageError ? 'Image not available' : ''}
          onError={() => setHasImageError(true)}
          className="aspect-[4/3] w-full rounded-xl border-2 border-ink bg-papyrus object-contain md:mx-auto md:w-[min(100%,calc((100dvh-35.25rem)*4/3))] md:min-w-40"
        />
        <span className="relative z-20 flex w-full overflow-y-auto text-center text-lg leading-6 font-bold md:h-18">
          <span className="m-auto">{artifact.title}</span>
        </span>
      </button>
      {isSelected && details && (
        <div className="relative z-30 h-0">
          <div className="pointer-events-none absolute inset-x-0 bottom-6 flex justify-center pl-14 transition duration-200 md:pl-28 starting:scale-150 starting:opacity-0 motion-reduce:transition-none">
            <ResultStamp isCorrect={isOlder} />
          </div>
        </div>
      )}
      <ArtifactReveal details={details} />
    </div>
  )
}