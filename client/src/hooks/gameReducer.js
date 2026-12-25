export const initialState = {
  status: 'idle',
  token: null,
  round: 1,
  maxRounds: 10,
  score: 0,
  correct: 0,
  pair: [],
  selectedId: null,
  result: null,
  history: {},
  error: null,
}

export function gameReducer(state, action) {
  switch (action.type) {
    case 'start_requested':
      return { ...initialState, status: 'loading' }

    case 'game_loaded':
      return {
        ...initialState,
        status: action.game.answered ? 'revealed' : 'question',
        token: action.game.session_token,
        round: action.game.round,
        maxRounds: action.game.total_rounds,
        score: action.game.score,
        correct: action.game.correct,
        pair: action.game.current_pair,
        selectedId: action.game.chosen_artifact_id ?? null,
        result: action.game.answered ? action.game : null,
        history: action.history ?? state.history,
      }

    case 'answer_requested':
      return { ...state, status: 'submitting', selectedId: action.artifactId }

    case 'next_requested':
      return { ...state, status: 'advancing' }

    case 'game_finished':
      return { ...state, status: 'completed' }

    case 'request_failed':
      return { ...state, status: 'error', error: action.error }

    default:
      throw new Error(`Unknown action: ${action.type}`)
  }
}