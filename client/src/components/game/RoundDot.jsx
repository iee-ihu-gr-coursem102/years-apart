export default function RoundDot({ number, isCorrect }) {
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