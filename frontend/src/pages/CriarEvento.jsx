import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import BotaoVoltar from '../components/BotaoVoltar'
import EventoForm from '../components/EventoForm'
import '../styles/evento-form.css'

export default function CriarEvento() {
  const { token } = useAuth()
  const navigate = useNavigate()
  const [enviando, setEnviando] = useState(false)
  const [erroGeral, setErroGeral] = useState('')
  const [erros, setErros] = useState({})

  async function criar(payload) {
    setErroGeral('')
    setErros({})
    setEnviando(true)
    try {
      await api.criarEvento(payload, token)
      navigate('/dashboard', { state: { mensagem: 'Evento criado com sucesso.' } })
    } catch (erro) {
      if (erro.status === 422 && erro.errors) {
        setErros(erro.errors)
      } else {
        setErroGeral(erro.message)
      }
    } finally {
      setEnviando(false)
    }
  }

  return (
    <div className="evento-form-pagina">
      <BotaoVoltar para="/dashboard" />
      <h1>Criar evento</h1>
      <EventoForm
        onSubmit={criar}
        enviando={enviando}
        erroGeral={erroGeral}
        erros={erros}
        textoBotao="Criar evento"
      />
    </div>
  )
}
