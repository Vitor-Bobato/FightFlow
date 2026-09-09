import { Link } from 'react-router-dom'
import { formatarData, formatarDataHora } from '../utils/datas'
import '../styles/evento-organizador.css'

const SELO_STATUS = {
  rascunho: { classe: 'ff-selo', rotulo: 'Rascunho' },
  publicado: { classe: 'ff-selo ff-selo--ok', rotulo: 'Publicado' },
  cancelado: { classe: 'ff-selo ff-selo--perigo', rotulo: 'Cancelado' },
}

// Cartão de um evento na visão do organizador, com as ações dele. O nome abre
// a página pública do evento; rascunho não tem página pública, então abre a
// edição.
export default function CartaoEventoOrganizador({ evento, onExcluir }) {
  const selo = SELO_STATUS[evento.status]
  const destino = evento.status === 'rascunho' ? `/eventos/${evento.id}/editar` : `/eventos/${evento.id}`
  return (
    <article className="ff-card evo-card">
      <div className="evo-corpo">
        <div className="evo-selos">{selo && <span className={selo.classe}>{selo.rotulo}</span>}</div>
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
