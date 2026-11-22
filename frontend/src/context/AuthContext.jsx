import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import { authApi, clearSession, TOKEN_KEY, USER_KEY } from '../services/api'

const AuthContext = createContext(null)

function storedUser() {
  try {
    return JSON.parse(localStorage.getItem(USER_KEY) || 'null')
  } catch {
    return null
  }
}

export function AuthProvider({ children }) {
  const [user, setUser] = useState(storedUser)
  const [loading, setLoading] = useState(Boolean(localStorage.getItem(TOKEN_KEY)))

  // Restore the session on refresh using the stored Sanctum token.
  useEffect(() => {
    if (!localStorage.getItem(TOKEN_KEY)) {
      setLoading(false)
      return
    }

    let active = true
    authApi
      .me()
      .then(({ data }) => {
        if (!active) return
        setUser(data.user)
        localStorage.setItem(USER_KEY, JSON.stringify(data.user))
      })
      .catch(() => {
        if (!active) return
        clearSession()
        setUser(null)
      })
      .finally(() => {
        if (active) setLoading(false)
      })

    return () => {
      active = false
    }
  }, [])

  const persistSession = useCallback((data) => {
    localStorage.setItem(TOKEN_KEY, data.token)
    localStorage.setItem(USER_KEY, JSON.stringify(data.user))
    setUser(data.user)
  }, [])

  const login = useCallback(
    async (credentials) => {
      const { data } = await authApi.login(credentials)
      persistSession(data)
      return data.user
    },
    [persistSession],
  )

  const register = useCallback(
    async (payload) => {
      const { data } = await authApi.register(payload)
      persistSession(data)
      return data.user
    },
    [persistSession],
  )

  const logout = useCallback(async () => {
    try {
      await authApi.logout()
    } finally {
      clearSession()
      setUser(null)
    }
  }, [])

  const changePassword = useCallback((payload) => authApi.changePassword(payload), [])

  const refresh = useCallback(async () => {
    const { data } = await authApi.me()
    setUser(data.user)
    localStorage.setItem(USER_KEY, JSON.stringify(data.user))
    return data.user
  }, [])

  const hasRole = useCallback(
    (roles) => {
      if (!user) return false
      const allowed = Array.isArray(roles) ? roles : [roles]
      return allowed.includes(user.role)
    },
    [user],
  )

  const value = useMemo(
    () => ({
      user,
      loading,
      isAuthenticated: Boolean(user),
      login,
      register,
      logout,
      changePassword,
      refresh,
      hasRole,
    }),
    [user, loading, login, register, logout, changePassword, refresh, hasRole],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth() {
  const context = useContext(AuthContext)
  if (!context) throw new Error('useAuth must be used inside AuthProvider')
  return context
}
