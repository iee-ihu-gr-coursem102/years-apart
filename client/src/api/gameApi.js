import { http } from './http.js'

// Guests must not send a category, members must send one
export async function startGame(category) {
  const body = category ? { category_slug: category } : {}
  const { data } = await http('/api/games', { method: 'POST', body })
  return data
}

export async function getGame(token) {
  const { data } = await http(`/api/games/${token}`)
  return data
}

export async function submitAnswer(token, artifactId) {
  const { data } = await http(`/api/games/${token}/answer`, {
    method: 'POST',
    body: { artifact_id: artifactId },
  })
  return data
}

export async function nextRound(token) {
  const { data } = await http(`/api/games/${token}/next`, { method: 'POST' })
  return data
}