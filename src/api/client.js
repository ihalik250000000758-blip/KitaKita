const API_URL = import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000'
const TOKEN_KEY = 'kitakita:token'

export class ApiError extends Error {
  constructor(message, status, errors = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.errors = errors
  }
}

export async function apiRequest(endpoint, { method = 'GET', body, headers = {} } = {}) {
  const token = localStorage.getItem(TOKEN_KEY)
  const finalHeaders = {
    'Accept': 'application/json',
    ...headers,
  }

  if (token) {
    finalHeaders['Authorization'] = `Bearer ${token}`
  }

  const config = {
    method,
    headers: finalHeaders,
  }

  if (body !== undefined) {
    if (body instanceof FormData) {
      config.body = body
    } else {
      finalHeaders['Content-Type'] = 'application/json'
      config.body = JSON.stringify(body)
    }
  }

  const url = endpoint.startsWith('http') ? endpoint : `${API_URL}/api${endpoint.startsWith('/') ? endpoint : '/' + endpoint}`

  let response
  try {
    response = await fetch(url, config)
  } catch (err) {
    throw new ApiError('Network error or server unavailable', 0)
  }

  if (response.status === 401) {
    localStorage.removeItem(TOKEN_KEY)
    window.dispatchEvent(new CustomEvent('kitakita:unauthorized'))
    throw new ApiError('Session expired. Please log in again.', 401)
  }

  let data = null
  const contentType = response.headers.get('content-type')
  if (contentType && contentType.includes('application/json')) {
    try {
      data = await response.json()
    } catch {}
  }

  if (!response.ok) {
    let message = data?.message || `Request failed with status ${response.status}`
    let errors = data?.errors || {}
    if (response.status === 422 && Object.keys(errors).length > 0) {
      const firstKey = Object.keys(errors)[0]
      if (errors[firstKey] && errors[firstKey][0]) {
        message = errors[firstKey][0]
      }
    }
    throw new ApiError(message, response.status, errors)
  }

  return data
}

export const api = {
  get: (url, options) => apiRequest(url, { method: 'GET', ...options }),
  post: (url, body, options) => apiRequest(url, { method: 'POST', body, ...options }),
  put: (url, body, options) => apiRequest(url, { method: 'PUT', body, ...options }),
  patch: (url, body, options) => apiRequest(url, { method: 'PATCH', body, ...options }),
  delete: (url, options) => apiRequest(url, { method: 'DELETE', ...options }),
}
