import { Link } from 'react-router'

function getMessage(status) {
  switch (status) {
    case 403:
    case 404:
      return { title: 'Game expired', text: 'This game is no longer available.', button: 'Start a New Game' }
    case 409:
    case 422:
      return { title: 'Game not available', text: 'This game cannot be played right now.', button: 'Try Again' }
    case 429:
      return { title: 'Too many requests', text: 'Please wait a minute and try again.', button: 'Try Again' }
    default:
      return { title: 'Something went wrong', text: 'Check your connection and try again.', button: 'Try Again' }
  }
}

export default function GameError({ error, onRetry, backTo, backLabel }) {
  const { title, text, button } = getMessage(error?.status)

  return (
    <div role="alert" className="mt-8 text-center">
      <h1 className="text-3xl font-bold">{title}</h1>
      <p className="mt-3">{text}</p>
      <button
        type="button"
        onClick={onRetry}
                className="mx-auto mt-8 flex min-h-14 cursor-pointer items-center rounded-2xl border-2 border-ink bg-ochre px-8 text-xl font-bold text-ink shadow-hard transition duration-150 hover:bg-ochre-hover hover:text-white active:translate-x-1 active:translate-y-1 active:shadow-none motion-reduce:transition-none"
      >
        {button}
      </button>
      <Link to={backTo} className="mt-4 inline-flex min-h-12 items-center underline">
        {backLabel}
      </Link>
    </div>
  )
}