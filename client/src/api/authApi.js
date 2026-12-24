// Temporary mock of the Laravel auth API (SCRUM-49).
// Replace with real calls through http.js when the backend routes are ready.

let fakeUser = null

function wait(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms))
}

export async function me() {
  await wait(500)
  if (!fakeUser) {
    const error = new Error('Unauthenticated.')
    error.status = 401
    throw error
  }
  return fakeUser
}

export async function login({ email, password }) {
  await wait(800)
  if (password !== 'password') {
    const error = new Error('These credentials do not match our records.')
    error.status = 422
    error.errors = { email: ['These credentials do not match our records.'] }
    throw error
  }
  fakeUser = { id: 1, nickname: 'Tester', email, has_password: true }
  return fakeUser
}

export async function register({ nickname, email }) {
  await wait(800)
  if (email === 'taken@test.com') {
    const error = new Error('The email has already been taken.')
    error.status = 422
    error.errors = { email: ['The email has already been taken.'] }
    throw error
  }
  fakeUser = { id: 2, nickname, email, has_password: true }
  return fakeUser
}

export async function logout() {
  await wait(300)
  fakeUser = null
}