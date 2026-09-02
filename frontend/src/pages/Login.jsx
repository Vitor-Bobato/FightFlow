import { useState } from 'react'
import { useNavigate, Link } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import '../styles/forms.css'

export default function Login() {
  const { login } = useAuth()
  const navigate = useNavigate()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [erro, setErro] = useState('')
  const [enviando, setEnviando] = useState(false)

  async function enviarFormulario(event) {
    event.preventDefault()
    setErro('')
    setEnviando(true)

    try {
      await login({ email, password })
      navigate('/')
    } catch (err) {
      setErro(
        err.status === 429
          ? 'Muitas tentativas. Aguarde um minuto e tente de novo.'
          : err.message,
      )
    } finally {
      setEnviando(false)
    }
  }

  return (
    <div className="form-container">
      <h1>Entrar</h1>

      {erro && <div className="form-error">{erro}</div>}

      <form onSubmit={enviarFormulario}>
        <div className="form-field">
          <label htmlFor="email">E-mail</label>
          <input
            id="email"
            type="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            required
          />
        </div>

        <div className="form-field">
          <label htmlFor="password">Senha</label>
          <input
            id="password"
            type="password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            required
          />
        </div>

        <button type="submit" disabled={enviando}>
          {enviando ? 'Entrando...' : 'Entrar'}
        </button>
      </form>

      <div className="form-links">
        <Link to="/recuperar-senha">Esqueci minha senha</Link>
        <br />
        Não tem conta? <Link to="/cadastro">Cadastre-se</Link>
      </div>
    </div>
  )
}
