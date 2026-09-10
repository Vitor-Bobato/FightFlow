import { Link } from 'react-router-dom'
import { formatarData, formatarDataHora } from '../utils/datas'
import '../styles/evento-organizador.css'

const SELO_STATUS = {
  rascunho: { classe: 'ff-selo ff-selo--forte', rotulo: 'Rascunho' },
  publicado: { classe: 'ff-selo ff-selo--ok ff-selo--forte', rotulo: 'Publicado' },
  cancelado: { classe: 'ff-selo ff-selo--perigo ff-selo--forte', rotulo: 'Cancelado' },
}

/**
 * Os selos do cartão, na ordem em que o organizador precisa deles: em que pé
 * está o evento, se já passou, se ainda entra gente e se o card de lutas saiu.
 *
 * Rascunho fica só com o próprio selo: não tem página pública, ninguém se
 * inscreve e não há card, então os outros três não diriam nada.
 */
function selosDoEvento(evento) {
  const selos = []
  const status = SELO_STATUS[evento.status]
  if (status) selos.push({ chave: 'status', ...status })

  if (evento.status === 'rascunho') return selos

  // O mesmo selo de inversão total que o mural usa, e pela mesma razão: é o
  // fato mais forte do evento. Vem logo depois do status e antes dos dois
  // longos, onde também ajuda a equilibrar a quebra de linha.
  if (evento.ja_ocorreu) {
    selos.push({ chave: 'ocorreu', classe: 'ff-selo ff-selo--encerrado', rotulo: 'Encerrado' })
  }

  selos.push({
    chave: 'inscricoes',
    classe: evento.inscricoes_abertas ? 'ff-selo ff-selo--ok ff-selo--forte' : 'ff-selo ff-selo--forte',
    rotulo: evento.inscricoes_abertas ? 'Inscrições abertas' : 'Inscrições encerradas',
  })

  selos.push({
    chave: 'card',
    classe: evento.chaveamento_publicado
      ? 'ff-selo ff-selo--ok ff-selo--forte'
      : 'ff-selo ff-selo--forte',
    rotulo: evento.chaveamento_publicado ? 'Card de lutas divulgado' : 'Card de lutas não divulgado',
  })

  return selos
}

// Cartão de um evento na visão do organizador, com as ações dele. O nome abre
// a página pública do evento; rascunho não tem página pública, então abre a
// edição.
export default function CartaoEventoOrganizador({ evento, onExcluir }) {
  const selos = selosDoEvento(evento)
  const destino = evento.status === 'rascunho' ? `/eventos/${evento.id}/editar` : `/eventos/${evento.id}`
  return (
    <article className="ff-card evo-card">
      <div className="evo-corpo">
        <div className="evo-selos">
          {selos.map((s) => (
            <span key={s.chave} className={s.classe}>
              {s.rotulo}
            </span>
          ))}
        </div>
        <h3>
          <Link to={destino} className="evo-nome">
            {evento.nome}
          </Link>
        </h3>
        <div className="evo-meta">
          <span>{evento.local}</span>
          <span>Data do evento: {formatarData(evento.data_inicio)}</span>
          <span>
            Inscrições: {formatarDataHora(evento.inscricoes_inicio)} até{' '}
            {formatarDataHora(evento.inscricoes_fim)}
          </span>
        </div>
      </div>
      <div className="evo-acoes">
        <Link to={`/eventos/${evento.id}/chaveamento`} className="ff-btn ff-btn--primario">
          Chaveamento
        </Link>
        <Link to={`/eventos/${evento.id}/editar`} className="ff-btn ff-btn--secundario">
          Editar
        </Link>
        <button type="button" className="ff-btn ff-btn--perigo" onClick={() => onExcluir(evento)}>
          Excluir
        </button>
      </div>
    </article>
  )
}
