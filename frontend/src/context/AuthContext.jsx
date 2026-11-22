import { useState } from 'react'
import { api } from '../services/api'
import { AuthContext } from './authContext'

export function AuthProvider({ children }) {
  const [token, setToken] = useState(() => localStorage.getItem('fightflow_token'))
  const [user, setUser] = useState(() => {
    const stored = localStorage.getItem('fightflow_user')
    return stored ? JSON.parse(stored) : null
  })

  function persist(newToken, newUser) {
    localStorage.setItem('fightflow_token', newToken)
    localStorage.setItem('fightflow_user', JSON.stringify(newUser))
    setToken(newToken)
    setUser(newUser)
  }

  async function register(payload) {
    const data = await api.register(payload)
    persist(data.token, data.user)
    return data
  }

  async function login(payload) {
    const data = await api.login(payload)
    persist(data.token, data.user)
    return data
  }

  // Depois de editar os próprios dados, o cabeçalho e as telas leem o usuário
  // da sessão, então ele é atualizado aqui sem precisar entrar de novo.
  function atualizarUsuario(dados) {
    const novo = { ...user, ...dados }
    localStorage.setItem('fightflow_user', JSON.stringify(novo))
    setUser(novo)
  }

  async function logout() {
    try {
      await api.logout(token)
    } finally {
      localStorage.removeItem('fightflow_token')
      localStorage.removeItem('fightflow_user')
      setToken(null)
      setUser(null)
    }
  }

  return (
    <AuthContext.Provider value={{ user, token, register, login, logout, atualizarUsuario }}>
      {children}
    </AuthContext.Provider>
  )
}
