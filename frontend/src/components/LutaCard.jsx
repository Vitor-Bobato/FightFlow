import { useState } from 'react'
import { api } from '../services/api'

// Cartel no formato vitórias-derrotas (ver DECISOES.md, RF03).
function cartel(atleta) {
  if (!atleta) return ''
  return `${atleta.vitorias}-${atleta.derrotas}`
}

const STATUS_ROTULO = {
  pendente: 'Pendente',
  confirmada: 'Confirmada',
  cancelada: 'Cancelada',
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
// ou cancela a luta (com motivo opcional) e registra o vencedor das confirmadas.
export default function LutaCard({ luta, token, onAtualizada, onRemover, onErro }) {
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
    } catch (e) {
      onErro(e.message)
    } finally {
      setSalvando(false)
    }
  }

  const opcoesResultado = [
    { valor: 'atleta_a', rotulo: `Venceu ${luta.atleta_a?.nome}` },
    { valor: 'empate', rotulo: 'Empate' },
    { valor: 'atleta_b', rotulo: `Venceu ${luta.atleta_b?.nome}` },
  ]

  const motivoExibido =
    luta.status === 'cancelada' && luta.motivo_cancelamento
      ? luta.motivo_cancelamento === 'outro'
        ? luta.motivo_cancelamento_outro || 'Outro'
        : MOTIVO_CANCELAMENTO[luta.motivo_cancelamento]
      : null

  return (
    <div className="card-luta">
      <div className="card-luta-selos">
        <span className={`badge-origem ${luta.origem}`}>
          {luta.origem === 'casada' ? 'Casada' : 'Algoritmo'}
        </span>
        <span className={`badge-status-luta ${luta.status}`}>{STATUS_ROTULO[luta.status]}</span>
      </div>

      <div className="confronto">
        <span>
          {luta.atleta_a?.nome} <small>({cartel(luta.atleta_a)})</small>
        </span>
        <span className="vs">vs</span>
        <span>
          {luta.atleta_b?.nome} <small>({cartel(luta.atleta_b)})</small>
        </span>
      </div>

      <p className="luta-meta">
        {[
          luta.modalidade?.nome,
          luta.categoria_peso?.nome,
          luta.diferenca_cartel != null ? `diferença de cartel ${luta.diferenca_cartel}` : null,
        ]
          .filter(Boolean)
          .join(' · ')}
      </p>

      {motivoExibido && <p className="motivo-cancelamento">Cancelada: {motivoExibido}</p>}

      {cancelando ? (
        <div className="form-cancelamento">
          <label htmlFor={`motivo-${luta.id}`}>Motivo (opcional)</label>
          <select id={`motivo-${luta.id}`} value={motivo} onChange={(e) => setMotivo(e.target.value)}>
            <option value="">Sem motivo</option>
            {Object.entries(MOTIVO_CANCELAMENTO).map(([valor, rotulo]) => (
              <option key={valor} value={valor}>
                {rotulo}
              </option>
            ))}
          </select>
          {motivo === 'outro' && (
            <textarea
              rows={2}
              maxLength={500}
              placeholder="Descreva o motivo"
              value={motivoOutro}
              onChange={(e) => setMotivoOutro(e.target.value)}
            />
          )}
          <div className="acoes-luta">
            <button
              type="button"
              className="botao-excluir"
              onClick={confirmarCancelamento}
              disabled={salvando || (motivo === 'outro' && !motivoOutro.trim())}
            >
              Cancelar luta
            </button>
            <button type="button" onClick={() => setCancelando(false)} disabled={salvando}>
              Voltar
            </button>
          </div>
        </div>
      ) : (
        <>
          {luta.status !== 'confirmada' && (
            <div className="acoes-luta">
              <button
                type="button"
                className="botao-confirmar-luta"
                onClick={() => enviar({ status: 'confirmada' })}
                disabled={salvando}
              >
                Confirmar luta
              </button>
              {luta.status === 'pendente' && (
                <button type="button" className="botao-excluir" onClick={() => setCancelando(true)} disabled={salvando}>
                  Cancelar luta
                </button>
              )}
              {luta.status === 'cancelada' && (
                <span className="dica">Cancelada. Confirme se ela voltar a acontecer.</span>
              )}
              {luta.origem === 'casada' && (
                <button type="button" className="botao-excluir" onClick={() => onRemover(luta)} disabled={salvando}>
                  Remover
                </button>
              )}
            </div>
          )}

          {luta.status === 'confirmada' && (
            <div className="resultado-luta">
              <span className="rotulo-resultado">Resultado</span>
              <div className="botoes-resultado">
                {opcoesResultado.map((o) => (
                  <button
                    type="button"
                    key={o.valor}
                    className={luta.resultado === o.valor ? 'ativo' : ''}
                    onClick={() => registrarResultado(o.valor)}
                    disabled={salvando}
                  >
                    {o.rotulo}
                  </button>
                ))}
              </div>
              <div className="acoes-luta">
                <button type="button" className="botao-excluir" onClick={() => setCancelando(true)} disabled={salvando}>
                  Cancelar luta
                </button>
                {luta.origem === 'casada' && (
                  <button type="button" className="botao-excluir" onClick={() => onRemover(luta)} disabled={salvando}>
                    Remover
                  </button>
                )}
              </div>
            </div>
          )}
        </>
      )}
    </div>
  )
}
