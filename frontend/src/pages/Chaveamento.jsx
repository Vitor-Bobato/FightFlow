import { useEffect, useMemo, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import BotaoVoltar from '../components/BotaoVoltar'
import { api } from '../services/api'
import LutaCard from '../components/LutaCard'
import ModalEditarLuta from '../components/ModalEditarLuta'
import { formatarDataHora, inputLocalParaIso, isoParaInputLocal } from '../utils/datas'
import { cartel } from '../utils/formato'
import '../styles/chaveamento.css'

const MOTIVO_ESPERA = {
  sozinho_na_categoria: 'Sozinho na categoria',
  cartel_incompativel: 'Cartel incompatível com o grupo',
  sem_par_disponivel: 'Sem par disponível nesta rodada',
}

const STATUS_CLASSE = {
  nao_gerado: 'chav-status--nao-gerado',
  processando: 'chav-status--processando',
  erro: 'chav-status--erro',
  concluido: 'chav-status--concluido',
}

const STATUS_VERBO = {
  nao_gerado: 'Não gerado',
  processando: 'Processando',
  erro: 'Erro',
  concluido: 'Concluído',
}

const POLL_INTERVALO_MS = 2000
// Um pouco além do limite que o backend usa para dar um chaveamento como
// travado (matchmaking.travado_apos, 120 s). Assim a própria consulta seguinte
// já traz o estado de erro e a tela sai sozinha do "processando".
const POLL_TENTATIVAS_MAX = 90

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

// A mensagem de erro do backend vem com ponto final, e a frase da tela põe
// outro logo em seguida. Sem isto sai "tente de novo.. Nada no chaveamento".
function semPontoFinal(texto) {
  return (texto || '').trim().replace(/\.$/, '')
}

export default function Chaveamento() {
  const { id } = useParams()
  const { token } = useAuth()
  const [carregando, setCarregando] = useState(Boolean(token))
  const [erro, setErro] = useState('')
  const [evento, setEvento] = useState(null)
  const [inscricoes, setInscricoes] = useState([])
  const [todasInscricoes, setTodasInscricoes] = useState([])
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

  const [publicando, setPublicando] = useState(false)

  const [travando, setTravando] = useState(false)
  const [confirmarDestravar, setConfirmarDestravar] = useState(false)
  const [reabrirAberto, setReabrirAberto] = useState(false)
  const [novaDataFim, setNovaDataFim] = useState('')
  const [reabrindo, setReabrindo] = useState(false)
  const [erroReabrir, setErroReabrir] = useState('')
  const [lutaParaEditar, setLutaParaEditar] = useState(null)

  const status = resultado?.chaveamento_status
  const confirmadas = inscricoes.length
  const semChaveamento = status === 'nao_gerado' || status === 'erro'
  // Depois que o evento acontece o card está fechado: sai tudo que mudaria quem
  // luta com quem (gerar, refazer, acrescentar e remover luta). Confirmar,
  // cancelar, divulgar e registrar resultado continuam.
  const cardFechado = Boolean(evento?.ja_ocorreu)
  // Travado, o card está congelado: nada que mude quem luta com quem aparece
  // na tela, e o backend recusa de qualquer jeito. Registrar resultado,
  // divulgar e reabrir inscrições continuam, por não mexerem na composição.
  const travado = Boolean(resultado?.chaveamento_travado)
  const janelaFechada = resultado?.inscricoes_abertas === false

  useEffect(() => {
    if (!token) return
    Promise.all([
      api.buscarEvento(id, token),
      api.inscricoesDoEvento(id, token),
      api.statusChaveamento(id, token),
    ])
      .then(([ev, listaInscricoes, res]) => {
        setEvento(ev)
        setTodasInscricoes(listaInscricoes)
        // `inscricoes` alimenta o formulário de luta casada, que só aceita
        // confirmadas. A lista completa vive em `todasInscricoes`.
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

  // Os três estados que uma inscrição assume, na ordem em que importam para o
  // organizador decidir se já dá para gerar o chaveamento.
  const gruposInscricao = useMemo(() => {
    const definicao = [
      { status: 'confirmada', titulo: 'Confirmadas', selo: 'ff-selo--ok', nota: 'Só estas entram no chaveamento.' },
      { status: 'pendente', titulo: 'Pendentes de pagamento', selo: 'ff-selo--espera', nota: 'Ficam de fora até o pagamento ser confirmado.' },
      { status: 'cancelada', titulo: 'Canceladas', selo: 'ff-selo--perigo', nota: '' },
    ]
    return definicao
      .map((g) => ({ ...g, itens: todasInscricoes.filter((i) => i.status === g.status) }))
      .filter((g) => g.itens.length > 0)
  }, [todasInscricoes])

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
      setResultado((r) => ({
        ...r,
        chaveamento_status: 'processando',
        chaveamento_erro: null,
        // Refazer o chaveamento tira o card do ar; o backend faz o mesmo.
        chaveamento_publicado: false,
        chaveamento_publicado_em: null,
      }))
    } catch (e) {
      const mensagem = e.status === 422 ? e.errors?.inscricoes?.[0] || e.message : e.message
      setToast({ tipo: 'erro', texto: mensagem })
    } finally {
      setDisparando(false)
      setConfirmarRefazer(false)
    }
  }

  async function alternarPublicacao(publicado) {
    setPublicando(true)
    try {
      const res = await api.publicarChaveamento(id, publicado, token)
      setResultado((r) => ({ ...r, ...res }))
      setToast({
        tipo: 'ok',
        texto: publicado ? 'Chaveamento divulgado.' : 'Chaveamento tirado do ar.',
      })
    } catch (e) {
      setToast({ tipo: 'erro', texto: e.errors?.publicado?.[0] || e.message })
    } finally {
      setPublicando(false)
    }
  }

  async function alternarTrava(travar) {
    setTravando(true)
    try {
      const res = await api.travarChaveamento(id, travar, token)
      setResultado((r) => ({ ...r, ...res }))
      setToast({
        tipo: 'ok',
        texto: travar
          ? 'Chaveamento travado. As lutas não podem mais ser alteradas.'
          : 'Chaveamento destravado.',
      })
    } catch (e) {
      setToast({ tipo: 'erro', texto: e.errors?.travado?.[0] || e.message })
    } finally {
      setTravando(false)
      setConfirmarDestravar(false)
    }
  }

  async function enviarReabertura(event) {
    event.preventDefault()
    setErroReabrir('')
    setReabrindo(true)
    try {
      // O input datetime-local devolve hora local sem fuso; converter na ida
      // é o que evita o deslocamento de 3 horas (GOTCHAS, armadilha 23).
      const res = await api.reabrirInscricoes(id, inputLocalParaIso(novaDataFim), token)
      setResultado((r) => ({ ...r, ...res }))
      setReabrirAberto(false)
      setNovaDataFim('')
      setToast({ tipo: 'sucesso', texto: 'Inscrições reabertas.' })
    } catch (e) {
      setErroReabrir(e.errors?.inscricoes_fim?.[0] || e.errors?.evento?.[0] || e.message)
    } finally {
      setReabrindo(false)
    }
  }

  // Atalhos de prazo: reabrir é para resolver imprevisto de véspera, então os
  // prazos curtos são os que importam.
  function prazoEm(dias) {
    const d = new Date()
    d.setDate(d.getDate() + dias)
    d.setHours(23, 59, 0, 0)
    return isoParaInputLocal(d.toISOString())
  }

  function criarCasada(event) {
    event.preventDefault()
    // Um atleta pode estar em mais de uma luta casada, mas o organizador
    // precisa confirmar que a repetição é proposital.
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
      <div className="chav-pagina">
        <p>
          Você precisa <Link to="/login">entrar</Link> para ver o chaveamento.
        </p>
      </div>
    )
  }

  return (
    <div className="chav-pagina">
      {toast && (
        <div
          className={`ff-toast chav-toast ${toast.tipo === 'sucesso' ? 'ff-toast--ok' : 'ff-toast--perigo'}`}
        >
          {toast.texto}
        </div>
      )}

      <BotaoVoltar para="/dashboard" />

      <div className="chav-cabecalho">
        <h1>Chaveamento</h1>
      </div>

      {evento && <p className="chav-evento">{evento.nome}</p>}

      {carregando && (
        <p className="chav-carregando">
          <span className="ff-spinner" aria-hidden="true" /> Carregando...
        </p>
      )}
      {erro && <div className="ff-erro">{erro}</div>}

      {!carregando && !erro && resultado && (
        <>
          <section className={`chav-status ${STATUS_CLASSE[status] || ''}`}>
            <span className="chav-status-verbo">{STATUS_VERBO[status] || status}</span>

            {status === 'nao_gerado' && (
              <>
                <p>
                  {cardFechado
                    ? 'O evento já aconteceu e o chaveamento nunca foi gerado. Não é mais possível gerar o pareamento deste evento.'
                    : 'O chaveamento ainda não foi gerado para este evento.'}
                </p>
                {!cardFechado && (
                  <div className="chav-status-linha">
                    <button
                      type="button"
                      className="ff-btn ff-btn--primario"
                      onClick={disparar}
                      disabled={disparando || confirmadas < 2}
                    >
                      {disparando ? 'Enviando...' : 'Gerar chaveamento'}
                    </button>
                    {confirmadas < 2 && (
                      <span className="ff-ajuda">
                        Precisa de ao menos 2 inscrições confirmadas ({confirmadas} agora).
                      </span>
                    )}
                  </div>
                )}
              </>
            )}

            {status === 'processando' && (
              <>
                <div className="chav-status-linha">
                  <span className="ff-spinner" aria-hidden="true" />
                  <p>Gerando o chaveamento. A tela verifica sozinha, pode esperar aqui.</p>
                </div>
                {pollEstourou && (
                  <div className="chav-status-linha">
                    <p>
                      Está demorando mais que o esperado. Confira se o worker da fila está rodando
                      (<code>php artisan queue:work redis</code>).
                    </p>
                    <button type="button" className="ff-btn ff-btn--secundario" onClick={recarregarStatus}>
                      Verificar de novo
                    </button>
                  </div>
                )}
              </>
            )}

            {status === 'erro' && (
              <>
                <p>
                  Falha ao gerar o chaveamento: {semPontoFinal(resultado.chaveamento_erro) || 'erro desconhecido'}.
                  Nada no chaveamento foi alterado.
                </p>
                {cardFechado ? (
                  <p>O evento já aconteceu, então não é mais possível tentar gerar o pareamento.</p>
                ) : (
                  <button
                    type="button"
                    className="ff-btn ff-btn--primario"
                    onClick={disparar}
                    disabled={disparando}
                  >
                    {disparando ? 'Enviando...' : 'Tentar de novo'}
                  </button>
                )}
              </>
            )}

            {status === 'concluido' && (
              <>
                <p>
                  Chaveamento gerado em {formatarDataHora(resultado.chaveamento_gerado_em)}.{' '}
                  {resultado.chaveamento_publicado
                    ? `Divulgado em ${formatarDataHora(resultado.chaveamento_publicado_em)}, visível na página pública do evento.`
                    : 'Ainda não divulgado: o público vê o evento sem o card de lutas.'}
                </p>
                {travado && !cardFechado && (
                  <p className="chav-travado">
                    <span className="ff-selo ff-selo--forte">Travado</span> em{' '}
                    {formatarDataHora(resultado.chaveamento_travado_em)}. O card está fechado: as
                    lutas não podem ser refeitas, alteradas, confirmadas nem canceladas. Para mexer
                    em qualquer coisa, destrave antes. Registrar o resultado e divulgar continuam
                    liberados.
                  </p>
                )}
                <div className="chav-status-linha">
                  {/* Divulgar é a ação em destaque enquanto o card está fora do
                      ar. Depois de publicado, tirar do ar é recuo, não destaque. */}
                  <button
                    type="button"
                    className={
                      resultado.chaveamento_publicado
                        ? 'ff-btn ff-btn--secundario'
                        : 'ff-btn ff-btn--primario'
                    }
                    onClick={() => alternarPublicacao(!resultado.chaveamento_publicado)}
                    disabled={publicando}
                  >
                    {publicando
                      ? 'Enviando...'
                      : resultado.chaveamento_publicado
                        ? 'Tirar do ar'
                        : 'Divulgar chaveamento'}
                  </button>
                  {/* Travar fica ao lado de divulgar porque são os dois atos
                      deliberados sobre o card pronto. Travado, as ações de
                      alteração saem da tela e sobra o destravar. */}
                  {!cardFechado &&
                    (travado ? (
                      <button
                        type="button"
                        className="ff-btn ff-btn--secundario"
                        onClick={() => setConfirmarDestravar(true)}
                        disabled={travando}
                      >
                        Destravar chaveamento
                      </button>
                    ) : (
                      <button
                        type="button"
                        className="ff-btn ff-btn--secundario"
                        onClick={() => alternarTrava(true)}
                        disabled={travando}
                      >
                        {travando ? 'Enviando...' : 'Travar chaveamento'}
                      </button>
                    ))}
                  {!cardFechado && !travado && (
                    <button
                      type="button"
                      className="ff-btn ff-btn--secundario"
                      onClick={() => setConfirmarRefazer(true)}
                      disabled={disparando}
                    >
                      Refazer chaveamento
                    </button>
                  )}
                  {!cardFechado && janelaFechada && (
                    <button
                      type="button"
                      className="ff-btn ff-btn--secundario"
                      onClick={() => {
                        setNovaDataFim(prazoEm(3))
                        setErroReabrir('')
                        setReabrirAberto(true)
                      }}
                    >
                      Reabrir inscrições
                    </button>
                  )}
                </div>
                {cardFechado && (
                  <p>
                    O evento já aconteceu: o card não muda mais. O que resta é confirmar ou cancelar
                    cada luta e registrar o resultado.
                  </p>
                )}
              </>
            )}
          </section>

          <div className="chav-corpo">
            <div className="chav-principal">
              {semChaveamento && (
                <section className="chav-inscritos">
                  <div className="chav-secao-titulo">
                    <h2>Inscritos ({todasInscricoes.length})</h2>
                  </div>

                  {todasInscricoes.length === 0 ? (
                    <div className="ff-vazio">
                      <p>
                        Ninguém se inscreveu neste evento ainda. O chaveamento precisa de ao menos 2
                        inscrições confirmadas.
                      </p>
                    </div>
                  ) : (
                    gruposInscricao.map((grupo) => (
                      <div className="chav-grupo" key={grupo.status}>
                        <div className="chav-grupo-topo">
                          <span className={`ff-selo ${grupo.selo}`}>{grupo.titulo}</span>
                          <span className="ff-num chav-grupo-num">{grupo.itens.length}</span>
                          {grupo.nota && <span className="ff-ajuda">{grupo.nota}</span>}
                        </div>
                        <ul className="chav-inscritos-lista">
                          {grupo.itens.map((inscricao) => (
                            <li key={inscricao.id}>
                              <span className="chav-inscrito-nome">{inscricao.atleta?.name}</span>
                              <span className="chav-inscrito-cat">
                                {inscricao.modalidade?.nome} · {inscricao.categoria_peso?.nome}
                              </span>
                            </li>
                          ))}
                        </ul>
                      </div>
                    ))
                  )}
                </section>
              )}

              {/* Sem chaveamento e sem luta casada não há o que listar: a lista
                  de inscritos acima já responde onde o evento está. */}
              {!(semChaveamento && resultado.lutas.length === 0) && (
                <div className="chav-secao-titulo">
                  <h2>Lutas ({resultado.lutas.length})</h2>
                </div>
              )}

              {resultado.lutas.length === 0 ? (
                semChaveamento ? null : (
                  <div className="ff-vazio">
                    <p>Nenhuma luta ainda.</p>
                  </div>
                )
              ) : (
                <div className="chav-lutas">
                  {resultado.lutas.map((luta, indice) => (
                    <LutaCard
                      key={luta.id}
                      luta={luta}
                      numero={String(indice + 1).padStart(2, '0')}
                      token={token}
                      resultadoLiberado={Boolean(evento?.ja_ocorreu)}
                      onAtualizada={aplicarLutaAtualizada}
                      onRemover={cardFechado || travado ? null : setLutaParaRemover}
                      onEditar={cardFechado || travado ? null : setLutaParaEditar}
                      congelado={travado}
                      onErro={(texto) => setToast({ tipo: 'erro', texto })}
                    />
                  ))}
                </div>
              )}
            </div>

            <aside className="chav-trilha">
              {/* Acrescentar luta some depois do evento e com o chaveamento
                  travado: nos dois casos o card está fechado e o backend
                  recusa (422). */}
              {!cardFechado && !travado && (
              <div className="chav-trilha-bloco">
                <div className="chav-trilha-cab">
                  <h3>Luta casada</h3>
                  <button
                    type="button"
                    className="ff-btn ff-btn--fantasma"
                    onClick={() => {
                      setFormCasadaAberto((v) => !v)
                      setConfirmarCasada(null)
                    }}
                  >
                    {formCasadaAberto ? 'Fechar' : 'Nova'}
                  </button>
                </div>

                {formCasadaAberto && (
                  <form className="chav-form-casada" onSubmit={criarCasada}>
                    <p className="ff-ajuda">
                      Par montado por você, fora do algoritmo. Ignora peso e cartel, exige só o mesmo sexo e
                      uma modalidade do evento. Escolhido o Atleta A, o B mostra só quem pode enfrentá-lo.
                    </p>
                    {erroCasadaDe('inscricoes') && (
                      <div className="ff-erro">{erroCasadaDe('inscricoes')}</div>
                    )}

                    <div className="ff-field">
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
                        <span className="ff-erro">{erroCasadaDe('inscricao_a_id')}</span>
                      )}
                    </div>

                    <div className="ff-field">
                      <label htmlFor="casada-b">Atleta B</label>
                      <select
                        id="casada-b"
                        value={inscB}
                        onChange={(e) => setInscB(e.target.value)}
                        required
                      >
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
                        <span className="ff-erro">{erroCasadaDe('inscricao_b_id')}</span>
                      )}
                    </div>

                    <div className="ff-field">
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
                        <span className="ff-erro">{erroCasadaDe('modalidade_id')}</span>
                      )}
                    </div>

                    <button
                      type="submit"
                      className="ff-btn ff-btn--primario"
                      disabled={salvandoCasada}
                    >
                      {salvandoCasada ? 'Salvando...' : 'Adicionar'}
                    </button>
                  </form>
                )}
              </div>
              )}

              {resultado.lista_espera.length > 0 && (
                <div className="chav-trilha-bloco">
                  <div className="chav-trilha-cab">
                    <h3>Lista de espera ({resultado.lista_espera.length})</h3>
                  </div>
                  <ul className="chav-espera">
                    {resultado.lista_espera.map((item) => (
                      <li key={item.inscricao_id}>
                        <span className="chav-espera-nome">
                          <Link to={`/atletas/${item.atleta?.id}`} className="chav-confronto-nome">
                            {item.atleta?.nome}
                          </Link>
                          <small>{cartel(item.atleta)}</small>
                        </span>
                        <span className="chav-espera-grupo">
                          {[item.modalidade?.nome, item.categoria_peso?.nome].filter(Boolean).join(' · ')}
                        </span>
                        <span className="ff-chip">{MOTIVO_ESPERA[item.motivo] || item.motivo}</span>
                      </li>
                    ))}
                  </ul>
                </div>
              )}
            </aside>
          </div>
        </>
      )}

      {confirmarRefazer && (
        <div className="ff-backdrop">
          <div className="ff-modal" role="dialog" aria-modal="true" aria-labelledby="chav-refazer-titulo">
            <h2 id="chav-refazer-titulo">Refazer chaveamento</h2>
            <p>
              Refazer apaga as lutas geradas pelo algoritmo e a lista de espera, e roda de novo com as
              inscrições confirmadas atuais. <strong>As lutas casadas são mantidas.</strong>
            </p>
            <div className="ff-modal-acoes">
              <button
                type="button"
                className="ff-btn ff-btn--secundario"
                onClick={() => setConfirmarRefazer(false)}
                disabled={disparando}
              >
                Voltar
              </button>
              <button
                type="button"
                className="ff-btn ff-btn--primario"
                onClick={disparar}
                disabled={disparando}
              >
                {disparando ? 'Enviando...' : 'Refazer'}
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Destravar é reversível, mas o que ele libera não é: por isso o modal
          nomeia a consequência em vez de só pedir confirmação. */}
      {confirmarDestravar && (
        <div className="ff-backdrop">
          <div className="ff-modal" role="dialog" aria-modal="true" aria-labelledby="chav-destravar-titulo">
            <h2 id="chav-destravar-titulo">Destravar chaveamento</h2>
            <p>
              Destravar libera de novo as alterações do card: confirmar e cancelar luta, editar
              luta, acrescentar luta casada e <strong>refazer o chaveamento</strong>.
            </p>
            <p>
              Para um imprevisto pontual, ajuste a luta afetada e <strong>trave de novo</strong> em
              seguida. Só use o Refazer se o pareamento inteiro precisar mudar: ele apaga as lutas
              geradas pelo algoritmo, zera a lista de espera e tira o card do ar.
            </p>
            <div className="ff-modal-acoes">
              <button
                type="button"
                className="ff-btn ff-btn--secundario"
                onClick={() => setConfirmarDestravar(false)}
                disabled={travando}
              >
                Voltar
              </button>
              <button
                type="button"
                className="ff-btn ff-btn--perigo"
                onClick={() => alternarTrava(false)}
                disabled={travando}
              >
                {travando ? 'Enviando...' : 'Destravar'}
              </button>
            </div>
          </div>
        </div>
      )}

      {reabrirAberto && (
        <div className="ff-backdrop">
          <form
            className="ff-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="chav-reabrir-titulo"
            onSubmit={enviarReabertura}
          >
            <h2 id="chav-reabrir-titulo">Reabrir inscrições</h2>
            <p>
              A janela de inscrição deste evento está fechada. Reabrir deixa qualquer atleta se
              inscrever pelo caminho normal até a nova data, não só o que você tem em mente.
            </p>
            <div className="chav-prazos">
              {[1, 3, 7].map((dias) => (
                <button
                  key={dias}
                  type="button"
                  className="ff-btn ff-btn--secundario"
                  onClick={() => setNovaDataFim(prazoEm(dias))}
                >
                  {dias === 1 ? 'Amanhã' : `${dias} dias`}
                </button>
              ))}
            </div>
            <div className="ff-field">
              <label htmlFor="chav-nova-data">Inscrições abertas até</label>
              <input
                id="chav-nova-data"
                type="datetime-local"
                value={novaDataFim}
                onChange={(e) => setNovaDataFim(e.target.value)}
                required
              />
              <span className="ff-ajuda">Horário de Brasília.</span>
            </div>
            {erroReabrir && <div className="ff-erro">{erroReabrir}</div>}
            <div className="ff-modal-acoes">
              <button
                type="button"
                className="ff-btn ff-btn--secundario"
                onClick={() => setReabrirAberto(false)}
                disabled={reabrindo}
              >
                Voltar
              </button>
              <button type="submit" className="ff-btn ff-btn--primario" disabled={reabrindo}>
                {reabrindo ? 'Enviando...' : 'Reabrir'}
              </button>
            </div>
          </form>
        </div>
      )}

      {lutaParaEditar && (
        <ModalEditarLuta
          luta={lutaParaEditar}
          opcoes={opcoesInscricao}
          modalidades={evento?.modalidades || []}
          categorias={evento?.categorias_peso || []}
          token={token}
          onVoltar={() => setLutaParaEditar(null)}
          onSalva={() => {
            setLutaParaEditar(null)
            recarregarStatus()
            setToast({ tipo: 'sucesso', texto: 'Luta atualizada.' })
          }}
        />
      )}

      {confirmarCasada && (
        <div className="ff-backdrop">
          <div className="ff-modal" role="dialog" aria-modal="true" aria-labelledby="chav-casada-titulo">
            <h2 id="chav-casada-titulo">Atleta já pareado</h2>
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
              Incluir {confirmarCasada.length === 1 ? 'esse atleta' : 'esses atletas'} em mais uma luta casada?
            </p>
            <div className="ff-modal-acoes">
              <button
                type="button"
                className="ff-btn ff-btn--secundario"
                onClick={() => setConfirmarCasada(null)}
                disabled={salvandoCasada}
              >
                Voltar
              </button>
              <button
                type="button"
                className="ff-btn ff-btn--primario"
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
        <div className="ff-backdrop">
          <div className="ff-modal" role="dialog" aria-modal="true" aria-labelledby="chav-remover-titulo">
            <h2 id="chav-remover-titulo">Remover luta casada</h2>
            <p>
              Remover a luta casada entre <strong>{lutaParaRemover.atleta_a?.nome}</strong> e{' '}
              <strong>{lutaParaRemover.atleta_b?.nome}</strong>?
            </p>
            <div className="ff-modal-acoes">
              <button
                type="button"
                className="ff-btn ff-btn--secundario"
                onClick={() => setLutaParaRemover(null)}
                disabled={removendo}
              >
                Voltar
              </button>
              <button
                type="button"
                className="ff-btn ff-btn--perigo-solido"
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
