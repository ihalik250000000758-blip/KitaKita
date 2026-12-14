import { createContext, useCallback, useEffect, useMemo, useState } from 'react'
import { api, ApiError } from '../api/client.js'
import { AuthError } from '../utils/auth.js'
import { PASSWORD_IS_EMAIL, isSameAsEmail } from '../utils/validation.js'

export const AuthContext = createContext(null)

const TOKEN_KEY = 'kitakita:token'

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loadingUser, setLoadingUser] = useState(true)

  // Load user session on mount if token exists
  useEffect(() => {
    async function loadSession() {
      const token = localStorage.getItem(TOKEN_KEY)
      if (!token) {
        setLoadingUser(false)
        return
      }

      try {
        const userData = await api.get('/user')
        setUser(userData)
      } catch (err) {
        localStorage.removeItem(TOKEN_KEY)
        setUser(null)
      } finally {
        setLoadingUser(false)
      }
    }

    loadSession()
  }, [])

  // Listen for unauthorized events from client.js
  useEffect(() => {
    const handleUnauthorized = () => {
      setUser(null)
    }
    window.addEventListener('kitakita:unauthorized', handleUnauthorized)
    return () => window.removeEventListener('kitakita:unauthorized', handleUnauthorized)
  }, [])

  const login = useCallback(async ({ email, password }) => {
    try {
      const res = await api.post('/login', { login: email, password })
      if (res.token) {
        localStorage.setItem(TOKEN_KEY, res.token)
      }
      setUser(res.user)
      return res.user
    } catch (err) {
      let field = 'password'
      if (err instanceof ApiError && err.errors) {
        if (err.errors.email || err.errors.login) field = 'email'
      }
      throw new AuthError(err.message || 'Incorrect email or password.', field)
    }
  }, [])

  const signup = useCallback(async ({ name, email, password }) => {
    const username = email.split('@')[0]
    if (isSameAsEmail(password, email)) {
      throw new AuthError(PASSWORD_IS_EMAIL, 'password')
    }

    try {
      const res = await api.post('/register', {
        name: name.trim().replace(/\s+/g, ' '),
        email: email.trim(),
        username: username.trim(),
        password,
      })
      if (res.token) {
        localStorage.setItem(TOKEN_KEY, res.token)
      }
      setUser(res.user)
      return res.user
    } catch (err) {
      let field = 'email'
      if (err instanceof ApiError && err.errors) {
        if (err.errors.username) field = 'username'
        if (err.errors.password) field = 'password'
      }
      throw new AuthError(err.message || 'Could not create account.', field)
    }
  }, [])

  const updateAccount = useCallback(async ({ username, currentPassword, newPassword }) => {
    try {
      const payload = {}
      if (username) payload.username = username.trim()
      if (newPassword) payload.password = newPassword

      const updatedUser = await api.patch('/account', payload)
      setUser(updatedUser)
      return updatedUser
    } catch (err) {
      let field = 'currentPassword'
      if (err instanceof ApiError && err.errors) {
        if (err.errors.username) field = 'username'
        if (err.errors.password) field = 'newPassword'
      }
      throw new AuthError(err.message || 'Could not update account.', field)
    }
  }, [])

  const logout = useCallback(async () => {
    try {
      await api.post('/logout')
    } catch {}
    localStorage.removeItem(TOKEN_KEY)
    setUser(null)
  }, [])

  const requestPasswordReset = useCallback(async () => {
    // Mock reset
    await new Promise((r) => setTimeout(r, 500))
  }, [])

  const value = useMemo(
    () => ({
      user,
      isAuthenticated: Boolean(user),
      isAdmin: user?.role === 'admin',
      login,
      signup,
      updateAccount,
      logout,
      requestPasswordReset,
    }),
    [user, login, signup, updateAccount, logout, requestPasswordReset]
  )

  if (loadingUser) {
    return <div className="wrap"><div className="card" style={{ textAlign: 'center', padding: '3rem' }}>Loading session...</div></div>
  }

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
