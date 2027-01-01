import { useEffect, useReducer, useRef } from 'react'
import { getGame, nextRound, startGame, submitAnswer } from '../api/gameApi.js'
import { gameReducer, initialState } from './gameReducer.js'

export function useGameSession(storageKey, category) {
  const [state, dispatch] = useReducer(gameReducer, initialState)
  const hasStarted = useRef(false)
  const historyKey = `${storageKey}:history`

  function clearSavedGame() {
    sessionStorage.removeItem(storageKey)
    sessionStorage.removeItem(historyKey)
  }

  function handleError(error) {
    if (error.status === 403 || error.status === 404) clearSavedGame()
    dispatch({ type: 'request_failed', error })
  }

  async function start() {
    clearSavedGame()
    dispatch({ type: 'start_requested' })
    try {
      const game = await startGame(category)
      sessionStorage.setItem(storageKey, game.session_token)
      dispatch({ type: 'game_loaded', game })
    } catch (error) {
      handleError(error)
    }
  }

  async function resume(token) {
    dispatch({ type: 'start_requested' })
    try {
      let game = await getGame(token)
      // τελευταία απάντηση κάνει save το παιχνίδι
      if (game.status === 'completed') game = await submitAnswer(token, game.chosen_artifact_id)
      const history = JSON.parse(sessionStorage.getItem(historyKey) ?? '{}')
      if (game.answered) history[game.round] = game.is_correct
      dispatch({ type: 'game_loaded', game, history })
    } catch (error) {
      handleError(error)
    }
  }

  async function answer(artifactId) {
    if (state.status !== 'question') return
    dispatch({ type: 'answer_requested', artifactId })
    try {
      const game = await submitAnswer(state.token, artifactId)
      const history = { ...state.history, [game.round]: game.is_correct }
      sessionStorage.setItem(historyKey, JSON.stringify(history))
      dispatch({ type: 'game_loaded', game, history })
      game.next_image_urls.forEach((url) => {
        new Image().src = url
      })
    } catch (error) {
      handleError(error)
    }
  }

  async function next() {
    if (state.status !== 'revealed') return
    if (state.round === state.maxRounds) {
      clearSavedGame()
      dispatch({ type: 'game_finished' })
      return
    }
    dispatch({ type: 'next_requested' })
    try {
      const game = await nextRound(state.token)
      dispatch({ type: 'game_loaded', game })
    } catch (error) {
      handleError(error)
    }
  }

  function load() {
    const savedToken = sessionStorage.getItem(storageKey)
    if (savedToken) {
      resume(savedToken)
    } else {
      start()
    }
  }

  useEffect(() => {
    if (hasStarted.current) return
    hasStarted.current = true
    load()
  })

    return { state, answer, next, start, retry: load }
}