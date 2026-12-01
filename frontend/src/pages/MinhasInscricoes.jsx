import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import HistoricoEventos from '../components/HistoricoEventos'
import { formatarData, formatarDataHora } from '../utils/datas'
import { legendaCartel } from '../utils/formato'
import '../styles/minhas-inscricoes.css'

const SELO_INSCRICAO = {
  confirmada: { classe: 'ff-selo ff-selo--ok', rotulo: 'Confirmada' },
  pendente: { classe: 'ff-selo ff-selo--espera', rotulo: 'Pendente' },
  cancelada: { classe: 'ff-selo ff-selo--perigo', rotulo: 'Cancelada' },
}

// Só quem compete tem histórico próprio: o perfil do atleta (/atletas/{id})
// existe apenas para competidor e competidor + responsável.
const TIPOS_QUE_COMPETEM = ['competidor', 'competidor_responsavel']
const TIPOS_COM_ATLETAS = ['responsavel', 'competidor_responsavel']
const TODOS = 'todos'

function CartaoInscricao({ inscricao, userId, onCancelar }) {
  const canceladaPeloOrganizador =
    inscricao.status === 'cancelada' &&
    inscricao.cancelada_por_id &&
    inscricao.cancelada_por_id === inscricao.evento?.organizador_id
  const ehDoProprioAtleta = inscricao.atleta_id === userId
  const selo = SELO_INSCRICAO[inscricao.status]
  // depois do evento a inscrição vira registro e não se cancela mais
  const encerrado = Boolean(inscricao.evento?.ja_ocorreu)

  return (
    <article className={`ff-card mi-card${canceladaPeloOrganizador ? ' mi-card--organizador' : ''}`}>
      <div className="mi-card-corpo">
        <div className="mi-card-selos">
          {selo && <span className={selo.classe}>{selo.rotulo}</span>}
          {encerrado && <span className="ff-selo ff-selo--encerrado">Encerrado</span>}
        </div>
        <h3>{inscricao.evento?.nome}</h3>
        <div className="mi-meta">
          {!ehDoProprioAtleta && inscricao.atleta && <span>Atleta: {inscricao.atleta.name}</span>}
          <span>Modalidade: {inscricao.modalidade?.nome}</span>
          <span>Categoria: {inscricao.categoria_peso?.nome}</span>
          <span>Data do evento: {formatarData(inscricao.evento?.data_inicio)}</span>
          <span>Inscrição feita em: {formatarDataHora(inscricao.data_inscricao)}</span>
        </div>

        {inscricao.status === 'pendente' && (
          <p className="mi-nota">Aguardando o organizador confirmar o pagamento.</p>
        )}

        {canceladaPeloOrganizador && (
          <blockquote className="mi-citacao">
            <span className="mi-citacao-quem">O organizador cancelou esta inscrição.</span>
            {inscricao.motivo_cancelamento ? `“${inscricao.motivo_cancelamento}”` : 'Sem motivo informado.'}
          </blockquote>
        )}

        {inscricao.status === 'cancelada' && !canceladaPeloOrganizador && (
          <div className="mi-aviso">
            Cancelada por {inscricao.cancelada_por?.name || 'você'}.
            {inscricao.motivo_cancelamento && ` Motivo: ${inscricao.motivo_cancelamento}`}
          </div>
        )}
      </div>

      {inscricao.status !== 'cancelada' && !encerrado && (
        <div className="mi-acoes">
          <button type="button" className="ff-btn ff-btn--perigo" onClick={() => onCancelar(inscricao)}>
            Cancelar inscrição
          </button>
        </div>
      )}
    </article>
  )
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
  const [perfil, setPerfil] = useState(null)
  const [erroPerfil, setErroPerfil] = useState('')
  const [atletas, setAtletas] = useState(null)
  const [erroAtletas, setErroAtletas] = useState('')
  const [filtroAtleta, setFiltroAtleta] = useState(TODOS)

  const compete = TIPOS_QUE_COMPETEM.includes(user?.tipo_conta)
  const temAtletas = TIPOS_COM_ATLETAS.includes(user?.tipo_conta)
  const mostrarProprias = compete || !temAtletas
  const listaPronta = !carregando && !erro
  const proprias = inscricoes.filter((i) => i.atleta_id === user?.id)
  const dosAtletas = inscricoes.filter((i) => i.atleta_id !== user?.id)
  // As opções do filtro saem das inscrições, e não da lista de vinculados,
  // para não esconder a inscrição de um atleta que deixou de estar vinculado.
  const atletasInscritos = [
    ...new Map(dosAtletas.map((i) => [String(i.atleta_id), i.atleta?.name ?? 'Atleta'])).entries(),
  ].sort((a, b) => a[1].localeCompare(b[1], 'pt-BR'))
  const filtradas =
    filtroAtleta === TODOS ? dosAtletas : dosAtletas.filter((i) => String(i.atleta_id) === filtroAtleta)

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

  // O histórico vem do mesmo endpoint do perfil público, que já entrega o
  // cartel e as lutas agrupadas por evento com o resultado de cada uma.
  useEffect(() => {
    if (!compete || !user?.id) return undefined
    let vivo = true
    api
      .perfilAtleta(user.id)
      .then((resposta) => vivo && setPerfil(resposta.data))
      .catch((e) => vivo && setErroPerfil(e.message))
    return () => {
      vivo = false
    }
  }, [compete, user?.id])

  useEffect(() => {
    if (!temAtletas || !token) return undefined
    let vivo = true
    api
      .atletasVinculados(token)
      .then((lista) => vivo && setAtletas(lista))
      .catch((e) => vivo && setErroAtletas(e.message))
    return () => {
      vivo = false
    }
  }, [temAtletas, token])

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
      <div className="mi-pagina">
        <p>
          Você precisa <Link to="/login">entrar</Link> para ver suas inscrições.
        </p>
      </div>
    )
  }

  return (
    <div className="mi-pagina">
      {toast && (
        <div
          role="status"
          className={`ff-toast mi-toast ${toast.tipo === 'sucesso' ? 'ff-toast--ok' : 'ff-toast--perigo'}`}
        >
          {toast.texto}
        </div>
      )}

      <div className="mi-cabecalho">
        <h1>Minhas inscrições</h1>
        <Link to="/mural" className="ff-btn ff-btn--secundario">
          Ver mural
        </Link>
      </div>

      {temAtletas && (
        <section className="mi-atletas">
          <div className="mi-secao-titulo">
            <h2>Meus atletas</h2>
            <span className="ff-kicker">O cartel de cada atleta vinculado a você</span>
          </div>

          {erroAtletas && <div className="ff-erro">{erroAtletas}</div>}

          {!erroAtletas && !atletas && (
            <p className="mi-carregando">
              <span className="ff-spinner" aria-hidden="true" /> Carregando…
            </p>
          )}

          {atletas?.length === 0 && (
            <div className="ff-vazio">
              <p>Nenhum atleta está vinculado a você ainda.</p>
            </div>
          )}

          {atletas?.length > 0 && (
            <>
              <div className="ff-grade">
                {atletas.map((atleta) => (
                  <article className="ff-card mi-atleta" key={atleta.id}>
                    <h3>{atleta.name}</h3>
                    <div className="mi-atleta-cartel">
                      <span className="ff-cartel">
                        {atleta.cartel.vitorias}-{atleta.cartel.derrotas}-{atleta.cartel.empates}
                      </span>
                      <span className="mi-atleta-legenda">{legendaCartel(atleta.cartel)}</span>
                    </div>
                    <Link to={`/atletas/${atleta.id}`} className="ff-btn ff-btn--secundario">
                      Ver perfil e lutas
                    </Link>
                  </article>
                ))}
              </div>
              <p className="mi-nota-cartel">O cartel conta só as lutas registradas no FightFlow.</p>
            </>
          )}
        </section>
      )}

      {carregando && (
        <p className="mi-carregando">
          <span className="ff-spinner" aria-hidden="true" /> Carregando…
        </p>
      )}
      {erro && <div className="ff-erro">{erro}</div>}

      {listaPronta && mostrarProprias && (
        <section className="mi-inscricoes">
          <div className="mi-secao-titulo">
            <h2>Inscrições</h2>
            <span className="ff-kicker">Eventos em que você está inscrito</span>
          </div>

          {proprias.length === 0 ? (
            <div className="ff-vazio">
              <p>Você ainda não tem inscrições.</p>
              <Link to="/mural" className="ff-btn ff-btn--primario">
                Ver o mural
              </Link>
            </div>
          ) : (
            <div className="mi-lista ff-grade">
              {proprias.map((inscricao) => (
                <CartaoInscricao key={inscricao.id} inscricao={inscricao} userId={user.id} onCancelar={setAlvo} />
              ))}
            </div>
          )}
        </section>
      )}

      {listaPronta && temAtletas && (
        <section className="mi-inscricoes">
          <div className="mi-secao-titulo">
            <h2>Inscrições dos meus atletas</h2>
            <span className="ff-kicker">Eventos em que os atletas vinculados a você estão inscritos</span>
          </div>

          {atletasInscritos.length > 1 && (
            <div className="mi-filtro">
              <div className="ff-seg" role="group" aria-label="Mostrar as inscrições de">
                <button
                  type="button"
                  aria-pressed={filtroAtleta === TODOS}
                  onClick={() => setFiltroAtleta(TODOS)}
                >
                  Todos
                </button>
                {atletasInscritos.map(([id, nome]) => (
                  <button
                    key={id}
                    type="button"
                    aria-pressed={filtroAtleta === id}
                    onClick={() => setFiltroAtleta(id)}
                  >
                    {nome}
                  </button>
                ))}
              </div>
            </div>
          )}

          {dosAtletas.length === 0 ? (
            <div className="ff-vazio">
              <p>Nenhum dos seus atletas tem inscrição ainda.</p>
              <Link to="/mural" className="ff-btn ff-btn--primario">
                Ver o mural
              </Link>
            </div>
          ) : (
            <div className="mi-lista ff-grade">
              {filtradas.map((inscricao) => (
                <CartaoInscricao key={inscricao.id} inscricao={inscricao} userId={user.id} onCancelar={setAlvo} />
              ))}
            </div>
          )}
        </section>
      )}

      {compete && (
        <section className="mi-historico">
          <div className="mi-secao-titulo">
            <h2>Histórico de eventos</h2>
            <span className="ff-kicker">Eventos que você já disputou, com o resultado de cada luta</span>
          </div>

          {erroPerfil && <div className="ff-erro">{erroPerfil}</div>}

          {!erroPerfil && !perfil && (
            <p className="mi-carregando">
              <span className="ff-spinner" aria-hidden="true" /> Carregando…
            </p>
          )}

          {perfil && (
            <>
              <div className="mi-cartel">
                <span className="ff-cartel mi-cartel-placa">
                  {perfil.cartel.vitorias}-{perfil.cartel.derrotas}-{perfil.cartel.empates}
                </span>
                <dl className="mi-cartel-detalhe">
                  <div>
                    <dd className="ff-num">{perfil.cartel.vitorias}</dd>
                    <dt className="ff-kicker">Vitórias</dt>
                  </div>
                  <div>
                    <dd className="ff-num">{perfil.cartel.derrotas}</dd>
                    <dt className="ff-kicker">Derrotas</dt>
                  </div>
                  <div>
                    <dd className="ff-num">{perfil.cartel.empates}</dd>
                    <dt className="ff-kicker">Empates</dt>
                  </div>
                </dl>
                <Link to={`/atletas/${user.id}`} className="mi-cartel-link">
                  Ver meu perfil público
                </Link>
              </div>

              <HistoricoEventos
                eventos={perfil.eventos}
                vazio={
                  <>
                    Você ainda não tem resultado em nenhum evento{' '}
                    <strong>que já aconteceu</strong>. As lutas aparecem aqui depois que o evento
                    termina e o organizador registra o resultado.
                  </>
                }
              />
            </>
          )}
        </section>
      )}

      {alvo && (
        <div className="ff-backdrop">
          <div className="ff-modal" role="dialog" aria-modal="true" aria-labelledby="mi-cancelar-titulo">
            <h2 id="mi-cancelar-titulo">Cancelar inscrição</h2>
            <p>
              Cancelar a inscrição em <strong>{alvo.evento?.nome}</strong>?
            </p>
            <div className="ff-field">
              <label htmlFor="motivo-cancelamento">Motivo (opcional)</label>
              <textarea
                id="motivo-cancelamento"
                rows={3}
                value={motivo}
                onChange={(e) => setMotivo(e.target.value)}
              />
              <span className="ff-ajuda">O organizador vê o motivo. Deixe em branco se preferir.</span>
            </div>
            <div className="ff-modal-acoes">
              <button
                type="button"
                className="ff-btn ff-btn--secundario"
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
                className="ff-btn ff-btn--perigo-solido"
                onClick={confirmarCancelamento}
                disabled={cancelando}
              >
                {cancelando ? 'Cancelando…' : 'Confirmar cancelamento'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
