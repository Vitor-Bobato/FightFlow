import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { api } from '../services/api'
import { partesData } from '../utils/datas'
import '../styles/perfil-atleta.css'

const ROTULO_CONTA = {
  competidor: 'Competidor',
  competidor_responsavel: 'Competidor + Responsável',
}

const SELO_RESULTADO = {
  vitoria: { classe: 'ff-selo ff-selo--ok', rotulo: 'Vitória' },
  derrota: { classe: 'ff-selo ff-selo--perigo', rotulo: 'Derrota' },
  empate: { classe: 'ff-selo', rotulo: 'Empate' },
}

const MOTIVO_CANCELAMENTO = {
  atleta_ausente: 'Um dos atletas não compareceu',
  lesao: 'Lesão',
  desistencia: 'Desistência',
  reprovado_pesagem: 'Reprovado na pesagem',
  problema_pareamento: 'Problema no pareamento',
}

function motivoLegivel(valor) {
  if (!valor) return null
  return MOTIVO_CANCELAMENTO[valor] || valor
}

export default function PerfilAtleta() {
  const { id } = useParams()

  const [atleta, setAtleta] = useState(null)
  const [erro, setErro] = useState(null) // { id, msg } — atrelado ao id que falhou

  useEffect(() => {
    let vivo = true
    api
      .perfilAtleta(id)
      .then((resposta) => vivo && setAtleta(resposta.data))
      .catch((e) => {
        if (vivo) setErro({ id, msg: e.status === 404 ? 'Atleta não encontrado.' : e.message })
      })
    return () => {
      vivo = false
    }
  }, [id])

  const erroAtual = erro?.id === id ? erro.msg : null
  const carregando = !erroAtual && String(atleta?.id) !== String(id)

  if (carregando) {
    return (
      <div className="perfil-pagina">
        <p className="perfil-carregando">
          <span className="ff-spinner" aria-hidden="true" /> Carregando...
        </p>
      </div>
    )
  }

  if (erroAtual) {
    return (
      <div className="perfil-pagina">
        <div className="ff-vazio">
          <p>{erroAtual}</p>
          <Link to="/mural" className="ff-btn ff-btn--secundario">
            Ver o mural
          </Link>
        </div>
      </div>
    )
  }

  const { nome, tipo_conta, cartel, eventos } = atleta
  const total = cartel.vitorias + cartel.derrotas + cartel.empates

  return (
    <div className="perfil-pagina">
      <header className="perfil-cabecalho">
        <p className="ff-kicker">{ROTULO_CONTA[tipo_conta] || 'Atleta'}</p>
        <h1>{nome}</h1>

        <div className="perfil-cartel">
          <span className="ff-cartel perfil-cartel-placa">
            {cartel.vitorias}-{cartel.derrotas}-{cartel.empates}
          </span>
          <dl className="perfil-cartel-detalhe">
            <div>
              <dd className="ff-num">{cartel.vitorias}</dd>
              <dt className="ff-kicker">Vitórias</dt>
            </div>
            <div>
              <dd className="ff-num">{cartel.derrotas}</dd>
              <dt className="ff-kicker">Derrotas</dt>
            </div>
            <div>
              <dd className="ff-num">{cartel.empates}</dd>
              <dt className="ff-kicker">Empates</dt>
            </div>
          </dl>
        </div>
      </header>

      <section className="perfil-historico">
        <div className="perfil-secao-titulo">
          <h2>Histórico</h2>
        </div>

        {total === 0 && eventos.length === 0 ? (
          <div className="ff-vazio">
            <p>
              Este atleta ainda não tem resultado em nenhum evento <strong>que já aconteceu</strong>.
              Lutas de eventos futuros só entram no cartel depois que o evento termina.
            </p>
          </div>
        ) : (
          <div className="perfil-eventos">
            {eventos.map((evento) => {
              const data = partesData(evento.data_inicio)
              return (
                <article className="ff-card perfil-evento" key={evento.id}>
                  {data && (
                    <div className="perfil-evento-data">
                      <span className="ff-num perfil-evento-dia">{data.dia}</span>
                      <span className="perfil-evento-mes">{data.mes}</span>
                      <span className="perfil-evento-ano">{data.ano}</span>
                    </div>
                  )}
                  <div className="perfil-evento-corpo">
                    <h3>{evento.nome}</h3>
                    <ul className="perfil-lutas">
                      {evento.lutas.map((luta) => {
                        const selo = SELO_RESULTADO[luta.resultado]
                        const cancelada = luta.status === 'cancelada'
                        return (
                          <li
                            className={`perfil-luta${cancelada ? ' perfil-luta--cancelada' : ''}`}
                            key={luta.luta_id}
                          >
                            <div className="perfil-luta-info">
                              <span className="perfil-luta-vs">
                                vs <strong>{luta.oponente || 'a definir'}</strong>
                              </span>
                              <span className="perfil-luta-meta">
                                {[luta.modalidade, luta.categoria_peso].filter(Boolean).join(' · ')}
                                {luta.origem === 'casada' && ' · luta casada'}
                              </span>
                              {cancelada && luta.motivo_cancelamento && (
                                <span className="perfil-luta-motivo">
                                  Motivo: {motivoLegivel(luta.motivo_cancelamento)}
                                </span>
                              )}
                            </div>
                            {cancelada ? (
                              <span className="ff-selo ff-selo--perigo">Cancelada</span>
                            ) : selo ? (
                              <span className={selo.classe}>{selo.rotulo}</span>
                            ) : (
                              <span className="ff-selo">Sem resultado</span>
                            )}
                          </li>
                        )
                      })}
                    </ul>
                  </div>
                </article>
              )
            })}
          </div>
        )}
      </section>
    </div>
  )
}
