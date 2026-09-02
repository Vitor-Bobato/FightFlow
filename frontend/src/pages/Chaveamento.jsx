import { useEffect, useMemo, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import LutaCard from '../components/LutaCard'
import '../styles/forms.css'
import '../styles/eventos.css'
import '../styles/chaveamento.css'

const MOTIVO_ESPERA = {
  sozinho_na_categoria: 'Sozinho na categoria',
  cartel_incompativel: 'Cartel incompatível com os outros do grupo',
  sem_par_disponivel: 'Sem par disponível nesta rodada',
}

const POLL_INTERVALO_MS = 2000
const POLL_TENTATIVAS_MAX = 60

function formatarData(valorIso) {
  if (!valorIso) return ''
  return new Date(valorIso).toLocaleString('pt-BR')
}

// Cartel exibido no formato vitórias-derrotas (ver DECISOES.md, RF03).
function cartel(atleta) {
  if (!atleta) return ''
  return `${atleta.vitorias}-${atleta.derrotas}`
}

// Agrupa as opções de inscrição por sexo, para os selects da luta casada
// deixarem óbvio quem pode enfrentar quem.
function agruparPorSexo(opcoes) {
  return [
    { sexo: 'masculino', label: 'Masculino' },
    { sexo: 'feminino', label: 'Feminino' },
  ]
    .map((g) => ({ ...g, itens: opcoes.filter((o) => o.sexo === g.sexo) }))
    .filter((g) => g.itens.length > 0)
}

export default function Chaveamento() {
  const { id } = useParams()
  const { token } = useAuth()

  const [carregando, setCarregando] = useState(Boolean(token))
  const [erro, setErro] = useState('')
  const [evento, setEvento] = useState(null)
  const [inscricoes, setInscricoes] = useState([])
  const [resultado, setResultado] = useState(null)
  const [toast, setToast] = useState(null)

  const [disparando, setDisparando] = useState(false)
  const [pollEstourou, setPollEstourou] = useState(false)
  const [confirmarRefazer, setConfirmarRefazer] = useState(false)

  const [formCasadaAberto, setFormCasadaAberto] = useState(false)
  const [inscA, setInscA] = useState('')
  const [inscB, setInscB] = useState('')
  const [modalidadeCasada, setModalidadeCasada] = useState('')
  const [salvandoCasada, setSalvandoCasada] = useState(false)
  const [errosCasada, setErrosCasada] = useState({})
  const [confirmarCasada, setConfirmarCasada] = useState(null)

  const [lutaParaRemover, setLutaParaRemover] = useState(null)
  const [removendo, setRemovendo] = useState(false)

  const status = resultado?.chaveamento_status
  const confirmadas = inscricoes.length

  useEffect(() => {
    if (!token) return
    Promise.all([
      api.buscarEvento(id, token),
      api.inscricoesDoEvento(id, token),
      api.statusChaveamento(id, token),
    ])
      .then(([ev, listaInscricoes, res]) => {
        setEvento(ev)
        setInscricoes(listaInscricoes.filter((i) => i.status === 'confirmada'))
        setResultado(res)
      })
      .catch((e) => setErro(e.status === 403 ? 'Só o organizador dono do evento vê o chaveamento.' : e.message))
      .finally(() => setCarregando(false))
  }, [id, token])

  useEffect(() => {
    if (status !== 'processando') return

    let tentativas = 0
    const temporizador = setInterval(() => {
      tentativas += 1
      if (tentativas > POLL_TENTATIVAS_MAX) {
        clearInterval(temporizador)
        setPollEstourou(true)
        return
      }
      api
        .statusChaveamento(id, token)
        .then((res) => setResultado(res))
        .catch(() => {})
    }, POLL_INTERVALO_MS)

    return () => clearInterval(temporizador)
  }, [status, id, token])

  useEffect(() => {
    if (!toast) return
    const temporizador = setTimeout(() => setToast(null), 3500)
    return () => clearTimeout(temporizador)
  }, [toast])

  const inscricoesEmLuta = useMemo(() => {
    const ids = new Set()
    for (const luta of resultado?.lutas || []) {
      if (luta.atleta_a?.inscricao_id) ids.add(luta.atleta_a.inscricao_id)
      if (luta.atleta_b?.inscricao_id) ids.add(luta.atleta_b.inscricao_id)
    }
    return ids
  }, [resultado])

  const opcoesInscricao = useMemo(
    () =>
      inscricoes.map((i) => ({
        id: i.id,
        sexo: i.atleta?.sexo,
        rotulo:
          `${i.atleta?.name} · ${i.categoria_peso?.nome}` +
          (inscricoesEmLuta.has(i.id) ? ' · já em outra luta' : ''),
      })),
    [inscricoes, inscricoesEmLuta],
  )

  const sexoAtletaA = opcoesInscricao.find((o) => String(o.id) === inscA)?.sexo

  function recarregarStatus() {
    return api.statusChaveamento(id, token).then(setResultado)
  }

  function aplicarLutaAtualizada(luta) {
    setResultado((r) => ({
      ...r,
      lutas: r.lutas.map((l) => (l.id === luta.id ? luta : l)),
    }))
  }

  async function disparar() {
    setDisparando(true)
    setPollEstourou(false)
    try {
      await api.gerarChaveamento(id, token)
      setResultado((r) => ({ ...r, chaveamento_status: 'processando', chaveamento_erro: null }))
    } catch (e) {
      const mensagem = e.status === 422 ? e.errors?.inscricoes?.[0] || e.message : e.message
      setToast({ tipo: 'erro', texto: mensagem })
    } finally {
      setDisparando(false)
      setConfirmarRefazer(false)
    }
  }

  function criarCasada(event) {
    event.preventDefault()
    // Luta casada pode reusar atleta já pareado (decisão de 2026-08-28), mas o
    // organizador precisa confirmar que a escolha é proposital.
    const jaEmLuta = [inscA, inscB]
      .map((v) => inscricoes.find((i) => String(i.id) === v))
      .filter((i) => i && inscricoesEmLuta.has(i.id))
      .map((i) => i.atleta?.name)
    if (jaEmLuta.length > 0) {
      setConfirmarCasada(jaEmLuta)
      return
    }
    enviarCasada()
  }

  async function enviarCasada() {
    setConfirmarCasada(null)
    setErrosCasada({})
    setSalvandoCasada(true)
    try {
      await api.criarLutaCasada(
        id,
        {
          inscricao_a_id: Number(inscA),
          inscricao_b_id: Number(inscB),
          modalidade_id: Number(modalidadeCasada),
        },
        token,
      )
      await recarregarStatus()
      setInscA('')
      setInscB('')
      setModalidadeCasada('')
      setFormCasadaAberto(false)
      setToast({ tipo: 'sucesso', texto: 'Luta casada adicionada.' })
    } catch (e) {
      if (e.status === 422 && e.errors) setErrosCasada(e.errors)
      else setToast({ tipo: 'erro', texto: e.message })
    } finally {
      setSalvandoCasada(false)
    }
  }

  async function confirmarRemocao() {
    setRemovendo(true)
    try {
      await api.removerLuta(lutaParaRemover.id, token)
      await recarregarStatus()
      setToast({ tipo: 'sucesso', texto: 'Luta casada removida.' })
    } catch (e) {
      setToast({ tipo: 'erro', texto: e.message })
    } finally {
      setRemovendo(false)
      setLutaParaRemover(null)
    }
  }

  const erroCasadaDe = (campo) => errosCasada[campo]?.[0]

  if (!token) {
    return (
      <div className="pagina-eventos">
        <p>
          Você precisa <Link to="/login">entrar</Link> para ver o chaveamento.
        </p>
      </div>
    )
  }

  return (
    <div className="pagina-eventos">
      {toast && <div className={`toast ${toast.tipo}`}>{toast.texto}</div>}

      <div className="cabecalho-dashboard">
        <h1>Chaveamento</h1>
        <Link to="/dashboard">
          <button type="button">Voltar aos eventos</button>
        </Link>
      </div>

      {evento && <p className="subtitulo-evento">{evento.nome}</p>}

      {carregando && <p>Carregando...</p>}
      {erro && <div className="form-error">{erro}</div>}

      {!carregando && !erro && resultado && (
        <>
          <div className="painel-status">
            {status === 'nao_gerado' && (
              <>
                <p>O chaveamento ainda não foi gerado para este evento.</p>
                <button type="button" onClick={disparar} disabled={disparando || confirmadas < 2}>
                  {disparando ? 'Enviando...' : 'Gerar chaveamento'}
                </button>
                {confirmadas < 2 && (
                  <span className="dica">Precisa de ao menos 2 inscrições confirmadas ({confirmadas} agora).</span>
                )}
              </>
            )}

            {status === 'processando' && (
              <>
                <p className="processando">Gerando o chaveamento, aguarde...</p>
                {pollEstourou && (
                  <div className="aviso-cancelamento">
                    <p>Está demorando mais que o esperado.</p>
                    <button type="button" onClick={recarregarStatus}>
                      Verificar de novo
                    </button>
                  </div>
                )}
              </>
            )}

            {status === 'erro' && (
              <>
                <div className="form-error">
                  Falha ao gerar o chaveamento: {resultado.chaveamento_erro || 'erro desconhecido'}
                </div>
                <button type="button" onClick={disparar} disabled={disparando}>
                  {disparando ? 'Enviando...' : 'Tentar de novo'}
                </button>
              </>
            )}

            {status === 'concluido' && (
              <>
                <p>Chaveamento gerado em {formatarData(resultado.chaveamento_gerado_em)}.</p>
                <button type="button" onClick={() => setConfirmarRefazer(true)} disabled={disparando}>
                  Refazer chaveamento
                </button>
              </>
            )}
          </div>

          <div className="cabecalho-secao">
            <h2>Lutas ({resultado.lutas.length})</h2>
            <button
              type="button"
              onClick={() => {
                setFormCasadaAberto((v) => !v)
                setConfirmarCasada(null)
              }}
            >
              {formCasadaAberto ? 'Fechar' : 'Adicionar luta casada'}
            </button>
          </div>

          {formCasadaAberto && (
            <form className="form-casada" onSubmit={criarCasada}>
              <p className="dica">
                A luta casada é um par montado por você, fora do algoritmo. Ignora categoria de peso e cartel,
                exige só o mesmo sexo e uma modalidade do evento. Depois de escolher o Atleta A, o Atleta B
                mostra só quem pode enfrentá-lo.
              </p>
              {erroCasadaDe('inscricoes') && <div className="form-error">{erroCasadaDe('inscricoes')}</div>}

              <div className="form-field">
                <label htmlFor="casada-a">Atleta A</label>
                <select
                  id="casada-a"
                  value={inscA}
                  onChange={(e) => {
                    setInscA(e.target.value)
                    setInscB('')
                  }}
                  required
                >
                  <option value="" disabled>
                    Selecione
                  </option>
                  {agruparPorSexo(opcoesInscricao).map((grupo) => (
                    <optgroup key={grupo.sexo} label={grupo.label}>
                      {grupo.itens.map((o) => (
                        <option key={o.id} value={o.id}>
                          {o.rotulo}
                        </option>
                      ))}
                    </optgroup>
                  ))}
                </select>
                {erroCasadaDe('inscricao_a_id') && (
                  <span className="field-error">{erroCasadaDe('inscricao_a_id')}</span>
                )}
              </div>

              <div className="form-field">
                <label htmlFor="casada-b">Atleta B</label>
                <select id="casada-b" value={inscB} onChange={(e) => setInscB(e.target.value)} required>
                  <option value="" disabled>
                    {inscA ? 'Selecione' : 'Escolha o Atleta A primeiro'}
                  </option>
                  {agruparPorSexo(
                    opcoesInscricao.filter(
                      (o) => String(o.id) !== inscA && (!sexoAtletaA || o.sexo === sexoAtletaA),
                    ),
                  ).map((grupo) => (
                    <optgroup key={grupo.sexo} label={grupo.label}>
                      {grupo.itens.map((o) => (
                        <option key={o.id} value={o.id}>
                          {o.rotulo}
                        </option>
                      ))}
                    </optgroup>
                  ))}
                </select>
                {erroCasadaDe('inscricao_b_id') && (
                  <span className="field-error">{erroCasadaDe('inscricao_b_id')}</span>
                )}
              </div>

              <div className="form-field">
                <label htmlFor="casada-modalidade">Modalidade</label>
                <select
                  id="casada-modalidade"
                  value={modalidadeCasada}
                  onChange={(e) => setModalidadeCasada(e.target.value)}
                  required
                >
                  <option value="" disabled>
                    Selecione
                  </option>
                  {(evento?.modalidades || []).map((m) => (
                    <option key={m.id} value={m.id}>
                      {m.nome}
                    </option>
                  ))}
                </select>
                {erroCasadaDe('modalidade_id') && (
                  <span className="field-error">{erroCasadaDe('modalidade_id')}</span>
                )}
              </div>

              <div className="acoes-modal">
                <button type="submit" className="botao-confirmar" disabled={salvandoCasada}>
                  {salvandoCasada ? 'Salvando...' : 'Adicionar'}
                </button>
              </div>
            </form>
          )}

          {resultado.lutas.length === 0 ? (
            <p>Nenhuma luta ainda.</p>
          ) : (
            <div className="lista-lutas">
              {resultado.lutas.map((luta) => (
                <LutaCard
                  key={luta.id}
                  luta={luta}
                  token={token}
                  onAtualizada={aplicarLutaAtualizada}
                  onRemover={setLutaParaRemover}
                  onErro={(texto) => setToast({ tipo: 'erro', texto })}
                />
              ))}
            </div>
          )}

          {resultado.lista_espera.length > 0 && (
            <>
              <h2>Lista de espera ({resultado.lista_espera.length})</h2>
              <ul className="lista-espera">
                {resultado.lista_espera.map((item) => (
                  <li key={item.inscricao_id}>
                    <strong>{item.atleta?.nome}</strong> <small>({cartel(item.atleta)})</small>
                    <span className="espera-grupo">
                      {[item.modalidade?.nome, item.categoria_peso?.nome].filter(Boolean).join(' · ')}
                    </span>
                    <span className="motivo">{MOTIVO_ESPERA[item.motivo] || item.motivo}</span>
                  </li>
                ))}
              </ul>
            </>
          )}
        </>
      )}

      {confirmarRefazer && (
        <div className="overlay-modal">
          <div className="modal-confirmacao">
            <p>
              Refazer o chaveamento apaga as lutas geradas pelo algoritmo e a lista de espera, e roda de novo
              com as inscrições confirmadas atuais. As lutas casadas são mantidas.
            </p>
            <div className="acoes-modal">
              <button type="button" onClick={() => setConfirmarRefazer(false)} disabled={disparando}>
                Voltar
              </button>
              <button type="button" className="botao-confirmar" onClick={disparar} disabled={disparando}>
                {disparando ? 'Enviando...' : 'Refazer'}
              </button>
            </div>
          </div>
        </div>
      )}

      {confirmarCasada && (
        <div className="overlay-modal">
          <div className="modal-confirmacao">
            <p>
              {confirmarCasada.length === 1 ? (
                <>
                  <strong>{confirmarCasada[0]}</strong> já tem uma luta marcada neste chaveamento.
                </>
              ) : (
                <>
                  <strong>{confirmarCasada[0]}</strong> e <strong>{confirmarCasada[1]}</strong> já têm lutas
                  marcadas neste chaveamento.
                </>
              )}{' '}
              Tem certeza de que quer incluir {confirmarCasada.length === 1 ? 'esse atleta' : 'esses atletas'} em
              mais uma luta casada?
            </p>
            <div className="acoes-modal">
              <button type="button" onClick={() => setConfirmarCasada(null)} disabled={salvandoCasada}>
                Voltar
              </button>
              <button
                type="button"
                className="botao-confirmar"
                onClick={enviarCasada}
                disabled={salvandoCasada}
              >
                {salvandoCasada ? 'Salvando...' : 'Adicionar mesmo assim'}
              </button>
            </div>
          </div>
        </div>
      )}

      {lutaParaRemover && (
        <div className="overlay-modal">
          <div className="modal-confirmacao">
            <p>
              Remover a luta casada entre <strong>{lutaParaRemover.atleta_a?.nome}</strong> e{' '}
              <strong>{lutaParaRemover.atleta_b?.nome}</strong>?
            </p>
            <div className="acoes-modal">
              <button type="button" onClick={() => setLutaParaRemover(null)} disabled={removendo}>
                Voltar
              </button>
              <button
                type="button"
                className="botao-confirmar"
                onClick={confirmarRemocao}
                disabled={removendo}
              >
                {removendo ? 'Removendo...' : 'Remover'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
