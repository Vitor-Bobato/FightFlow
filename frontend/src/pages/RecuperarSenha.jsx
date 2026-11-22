import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../services/api'
import '../styles/auth.css'

export default function RecuperarSenha() {
  const [email, setEmail] = useState('')
  const [mensagem, setMensagem] = useState('')
  const [erro, setErro] = useState('')
  const [enviando, setEnviando] = useState(false)

  async function enviarFormulario(event) {
    event.preventDefault()
    setErro('')
    setMensagem('')
    setEnviando(true)
    try {
      const data = await api.forgotPassword({ email })
      setMensagem(data.message)
    } catch (err) {
      setErro(err.message)
    } finally {
      setEnviando(false)
    }
  }

  return (
    <div className="auth-pagina">
      <div className="auth-card">
        <h1>Recuperar senha</h1>
        <p className="auth-intro">
          Informe o e-mail da conta e enviaremos um link para redefinir a senha.
        </p>

        {erro && <div className="auth-aviso auth-aviso--perigo">{erro}</div>}
        {mensagem && <div className="auth-aviso auth-aviso--ok">{mensagem}</div>}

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

          <button type="submit" className="ff-btn ff-btn--primario" disabled={enviando}>
            {enviando ? 'Enviando…' : 'Enviar link de recuperação'}
          </button>
        </form>

        <div className="auth-links">
          <Link to="/login">Voltar para o login</Link>
        </div>
      </div>
    </div>
  )
}
