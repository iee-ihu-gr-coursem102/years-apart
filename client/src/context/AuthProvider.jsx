import { startTransition, useEffect, useRef, useState } from 'react'
import { useNavigate } from 'react-router'
import * as authApi from '../api/authApi.js'

import { AuthContext } from './AuthContext.js'

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [isLoading, setIsLoading] = useState(true)
  const navigate = useNavigate()
  const hasLoadedUser = useRef(false)

  useEffect(() => {
    if (hasLoadedUser.current) return
    hasLoadedUser.current = true
    authApi.me()
      .then((data) => setUser(data))
      .catch(() => setUser(null))
      .finally(() => setIsLoading(false))
  }, [])

  async function login(credentials) {
    const data = await authApi.login(credentials)
    setUser(data)
  }

  async function register(payload) {
    const data = await authApi.register(payload)
    setUser(data)
  }

    async function logout() {
    try {
      await authApi.logout()
    } catch (err) {
      // 401 means the session has already ended, so the player is logged out
      if (err.status !== 401) throw err
    }

    startTransition(() => {
      setUser(null)
      navigate('/')
    })
  }

  async function refreshUser() {
    try {
      setUser(await authApi.me())
    } catch {
      setUser(null)
    }
  }

  const value = {
    user,
    isAuthenticated: user !== null,
    isLoading,
    login,
    register,
    logout,
    refreshUser,
    setUser,
  }

  return <AuthContext value={value}>{children}</AuthContext>
}