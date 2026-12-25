// Returns the message for the Toast, or an empty string when no Toast is needed
export async function shareScore({ score, correctCount, maxRounds }) {
  const url = window.location.origin
  const text = `I scored ${score}/${maxRounds * 100} (${correctCount}/${maxRounds}) in Years Apart! Can you beat my score?`

  try {
    if (navigator.share) {
      await navigator.share({ text, url })
      return ''
    }
    await navigator.clipboard.writeText(`${text} ${url}`)
    return 'Score copied to clipboard!'
  } catch (error) {
    if (error.name === 'AbortError') return ''
    return 'Sorry, we could not share your score. Please try again.'
  }
}