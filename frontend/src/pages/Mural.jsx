import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import ModalInscricao from '../components/ModalInscricao'
import '../styles/forms.css'
import '../styles/eventos.css'

const TIPOS_QUE_COMPETEM = ['competidor', 'competidor_responsavel']
const TIPOS_COM_ATLETAS = ['responsavel', 'competidor_responsavel']

function formatarData(valorIso) {
  if (!valorIso) return ''
  return new Date(valorIso).toLocaleDateString('pt-BR')
}

export default function Mural() {
  const { user, token } = useAuth()

  const [eventos, setEventos] = useState([])
  const [modalidades, setModalidades] = useState([])
  const [carregando, setCarregando] = useState(true)
  const [erro, setErro] = useState('')
  const [filtros, setFiltros] = useState({ modalidade_id: '', data: '', status: 'ativo' })
  const [eventoInscricao, setEventoInscricao] = useState(null)
  const [toast, setToast] = useState(null)
  const [atletasVinculados, setAtletasVinculados] = useState([])

  const compete = user && TIPOS_QUE_COMPETEM.includes(user.tipo_conta)
  const gerenciaAtletas = user && TIPOS_COM_ATLETAS.includes(user.tipo_conta)
  const podeInscrever = compete || (gerenciaAtletas && atletasVinculados.length > 0)

  useEffect(() => {
    api.listarModalidades().then(setModalidades).catch(() => setModalidades([]))
  }, [])

  useEffect(() => {
    if (token && TIPOS_COM_ATLETAS.includes(user?.tipo_conta)) {
      api.atletasVinculados(token).then(setAtletasVinculados).catch(() => setAtletasVinculados([]))
    }
  }, [token, user?.tipo_conta])

  useEffect(() => {
    api
      .listarEventosPublicos(filtros)
      .then((resposta) => setEventos(resposta.data))
      .catch((erro) => setErro(erro.message))
      .finally(() => setCarregando(false))
  }, [filtros])

  useEffect(() => {
    if (!toast) return
    const temporizador = setTimeout(() => setToast(null), 3500)
    return () => clearTimeout(temporizador)
  }, [toast])

  function atualizarFiltro(nome, valor) {
    setFiltros((prev) => ({ ...prev, [nome]: valor }))
  }

  function aoConcluirInscricao(inscricao) {
    setEventoInscricao(null)
    setToast({
      tipo: 'sucesso',
      texto:
        inscricao.status === 'confirmada'
          ? 'Inscrição confirmada!'
          : 'Inscrição registrada. Aguardando o organizador confirmar o pagamento.',
    })
  }

  return (
    <div className="pagina-eventos">
      {toast && <div className={`toast ${toast.tipo}`}>{toast.texto}</div>}

      <div className="cabecalho-dashboard">
        <h1>Mural de eventos</h1>
        {(compete || gerenciaAtletas) && (
          <Link to="/minhas-inscricoes">
            <button type="button">Minhas inscrições</button>
          </Link>
        )}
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
              {!token && (
                <Link to="/login">
                  <button type="button">Inscrever-se</button>
                </Link>
              )}
              {token && podeInscrever && evento.inscricoes_abertas && (
                <button type="button" onClick={() => setEventoInscricao(evento)}>
                  Inscrever-se
                </button>
              )}
              {token && podeInscrever && !evento.inscricoes_abertas && (
                <button type="button" disabled>
                  Inscrições encerradas
                </button>
              )}
            </div>
          </div>
        ))}
      </div>

      {eventoInscricao && (
        <ModalInscricao
          evento={eventoInscricao}
          user={user}
          token={token}
          atletasVinculados={atletasVinculados}
          onFechar={() => setEventoInscricao(null)}
          onSucesso={aoConcluirInscricao}
        />
      )}
    </div>
  )
}
