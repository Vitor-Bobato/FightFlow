import { useEffect, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import '../styles/eventos.css'

function formatarData(valorIso) {
  if (!valorIso) return ''
  return new Date(valorIso).toLocaleString('pt-BR')
}

export default function Dashboard() {
  const { user, token } = useAuth()
  const location = useLocation()

  const [eventos, setEventos] = useState([])
  const [carregando, setCarregando] = useState(true)
  const [erroCarregamento, setErroCarregamento] = useState('')
  const [eventoParaExcluir, setEventoParaExcluir] = useState(null)
  const [excluindo, setExcluindo] = useState(false)
  const [toast, setToast] = useState(location.state?.mensagem ? { tipo: 'sucesso', texto: location.state.mensagem } : null)

  function carregarEventos() {
    api
      .listarEventos(token)
      .then((todos) => {
        setEventos(todos.filter((evento) => evento.organizador.id === user.id))
      })
      .catch((erro) => setErroCarregamento(erro.message))
      .finally(() => setCarregando(false))
  }

  useEffect(() => {
    carregarEventos()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  useEffect(() => {
    if (!toast) return
    const temporizador = setTimeout(() => setToast(null), 3500)
    return () => clearTimeout(temporizador)
  }, [toast])

  async function confirmarExclusao() {
    setExcluindo(true)
    try {
      await api.excluirEvento(eventoParaExcluir.id, token)
      setEventos((prev) => prev.filter((e) => e.id !== eventoParaExcluir.id))
      setToast({ tipo: 'sucesso', texto: `Evento "${eventoParaExcluir.nome}" excluído.` })
    } catch (erro) {
      setToast({ tipo: 'erro', texto: erro.message })
    } finally {
      setExcluindo(false)
      setEventoParaExcluir(null)
    }
  }

  return (
    <div className="pagina-eventos">
      {toast && <div className={`toast ${toast.tipo}`}>{toast.texto}</div>}

      <div className="cabecalho-dashboard">
        <h1>Meus eventos</h1>
        <Link to="/eventos/novo">
          <button type="button">Criar evento</button>
        </Link>
      </div>

      {carregando && <p>Carregando...</p>}
      {erroCarregamento && <div className="form-error">{erroCarregamento}</div>}

      {!carregando && !erroCarregamento && eventos.length === 0 && (
        <p>Você ainda não criou nenhum evento.</p>
      )}

      <div className="lista-eventos">
        {eventos.map((evento) => (
          <div className="card-evento" key={evento.id}>
            <div>
              <h3>{evento.nome}</h3>
              <span className={`badge-status ${evento.status}`}>{evento.status}</span>
              <p>{evento.local}</p>
              <p>Data do evento: {formatarData(evento.data_inicio)}</p>
              <p>
                Inscrições: {formatarData(evento.inscricoes_inicio)} até {formatarData(evento.inscricoes_fim)}
              </p>
            </div>
            <div className="acoes-card">
              <Link to={`/eventos/${evento.id}/chaveamento`}>Chaveamento</Link>
              <Link to={`/eventos/${evento.id}/editar`}>Editar</Link>
              <button
                type="button"
                className="botao-excluir"
                onClick={() => setEventoParaExcluir(evento)}
              >
                Excluir
              </button>
            </div>
          </div>
        ))}
      </div>

      {eventoParaExcluir && (
        <div className="overlay-modal">
          <div className="modal-confirmacao">
            <p>
              Tem certeza que deseja excluir o evento <strong>{eventoParaExcluir.nome}</strong>? Essa ação não
              pode ser desfeita.
            </p>
            <div className="acoes-modal">
              <button type="button" onClick={() => setEventoParaExcluir(null)} disabled={excluindo}>
                Cancelar
              </button>
              <button type="button" className="botao-confirmar" onClick={confirmarExclusao} disabled={excluindo}>
                {excluindo ? 'Excluindo...' : 'Excluir'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
