import { Link } from 'react-router-dom'
import { partesData } from '../utils/datas'
import '../styles/historico-eventos.css'

/**
 * Histórico de eventos já ocorridos em que o atleta teve luta, com o resultado
 * de cada uma (RF08). Usado no perfil público do atleta e na tela de inscrições
 * do próprio atleta, que mostram a mesma lista para leitores diferentes.
 *
 * Recebe o array `eventos` como o endpoint /atletas/{id} devolve: mais recente
 * primeiro, cada evento com suas lutas. `vazio` é o texto do estado vazio,
 * porque muda conforme quem está lendo (o próprio atleta ou um visitante).
 */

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

export default function HistoricoEventos({ eventos = [], vazio }) {
  if (eventos.length === 0) {
    return (
      <div className="ff-vazio">
        <p>{vazio}</p>
      </div>
    )
  }

  return (
    <div className="hist-eventos">
      {eventos.map((evento) => {
        const data = partesData(evento.data_inicio)
        return (
          <article className="ff-card hist-evento" key={evento.id}>
            {data && (
              <div className="hist-evento-data">
                <span className="ff-num hist-evento-dia">{data.dia}</span>
                <span className="hist-evento-mes">{data.mes}</span>
                <span className="hist-evento-ano">{data.ano}</span>
              </div>
            )}
            <div className="hist-evento-corpo">
              <h3>
                <Link to={`/eventos/${evento.id}`}>{evento.nome}</Link>
              </h3>
              <ul className="hist-lutas">
                {evento.lutas.map((luta) => {
                  const selo = SELO_RESULTADO[luta.resultado]
                  const cancelada = luta.status === 'cancelada'
                  return (
                    <li
                      className={`hist-luta${cancelada ? ' hist-luta--cancelada' : ''}`}
                      key={luta.luta_id}
                    >
                      <div className="hist-luta-info">
                        <span className="hist-luta-vs">
                          vs <strong>{luta.oponente || 'a definir'}</strong>
                        </span>
                        <span className="hist-luta-meta">
                          {[luta.modalidade, luta.categoria_peso].filter(Boolean).join(' · ')}
                          {luta.origem === 'casada' && ' · luta casada'}
                        </span>
                        {cancelada && luta.motivo_cancelamento && (
                          <span className="hist-luta-motivo">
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
  )
}
