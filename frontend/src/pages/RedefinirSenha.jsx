import { useState } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { api } from '../services/api'
import '../styles/forms.css'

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
      <div className="form-container">
        <h1>Redefinir senha</h1>
        <div className="form-error">
          Link inválido. Solicite um novo link de recuperação de senha.
        </div>
        <div className="form-links">
          <Link to="/recuperar-senha">Solicitar novo link</Link>
        </div>
      </div>
    )
  }

  return (
    <div className="form-container">
      <h1>Redefinir senha</h1>
      <p>Definindo nova senha para {email}</p>

      {erro && <div className="form-error">{erro}</div>}

      <form onSubmit={enviarFormulario}>
        <div className="form-field">
          <label htmlFor="password">Nova senha</label>
          <input
            id="password"
            type="password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            minLength={8}
            maxLength={128}
            required
          />
          <span className="field-hint">De 8 a 128 caracteres, com ao menos uma maiúscula, uma minúscula e um número.</span>
          {erroSenha && <span className="field-error">{erroSenha}</span>}
        </div>

        <div className="form-field">
          <label htmlFor="password_confirmation">Confirmar nova senha</label>
          <input
            id="password_confirmation"
            type="password"
            value={passwordConfirmation}
            onChange={(e) => setPasswordConfirmation(e.target.value)}
            required
          />
        </div>

        <button type="submit" disabled={enviando}>
          {enviando ? 'Redefinindo...' : 'Redefinir senha'}
        </button>
      </form>
    </div>
  )
}
