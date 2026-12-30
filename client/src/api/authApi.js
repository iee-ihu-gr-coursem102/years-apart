import { ensureCsrfCookie, http } from './http.js'

// The backend wraps the user in "data": { data: { id, nickname, email, has_password } }

export async function me() {
  const response = await http('/api/me')
  return response.data
}

export async function login(credentials) {
  await ensureCsrfCookie()
  const response = await http('/api/login', { method: 'POST', body: credentials })
  return response.data
}

export async function register(payload) {
  await ensureCsrfCookie()
  const response = await http('/api/register', { method: 'POST', body: payload })
  return response.data
}

export async function logout() {
  await http('/api/logout', { method: 'POST' })
}