function RoundDot({ number, isCorrect }) {
  let label = 'not played yet'
  let symbol = ''
  let colorClass = 'border-slatebody/50'
  if (isCorrect === true) {
    label = 'correct'
    symbol = '✓'
    colorClass = 'border-correct bg-correct text-white'
  } else if (isCorrect === false) {
    label = 'wrong'
    symbol = '✕'
    colorClass = 'border-wrong bg-wrong text-white'
  }

  return (
    <li className={`flex size-4.5 items-center justify-center rounded-full border-2 text-[11px] leading-none font-bold ${colorClass}`}>
      <span aria-hidden="true">{symbol}</span>
      <span className="sr-only">Round {number}: {label}</span>
    </li>
  )
}

export default function ScoreBoard({ round, maxRounds, score, category, history, showDots }) {
  const rounds = Array.from({ length: maxRounds }, (_, index) => index + 1)

  return (
    <div className="flex h-full flex-wrap items-center justify-center gap-x-6 gap-y-2 rounded-2xl border-2 border-ink bg-white px-4 py-2 text-center font-bold shadow-hard lg:flex-col lg:flex-nowrap lg:gap-6">
      {category && (
        <p className="max-w-full wrap-break-word">
          <span className="block text-slatebody">Category</span>
                    <span className="block text-xl capitalize">{category}</span>
        </p>
      )}
      <p>
        <span className="block text-slatebody">Round</span>
        <span className="block text-xl lg:text-4xl">{round} / {maxRounds}</span>
      </p>
      <p>
        <span className="block text-slatebody">Score</span>
        <span className="block text-xl lg:text-4xl">{score}</span>
      </p>
      {showDots && (
        <ol className="grid grid-cols-5 gap-1.75">
          {rounds.map((number) => (
            <RoundDot key={number} number={number} isCorrect={history[number]} />
          ))}
        </ol>
      )}
    </div>
  )
}