import { http } from './http'

export async function getCategories(signal) {
  const response = await http('/api/categories', { signal })
  // Υποστηρίζουμε λίστα ή απάντηση Laravel με τη λίστα στο πεδίο data.
  const items = Array.isArray(response) ? response : response?.data
  if (!Array.isArray(items)) throw new Error('Invalid categories response')
  return items
}
