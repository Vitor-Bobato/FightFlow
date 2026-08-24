const API_URL = 'http://localhost:8000/api'

async function request(path, { method = 'GET', body, token } = {}) {
  const headers = { 'Content-Type': 'application/json', Accept: 'application/json' }
  if (token) headers.Authorization = `Bearer ${token}`

  const response = await fetch(`${API_URL}${path}`, {
    method,
    headers,
    body: body ? JSON.stringify(body) : undefined,
  })

  const data = await response.json().catch(() => null)

  if (!response.ok) {
    const error = new Error(data?.message || 'Erro na requisição')
    error.status = response.status
    error.errors = data?.errors
    throw error
  }

  return data
}

export const api = {
  register: (payload) => request('/register', { method: 'POST', body: payload }),
  login: (payload) => request('/login', { method: 'POST', body: payload }),
  logout: (token) => request('/logout', { method: 'POST', token }),
  forgotPassword: (payload) => request('/forgot-password', { method: 'POST', body: payload }),
  resetPassword: (payload) => request('/reset-password', { method: 'POST', body: payload }),
}
