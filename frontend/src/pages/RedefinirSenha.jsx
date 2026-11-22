import { useState } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { api } from '../services/api'
import '../styles/auth.css'

export default function RedefinirSenha() {
  const [searchParams] = useSearchParams()
  const navigate = useNavigate()
  const token = searchParams.get('token') || ''
  const email = searchParams.get('email') || ''

  const [password, setPassword] = useState('')
  const [passwordConfirmation, setPasswordConfirmation] = useState('')
  const [erro, setErro] = useState('')
  const [erroSenha, setErroSenha] = useState('')
  const [enviando, setEnviando] = useState(false)

  async function enviarFormulario(event) {
    event.preventDefault()
    setErro('')
    setErroSenha('')
    setEnviando(true)
    try {
      await api.resetPassword({
        token,
        email,
        password,
        password_confirmation: passwordConfirmation,
      })
      navigate('/login')
    } catch (err) {
      if (err.status === 422 && err.errors?.password) {
        setErroSenha(err.errors.password[0])
      } else {
        setErro(err.message)
      }
    } finally {
      setEnviando(false)
    }
  }

  if (!token || !email) {
    return (
      <div className="auth-pagina">
        <div className="auth-card">
          <h1>Redefinir senha</h1>
          <div className="auth-aviso auth-aviso--perigo">
            Link inválido. Solicite um novo link de recuperação de senha.
          </div>
          <div className="auth-links">
            <Link to="/recuperar-senha">Solicitar novo link</Link>
          </div>
        </div>
      </div>
    )
  }

  return (
    <div className="auth-pagina">
      <div className="auth-card">
        <h1>Redefinir senha</h1>
        <p className="auth-intro">Definindo nova senha para {email}.</p>

        {erro && <div className="auth-aviso auth-aviso--perigo">{erro}</div>}

        <form className="auth-form" onSubmit={enviarFormulario}>
          <div className={erroSenha ? 'ff-field ff-field--erro' : 'ff-field'}>
            <label htmlFor="password">Nova senha</label>
            <input
              id="password"
              autoComplete="new-password"
              type="password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              minLength={8}
              maxLength={128}
              required
            />
            <span className="ff-ajuda">
              De 8 a 128 caracteres, com ao menos uma maiúscula, uma minúscula e um número.
            </span>
            {erroSenha && <span className="ff-erro">{erroSenha}</span>}
          </div>

          <div className="ff-field">
            <label htmlFor="password_confirmation">Confirmar nova senha</label>
            <input
              id="password_confirmation"
              autoComplete="new-password"
              type="password"
              value={passwordConfirmation}
              onChange={(e) => setPasswordConfirmation(e.target.value)}
              required
            />
          </div>

          <button type="submit" className="ff-btn ff-btn--primario" disabled={enviando}>
            {enviando ? 'Redefinindo…' : 'Redefinir senha'}
          </button>
        </form>
      </div>
    </div>
  )
}
