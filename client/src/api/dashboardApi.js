import { http } from './http'

// Όλα τα δεδομένα του dashboard έρχονται από μία κλήση.
export async function getDashboard(signal) {
  const response = await http('/api/dashboard', { signal })
  // Το Laravel μπορεί να επιστρέψει το αντικείμενο μέσα στο data.
  const data = response?.data ?? response
  if (!data?.stats || !Array.isArray(data.recent_games) || !Array.isArray(data.leaderboard)) {
    throw new Error('Invalid dashboard response')
  }
  // Τα KPI βρίσκονται στο stats, ενώ οι λίστες είναι δίπλα του.
  return { ...data.stats, recent_games: data.recent_games, leaderboard: data.leaderboard }
}
