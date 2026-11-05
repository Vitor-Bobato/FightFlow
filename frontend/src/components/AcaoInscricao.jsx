import { Link } from 'react-router-dom'

/**
 * Botão de inscrição de um evento. Com inscrições abertas aparece para todo
 * mundo que pode se inscrever (ou leva ao login); fechadas, só o aviso para
 * quem poderia.
 */
export default function AcaoInscricao({ evento, token, podeInscrever, onInscrever, className }) {
  const visivel = evento.inscricoes_abertas ? !token || podeInscrever : token && podeInscrever
  if (!visivel) return null

  return (
    <div className={className}>
      {!evento.inscricoes_abertas ? (
        <button type="button" className="ff-btn ff-btn--secundario" disabled>
          Inscrições encerradas
        </button>
      ) : !token ? (
        <Link to="/login" className="ff-btn ff-btn--primario">
          Inscrever-se
        </Link>
      ) : (
        <button type="button" className="ff-btn ff-btn--primario" onClick={() => onInscrever(evento)}>
          Inscrever-se
        </button>
      )}
    </div>
  )
}
