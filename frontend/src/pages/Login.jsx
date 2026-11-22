import { useState } from 'react'
import { useNavigate, Link } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import '../styles/auth.css'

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
    <div className="auth-pagina">
      <div className="auth-card">
        <h1>Entrar</h1>

        {erro && <div className="auth-aviso auth-aviso--perigo">{erro}</div>}

        <form className="auth-form" onSubmit={enviarFormulario}>
          <div className="ff-field">
            <label htmlFor="email">E-mail</label>
            <input
              id="email"
              autoComplete="email"
              spellCheck={false}
              type="email"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              required
            />
          </div>

          <div className="ff-field">
            <label htmlFor="password">Senha</label>
            <input
              id="password"
              autoComplete="current-password"
              type="password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              required
            />
          </div>

          <button type="submit" className="ff-btn ff-btn--primario" disabled={enviando}>
            {enviando ? 'Entrando…' : 'Entrar'}
          </button>
        </form>

        <div className="auth-links">
          <Link to="/recuperar-senha">Esqueci minha senha</Link>
          <span>
            Não tem conta? <Link to="/cadastro">Cadastre-se</Link>
          </span>
        </div>
      </div>
    </div>
  )
}
