import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../services/api'
import '../styles/forms.css'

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
    <div className="form-container">
      <h1>Recuperar senha</h1>

      {erro && <div className="form-error">{erro}</div>}
      {mensagem && <div className="form-success">{mensagem}</div>}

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

        <button type="submit" disabled={enviando}>
          {enviando ? 'Enviando...' : 'Enviar link de recuperação'}
        </button>
      </form>

      <div className="form-links">
        <Link to="/login">Voltar para o login</Link>
      </div>
    </div>
  )
}
