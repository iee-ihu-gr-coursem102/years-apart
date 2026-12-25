import { formatYear } from '../../utils/formatYear.js'

const questionMarkClass =
  'font-bold text-ink transition-colors duration-200 group-hover:text-purple-600 motion-reduce:transition-none'

function Row({ label, value, isRevealed, className = '' }) {
  return (
    <div className="flex items-center gap-3 border-t border-ink/20 py-1">
      <dt className="w-24 shrink-0 font-bold">{label}</dt>
      <dd
        key={isRevealed ? 'value' : 'placeholder'}
        className={`flex min-w-0 flex-1 transition-opacity duration-300 starting:opacity-0 motion-reduce:transition-none ${className}`}
      >
        {isRevealed ? <span className="my-auto">{value}</span> : <span className={`my-auto text-xl leading-6 ${questionMarkClass}`}>?</span>}
      </dd>
    </div>
  )
}

export default function ArtifactReveal({ details }) {
  const isRevealed = Boolean(details)

  return (
    <div className="mt-1">
      <div className="relative">
        <dl>
          <Row label="Year" value={isRevealed && formatYear(details.year)} isRevealed={isRevealed} />
          {details?.material && <Row label="Material" value={details.material} isRevealed={isRevealed} />}
          <Row label="Description" value={details?.description ?? 'Not available'} isRevealed={isRevealed} className="min-h-18 md:h-18 md:overflow-y-auto" />
          <Row label="Museum" value={details?.data_provider ?? 'Not available'} isRevealed={isRevealed} className="min-h-12 md:h-12 md:overflow-y-auto" />
        </dl>
        {!isRevealed && (
          <span
            aria-hidden="true"
            className={`pointer-events-none absolute inset-0 flex items-center justify-center pl-24 text-9xl md:pl-0 ${questionMarkClass}`}
          >
            ?
          </span>
        )}
      </div>
      <div className="flex min-h-12 flex-wrap gap-x-6">
        {isRevealed && (
          <>
            <a href={details.source_url} target="_blank" rel="noopener noreferrer" className="inline-flex min-h-12 items-center underline">View on Europeana</a>
            <a href={details.rights_url} target="_blank" rel="noopener noreferrer" className="inline-flex min-h-12 items-center underline">License</a>
          </>
        )}
      </div>
    </div>
  )
}