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

export default function MinhasInscricoes() {
  const { user, token } = useAuth()

  const [inscricoes, setInscricoes] = useState([])
  const [carregando, setCarregando] = useState(Boolean(token))
  const [erro, setErro] = useState('')
  const [toast, setToast] = useState(null)
  const [alvo, setAlvo] = useState(null)
  const [motivo, setMotivo] = useState('')
  const [cancelando, setCancelando] = useState(false)

  function carregar() {
    api
      .minhasInscricoes(token)
      .then(setInscricoes)
      .catch((e) => setErro(e.message))
      .finally(() => setCarregando(false))
  }

  useEffect(() => {
    if (token) carregar()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  useEffect(() => {
    if (!toast) return
    const temporizador = setTimeout(() => setToast(null), 3500)
    return () => clearTimeout(temporizador)
  }, [toast])

  async function confirmarCancelamento() {
    setCancelando(true)
    try {
      const atualizada = await api.cancelarInscricao(
        alvo.id,
        { motivo_cancelamento: motivo.trim() || null },
        token,
      )
      setInscricoes((prev) => prev.map((i) => (i.id === atualizada.id ? { ...i, ...atualizada } : i)))
      setToast({ tipo: 'sucesso', texto: 'Inscrição cancelada.' })
    } catch (e) {
      setToast({ tipo: 'erro', texto: e.message })
    } finally {
      setCancelando(false)
      setAlvo(null)
      setMotivo('')
    }
  }

  if (!token) {
    return (
      <div className="pagina-eventos">
        <p>
          Você precisa <Link to="/login">entrar</Link> para ver suas inscrições.
        </p>
      </div>
    )
  }

  return (
    <div className="pagina-eventos">
      {toast && <div className={`toast ${toast.tipo}`}>{toast.texto}</div>}

      <div className="cabecalho-dashboard">
        <h1>Minhas inscrições</h1>
        <Link to="/mural">
          <button type="button">Ver mural</button>
        </Link>
      </div>

      {carregando && <p>Carregando...</p>}
      {erro && <div className="form-error">{erro}</div>}
      {!carregando && !erro && inscricoes.length === 0 && <p>Você ainda não tem inscrições.</p>}

      <div className="lista-eventos">
        {inscricoes.map((inscricao) => {
          const canceladaPeloOrganizador =
            inscricao.status === 'cancelada' &&
            inscricao.cancelada_por_id &&
            inscricao.cancelada_por_id === inscricao.evento?.organizador_id
          const ehDoProprioAtleta = inscricao.atleta_id === user.id

          return (
            <div className="card-evento" key={inscricao.id}>
              <div>
                <h3>{inscricao.evento?.nome}</h3>
                <span className={`badge-status ${inscricao.status}`}>{inscricao.status}</span>
                {!ehDoProprioAtleta && inscricao.atleta && <p>Atleta: {inscricao.atleta.name}</p>}
                <p>Modalidade: {inscricao.modalidade?.nome}</p>
                <p>Categoria: {inscricao.categoria_peso?.nome}</p>
                <p>Inscrição feita em: {formatarData(inscricao.data_inscricao)}</p>

                {inscricao.status === 'pendente' && (
                  <p>Aguardando o organizador confirmar o pagamento.</p>
                )}

                {inscricao.status === 'cancelada' && (
                  <div
                    className={
                      canceladaPeloOrganizador
                        ? 'aviso-cancelamento-organizador'
                        : 'aviso-cancelamento'
                    }
                  >
                    <p>
                      {canceladaPeloOrganizador
                        ? 'Cancelada pelo organizador. '
                        : `Cancelada por ${inscricao.cancelada_por?.name || 'você'}. `}
                      {inscricao.motivo_cancelamento && `Motivo: ${inscricao.motivo_cancelamento}`}
                    </p>
                  </div>
                )}
              </div>

              {inscricao.status !== 'cancelada' && (
                <div className="acoes-card">
                  <button
                    type="button"
                    className="botao-excluir"
                    onClick={() => setAlvo(inscricao)}
                  >
                    Cancelar inscrição
                  </button>
                </div>
              )}
            </div>
          )
        })}
      </div>

      {alvo && (
        <div className="overlay-modal">
          <div className="modal-form">
            <h2>Cancelar inscrição</h2>
            <p>
              Cancelar a inscrição em <strong>{alvo.evento?.nome}</strong>?
            </p>
            <div className="form-field">
              <label htmlFor="motivo-cancelamento">Motivo (opcional)</label>
              <textarea
                id="motivo-cancelamento"
                rows={3}
                value={motivo}
                onChange={(e) => setMotivo(e.target.value)}
              />
            </div>
            <div className="acoes-modal">
              <button
                type="button"
                onClick={() => {
                  setAlvo(null)
                  setMotivo('')
                }}
                disabled={cancelando}
              >
                Voltar
              </button>
              <button
                type="button"
                className="botao-confirmar"
                onClick={confirmarCancelamento}
                disabled={cancelando}
              >
                {cancelando ? 'Cancelando...' : 'Confirmar cancelamento'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
