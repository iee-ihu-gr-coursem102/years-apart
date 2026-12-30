import { ThumbsUp, X } from 'lucide-react'

export default function ResultStamp({ isCorrect }) {
  const Icon = isCorrect ? ThumbsUp : X
  const colorClass = isCorrect ? 'bg-correct ring-correct' : 'bg-wrong ring-wrong'

  return (
    <p className={`flex -rotate-12 items-center gap-2 rounded-xl border-4 border-white px-4 py-2 text-3xl font-black tracking-wider text-white shadow-lg ring-4 ${colorClass}`}>
      <Icon aria-hidden="true" className="size-8" strokeWidth={isCorrect ? 2.5 : 4} />
      {isCorrect ? 'CORRECT' : 'WRONG'}
    </p>
  )
}