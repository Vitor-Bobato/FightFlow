import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import '../styles/forms.css'
import '../styles/eventos.css'

function formatarData(valorIso) {
  if (!valorIso) return ''
  return new Date(valorIso).toLocaleDateString('pt-BR')
}

export default function Mural() {
  const { token } = useAuth()

  const [eventos, setEventos] = useState([])
  const [modalidades, setModalidades] = useState([])
  const [carregando, setCarregando] = useState(true)
  const [erro, setErro] = useState('')
  const [filtros, setFiltros] = useState({ modalidade_id: '', data: '', status: 'ativo' })

  useEffect(() => {
    api.listarModalidades().then(setModalidades).catch(() => setModalidades([]))
  }, [])

  useEffect(() => {
    api
      .listarEventosPublicos(filtros)
      .then((resposta) => setEventos(resposta.data))
      .catch((erro) => setErro(erro.message))
      .finally(() => setCarregando(false))
  }, [filtros])

  function atualizarFiltro(nome, valor) {
    setFiltros((prev) => ({ ...prev, [nome]: valor }))
  }

  return (
    <div className="pagina-eventos">
      <div className="cabecalho-dashboard">
        <h1>Mural de eventos</h1>
      </div>

      <div className="painel-filtros">
        <div className="form-field">
          <label htmlFor="filtro-modalidade">Modalidade</label>
          <select
            id="filtro-modalidade"
            value={filtros.modalidade_id}
            onChange={(e) => atualizarFiltro('modalidade_id', e.target.value)}
          >
            <option value="">Todas</option>
            {modalidades.map((modalidade) => (
              <option key={modalidade.id} value={modalidade.id}>
                {modalidade.nome}
              </option>
            ))}
          </select>
        </div>

        <div className="form-field">
          <label htmlFor="filtro-data">A partir de</label>
          <input
            id="filtro-data"
            type="date"
            value={filtros.data}
            onChange={(e) => atualizarFiltro('data', e.target.value)}
          />
        </div>

        <div className="form-field">
          <label htmlFor="filtro-status">Status</label>
          <select
            id="filtro-status"
            value={filtros.status}
            onChange={(e) => atualizarFiltro('status', e.target.value)}
          >
            <option value="ativo">Ativos</option>
            <option value="encerrado">Encerrados</option>
          </select>
        </div>
      </div>

      {carregando && <p>Carregando...</p>}
      {erro && <div className="form-error">{erro}</div>}

      {!carregando && !erro && eventos.length === 0 && <p>Nenhum evento encontrado.</p>}

      <div className="lista-eventos">
        {eventos.map((evento) => (
          <div className="card-evento" key={evento.id}>
            <div>
              <h3>{evento.nome}</h3>
              <span className={`badge-inscricao ${evento.inscricoes_abertas ? 'aberta' : 'encerrada'}`}>
                {evento.inscricoes_abertas ? 'Inscrições abertas' : 'Inscrições encerradas'}
              </span>
              {evento.encerrado && <span className="badge-status cancelado">Encerrado</span>}
              {evento.descricao && <p>{evento.descricao}</p>}
              <p>{evento.local}</p>
              <p>Data do evento: {formatarData(evento.data_inicio)}</p>
              <p>Organizador: {evento.organizador_nome}</p>
              {evento.modalidades.length > 0 && (
                <p>Modalidades: {evento.modalidades.map((modalidade) => modalidade.nome).join(', ')}</p>
              )}
              {evento.telefone_evento && <p>Telefone: {evento.telefone_evento}</p>}
              {evento.email_evento && <p>E-mail: {evento.email_evento}</p>}
              {evento.redes_sociais_evento && (
                <p>
                  Redes sociais:{' '}
                  <a href={evento.redes_sociais_evento} target="_blank" rel="noreferrer">
                    {evento.redes_sociais_evento}
                  </a>
                </p>
              )}
            </div>
            <div className="acoes-card">
              {token ? (
                <button type="button" disabled title="Inscrição chega com o RF07">
                  Inscrever-se
                </button>
              ) : (
                <Link to="/login">
                  <button type="button">Inscrever-se</button>
                </Link>
              )}
            </div>
          </div>
        ))}
      </div>
    </div>
  )
}
