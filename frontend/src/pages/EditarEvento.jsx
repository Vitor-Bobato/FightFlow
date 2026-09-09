import { useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import BotaoVoltar from '../components/BotaoVoltar'
import EventoForm from '../components/EventoForm'
import { isoParaInputLocal } from '../utils/datas'
import '../styles/evento-form.css'

function paraDataInput(valorIso) {
  return valorIso ? valorIso.slice(0, 10) : ''
}

export default function EditarEvento() {
  const { id } = useParams()
  const { token } = useAuth()
  const navigate = useNavigate()

  const [valoresIniciais, setValoresIniciais] = useState(null)
  const [carregando, setCarregando] = useState(true)
  const [erroCarregamento, setErroCarregamento] = useState('')
  const [enviando, setEnviando] = useState(false)
  const [erroGeral, setErroGeral] = useState('')
  const [erros, setErros] = useState({})

  useEffect(() => {
    api
      .buscarEvento(id, token)
      .then((evento) => {
        setValoresIniciais({
          nome: evento.nome,
          descricao: evento.descricao || '',
          local: evento.local,
          data_inicio: paraDataInput(evento.data_inicio),
          inscricoes_inicio: isoParaInputLocal(evento.inscricoes_inicio),
          inscricoes_fim: isoParaInputLocal(evento.inscricoes_fim),
          limite_vagas: evento.limite_vagas ?? '',
          taxa_inscricao: evento.taxa_inscricao ?? '',
          status: evento.status,
          telefone_evento: evento.telefone_evento || '',
          email_evento: evento.email_evento || '',
          redes_sociais_evento: evento.redes_sociais_evento || '',
          modalidade_ids: evento.modalidades.map((m) => m.id),
          categoria_peso_ids: evento.categorias_peso.map((c) => c.id),
        })
      })
      .catch((erro) => setErroCarregamento(erro.message))
      .finally(() => setCarregando(false))
  }, [id, token])

  async function salvar(payload) {
    setErroGeral('')
    setErros({})
    setEnviando(true)
    try {
      await api.atualizarEvento(id, payload, token)
      navigate('/dashboard', { state: { mensagem: 'Evento atualizado com sucesso.' } })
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

  if (carregando) {
    return (
      <div className="evento-form-pagina">
        <p className="evf-carregando">
          <span className="ff-spinner" aria-hidden="true" /> Carregando...
        </p>
      </div>
    )
  }

  if (erroCarregamento) {
    return (
      <div className="evento-form-pagina">
        <div className="ff-erro">{erroCarregamento}</div>
      </div>
    )
  }

  return (
    <div className="evento-form-pagina">
      <BotaoVoltar para="/dashboard" />
      <h1>Editar evento</h1>
      <EventoForm
        valoresIniciais={valoresIniciais}
        onSubmit={salvar}
        enviando={enviando}
        erroGeral={erroGeral}
        erros={erros}
        textoBotao="Salvar alterações"
      />
    </div>
  )
}
