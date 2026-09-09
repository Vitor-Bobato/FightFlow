import { useEffect, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import { formatarData, formatarDataHora } from '../utils/datas'
import '../styles/dashboard.css'

const SELO_STATUS = {
  rascunho: { classe: 'ff-selo', rotulo: 'Rascunho' },
  publicado: { classe: 'ff-selo ff-selo--ok', rotulo: 'Publicado' },
  cancelado: { classe: 'ff-selo ff-selo--perigo', rotulo: 'Cancelado' },
}

export default function Dashboard() {
  const { user, token } = useAuth()
  const location = useLocation()

  const [eventos, setEventos] = useState([])
  const [carregando, setCarregando] = useState(true)
  const [erroCarregamento, setErroCarregamento] = useState('')
  const [eventoParaExcluir, setEventoParaExcluir] = useState(null)
  const [excluindo, setExcluindo] = useState(false)
  const [toast, setToast] = useState(
    location.state?.mensagem ? { tipo: 'sucesso', texto: location.state.mensagem } : null,
  )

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
    <div className="dash-pagina">
      {toast && (
        <div
          className={`ff-toast dash-toast ${toast.tipo === 'sucesso' ? 'ff-toast--ok' : 'ff-toast--perigo'}`}
        >
          {toast.texto}
        </div>
      )}

      <div className="dash-cabecalho">
        <h1>Meus eventos</h1>
        <Link to="/eventos/novo" className="ff-btn ff-btn--primario">
          Criar evento
        </Link>
      </div>

      {carregando && (
        <p className="dash-carregando">
          <span className="ff-spinner" aria-hidden="true" /> Carregando...
        </p>
      )}
      {erroCarregamento && <div className="ff-erro">{erroCarregamento}</div>}

      {!carregando && !erroCarregamento && eventos.length === 0 && (
        <div className="ff-vazio">
          <p>Você ainda não criou nenhum evento.</p>
          <Link to="/eventos/novo" className="ff-btn ff-btn--primario">
            Criar evento
          </Link>
        </div>
      )}

      <div className="dash-lista">
        {eventos.map((evento) => {
          const selo = SELO_STATUS[evento.status]
          return (
            <article className="ff-card dash-card" key={evento.id}>
              <div className="dash-card-corpo">
                <div className="dash-card-selos">
                  {selo && <span className={selo.classe}>{selo.rotulo}</span>}
                </div>
                <h3>{evento.nome}</h3>
                <div className="dash-meta">
                  <span>{evento.local}</span>
                  <span>Data do evento: {formatarData(evento.data_inicio)}</span>
                  <span>
                    Inscrições: {formatarDataHora(evento.inscricoes_inicio)} até{' '}
                    {formatarDataHora(evento.inscricoes_fim)}
                  </span>
                </div>
              </div>

              <div className="dash-acoes">
                <Link to={`/eventos/${evento.id}/chaveamento`} className="ff-btn ff-btn--primario">
                  Chaveamento
                </Link>
                <Link to={`/eventos/${evento.id}/editar`} className="ff-btn ff-btn--secundario">
                  Editar
                </Link>
                <button
                  type="button"
                  className="ff-btn ff-btn--perigo"
                  onClick={() => setEventoParaExcluir(evento)}
                >
                  Excluir
                </button>
              </div>
            </article>
          )
        })}
      </div>

      {eventoParaExcluir && (
        <div className="ff-backdrop">
          <div
            className="ff-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="dash-excluir-titulo"
          >
            <h2 id="dash-excluir-titulo">Excluir evento</h2>
            <p className="dash-modal-texto">
              Excluir <strong>{eventoParaExcluir.nome}</strong>? As inscrições dos atletas e o
              chaveamento já gerado são apagados junto. Não dá para desfazer.
            </p>
            <div className="ff-modal-acoes">
              <button
                type="button"
                className="ff-btn ff-btn--secundario"
                onClick={() => setEventoParaExcluir(null)}
                disabled={excluindo}
              >
                Voltar
              </button>
              <button
                type="button"
                className="ff-btn ff-btn--perigo-solido"
                onClick={confirmarExclusao}
                disabled={excluindo}
              >
                {excluindo ? 'Excluindo...' : 'Excluir evento'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
