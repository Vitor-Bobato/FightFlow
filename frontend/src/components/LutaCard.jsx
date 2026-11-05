import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../services/api'
import { cartel } from '../utils/formato'
import '../styles/chaveamento.css'

function primeiroNome(nome) {
  return (nome || '').split(' ')[0]
}

const STATUS_SELO = {
  pendente: { classe: 'ff-selo ff-selo--espera', rotulo: 'Pendente' },
  confirmada: { classe: 'ff-selo ff-selo--ok', rotulo: 'Confirmada' },
  cancelada: { classe: 'ff-selo ff-selo--perigo', rotulo: 'Cancelada' },
}

const MOTIVO_CANCELAMENTO = {
  atleta_ausente: 'Um dos atletas não compareceu',
  lesao: 'Lesão',
  desistencia: 'Desistência',
  reprovado_pesagem: 'Reprovado na pesagem',
  problema_pareamento: 'Problema no pareamento',
  outro: 'Outro',
}

// Card de uma luta do chaveamento, com as ações do RF05: o organizador confirma
// ou cancela a luta (com motivo opcional) e, depois que o evento acontece,
// registra o vencedor das confirmadas.
export default function LutaCard({
  luta,
  numero,
  token,
  resultadoLiberado,
  onAtualizada,
  onRemover,
  onEditar,
  congelado,
  onErro,
  onResultado,
}) {
  const [salvando, setSalvando] = useState(false)
  const [cancelando, setCancelando] = useState(false)
  const [motivo, setMotivo] = useState('')
  const [motivoOutro, setMotivoOutro] = useState('')

  async function enviar(payload) {
    setSalvando(true)
    try {
      onAtualizada(await api.confirmarLuta(luta.id, payload, token))
      setCancelando(false)
      setMotivo('')
      setMotivoOutro('')
    } catch (e) {
      onErro(e.message)
    } finally {
      setSalvando(false)
    }
  }

  function confirmarCancelamento() {
    enviar({
      status: 'cancelada',
      motivo_cancelamento: motivo || null,
      motivo_cancelamento_outro: motivo === 'outro' ? motivoOutro.trim() || null : null,
    })
  }

  async function registrarResultado(resultado) {
    if (resultado === luta.resultado) return
    setSalvando(true)
    try {
      onAtualizada(await api.registrarResultadoLuta(luta.id, resultado, token))
      const vencedor = resultado === 'atleta_a' ? luta.atleta_a?.nome : luta.atleta_b?.nome
      const desfecho = resultado === 'empate' ? 'empate' : `venceu ${vencedor}`
      onResultado(`Resultado registrado: ${desfecho}. O cartel dos atletas foi atualizado.`)
    } catch (e) {
      onErro(e.message)
    } finally {
      setSalvando(false)
    }
  }

  const opcoesResultado = [
    { valor: 'atleta_a', rotulo: `Venceu ${primeiroNome(luta.atleta_a?.nome)}` },
    { valor: 'empate', rotulo: 'Empate' },
    { valor: 'atleta_b', rotulo: `Venceu ${primeiroNome(luta.atleta_b?.nome)}` },
  ]

  const motivoExibido =
    luta.status === 'cancelada' && luta.motivo_cancelamento
      ? luta.motivo_cancelamento === 'outro'
        ? luta.motivo_cancelamento_outro || 'Outro'
        : MOTIVO_CANCELAMENTO[luta.motivo_cancelamento]
      : null

  const selo = STATUS_SELO[luta.status]
  const casada = luta.origem === 'casada'

  return (
    <article className={`ff-card chav-luta${luta.status === 'cancelada' ? ' chav-luta--cancelada' : ''}`}>
      <div className="chav-luta-topo">
        <span className={`ff-origem chav-origem${casada ? ' ff-origem--casada' : ''}`}>
          {casada ? 'Casada' : 'Algoritmo'}
        </span>
        {selo && <span className={`${selo.classe} ff-selo--forte`}>{selo.rotulo}</span>}
        {numero && <span className="chav-luta-num">#{numero}</span>}
      </div>

      <div className="ff-confronto">
        <div className="chav-confronto-lado">
          <Link to={`/atletas/${luta.atleta_a?.id}`} className="ff-confronto-nome chav-confronto-nome">
            {luta.atleta_a?.nome}
          </Link>
          <span className="ff-cartel">{cartel(luta.atleta_a)}</span>
        </div>
        <span className="ff-vs">vs</span>
        <div className="chav-confronto-lado chav-confronto-lado--b">
          <Link to={`/atletas/${luta.atleta_b?.id}`} className="ff-confronto-nome chav-confronto-nome">
            {luta.atleta_b?.nome}
          </Link>
          <span className="ff-cartel">{cartel(luta.atleta_b)}</span>
        </div>
      </div>

      <p className="chav-luta-meta">
        {[
          luta.modalidade?.nome,
          luta.categoria_peso?.nome,
          luta.diferenca_cartel != null ? `diferença de cartel ${luta.diferenca_cartel}` : null,
        ]
          .filter(Boolean)
          .join(' · ')}
      </p>

      {motivoExibido && <p className="chav-luta-motivo">Cancelada: {motivoExibido}</p>}

      {cancelando ? (
        <div className="chav-rebaixado">
          <span className="ff-kicker">Motivo do cancelamento</span>
          <div className="ff-field">
            <label htmlFor={`motivo-${luta.id}`}>Motivo (opcional)</label>
            <select id={`motivo-${luta.id}`} value={motivo} onChange={(e) => setMotivo(e.target.value)}>
              <option value="">Sem motivo</option>
              {Object.entries(MOTIVO_CANCELAMENTO).map(([valor, rotulo]) => (
                <option key={valor} value={valor}>
                  {rotulo}
                </option>
              ))}
            </select>
          </div>
          {motivo === 'outro' && (
            <div className="ff-field">
              <label htmlFor={`motivo-outro-${luta.id}`}>Descreva o motivo</label>
              <textarea
                id={`motivo-outro-${luta.id}`}
                rows={2}
                maxLength={500}
                value={motivoOutro}
                onChange={(e) => setMotivoOutro(e.target.value)}
              />
            </div>
          )}
          <div className="chav-luta-acoes">
            <button
              type="button"
              className="ff-btn ff-btn--perigo-solido"
              onClick={confirmarCancelamento}
              disabled={salvando || (motivo === 'outro' && !motivoOutro.trim())}
            >
              Cancelar luta
            </button>
            <button
              type="button"
              className="ff-btn ff-btn--secundario"
              onClick={() => setCancelando(false)}
              disabled={salvando}
            >
              Voltar
            </button>
          </div>
        </div>
      ) : (
        <>
          {luta.status !== 'confirmada' && !congelado && (
            <div className="chav-luta-acoes">
              <button
                type="button"
                className="ff-btn ff-btn--primario"
                onClick={() => enviar({ status: 'confirmada' })}
                disabled={salvando}
              >
                {luta.status === 'cancelada' ? 'Reativar luta' : 'Confirmar luta'}
              </button>
              {luta.status === 'pendente' && (
                <button
                  type="button"
                  className="ff-btn ff-btn--perigo"
                  onClick={() => setCancelando(true)}
                  disabled={salvando}
                >
                  Cancelar luta
                </button>
              )}
              {/* Editar vale para as duas origens: resolve o imprevisto sem
                  refazer o pareamento inteiro. */}
              {onEditar && (
                <button
                  type="button"
                  className="ff-btn ff-btn--secundario"
                  onClick={() => onEditar(luta)}
                  disabled={salvando}
                >
                  Editar
                </button>
              )}
              {casada && onRemover && (
                <button
                  type="button"
                  className="ff-btn ff-btn--secundario"
                  onClick={() => onRemover(luta)}
                  disabled={salvando}
                >
                  Remover
                </button>
              )}
            </div>
          )}

          {luta.status === 'confirmada' && (
            <div className="chav-rebaixado">
              <span className="ff-kicker">Resultado</span>
              {resultadoLiberado ? (
                <div className="ff-seg">
                  {opcoesResultado.map((o) => (
                    <button
                      type="button"
                      key={o.valor}
                      aria-pressed={luta.resultado === o.valor}
                      onClick={() => registrarResultado(o.valor)}
                      disabled={salvando}
                    >
                      {o.rotulo}
                    </button>
                  ))}
                </div>
              ) : (
                <p className="ff-ajuda">
                  O resultado é registrado a partir do dia seguinte ao evento.
                </p>
              )}
              {/* Com o chaveamento travado só sobra o resultado acima: alterar
                  a luta exige destravar, e o backend recusa de qualquer jeito. */}
              {!congelado && (
                <div className="chav-luta-acoes">
                  <button
                    type="button"
                    className="ff-btn ff-btn--perigo"
                    onClick={() => setCancelando(true)}
                    disabled={salvando}
                  >
                    Cancelar luta
                  </button>
                  {onEditar && (
                    <button
                      type="button"
                      className="ff-btn ff-btn--secundario"
                      onClick={() => onEditar(luta)}
                      disabled={salvando}
                    >
                      Editar
                    </button>
                  )}
                  {casada && onRemover && (
                    <button
                      type="button"
                      className="ff-btn ff-btn--secundario"
                      onClick={() => onRemover(luta)}
                      disabled={salvando}
                    >
                      Remover
                    </button>
                  )}
                </div>
              )}
            </div>
          )}
        </>
      )}
    </article>
  )
}
