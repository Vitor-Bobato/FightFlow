import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import AcaoInscricao from '../components/AcaoInscricao'
import BotaoVoltar from '../components/BotaoVoltar'
import ModalInscricao from '../components/ModalInscricao'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import { useInscricaoEvento } from '../useInscricaoEvento'
import { formatarData, formatarDataHora, partesData } from '../utils/datas'
import { cartel } from '../utils/formato'
import '../styles/forms.css'
import '../styles/eventos.css'
import '../styles/chaveamento.css'
import '../styles/evento-publico.css'

const MOTIVO_ESPERA = {
  cartel_incompativel: 'Cartel muito distante do grupo',
  sem_par_disponivel: 'Sem par disponível na categoria',
  sozinho_na_categoria: 'Único atleta na categoria',
}

function nomeCurto(nome) {
  return (nome || '').split(' ')[0]
}

function AtletaLink({ atleta }) {
  if (!atleta) return <span className="ff-confronto-nome">a definir</span>
  return (
    <Link to={`/atletas/${atleta.id}`} className="ff-confronto-nome chav-confronto-nome">
      {atleta.nome}
    </Link>
  )
}

export default function EventoPublico() {
  const { id } = useParams()
  const { user, token } = useAuth()
  const inscricao = useInscricaoEvento()
  const [evento, setEvento] = useState(null)
  const [erro, setErro] = useState(null)

  useEffect(() => {
    let vivo = true
    api
      .eventoPublico(id)
      .then((resposta) => vivo && setEvento(resposta.data))
      .catch((e) => {
        if (vivo) setErro({ id, msg: e.status === 404 ? 'Evento não encontrado.' : e.message })
      })
    return () => {
      vivo = false
    }
  }, [id])

  const erroAtual = erro?.id === id ? erro.msg : null
  const carregando = !erroAtual && String(evento?.id) !== String(id)

  if (carregando) {
    return (
      <div className="evp-pagina">
        <p className="chav-carregando">
          <span className="ff-spinner" aria-hidden="true" /> Carregando…
        </p>
      </div>
    )
  }

  if (erroAtual) {
    return (
      <div className="evp-pagina">
        <div className="ff-vazio">
          <p>{erroAtual}</p>
          <Link to="/mural" className="ff-btn ff-btn--secundario">
            Ver o mural
          </Link>
        </div>
      </div>
    )
  }

  const data = partesData(evento.data_inicio)
  const chaveamento = evento.chaveamento
  const chaveamentoProcessando = evento.chaveamento_status === 'processando'

  return (
    <div className="evp-pagina">
      {inscricao.toast && (
        <div role="status" className={`ff-toast ff-toast--flutuante ${inscricao.toast.tipo === 'sucesso' ? 'ff-toast--ok' : 'ff-toast--perigo'}`}>
          {inscricao.toast.texto}
        </div>
      )}

      <BotaoVoltar para="/mural" />

      <header className="evp-cabecalho">
        {data && (
          <div className="evp-data">
            <span className="ff-num evp-data-dia">{data.dia}</span>
            <span className="evp-data-mes">{data.mes}</span>
            <span className="evp-data-ano">{data.ano}</span>
          </div>
        )}
        <div>
          <div className="evp-selos">
            <span
              className={
                evento.inscricoes_abertas
                  ? 'ff-selo ff-selo--ok ff-selo--forte'
                  : 'ff-selo ff-selo--forte'
              }
            >
              {evento.inscricoes_abertas ? 'Inscrições abertas' : 'Inscrições encerradas'}
            </span>
            {evento.encerrado && <span className="ff-selo ff-selo--encerrado">Encerrado</span>}
          </div>
          <h1>{evento.nome}</h1>
          {evento.descricao && <p className="evp-desc">{evento.descricao}</p>}
          <AcaoInscricao
            evento={evento}
            token={token}
            podeInscrever={inscricao.podeInscrever}
            onInscrever={inscricao.setEventoInscricao}
            className="evp-acoes"
          />
        </div>
      </header>

      <div className="ff-layout ff-layout--trilha-esq evp-layout">
        <aside className="evp-trilha">
          <section className="evp-bloco">
            <h2>Sobre o evento</h2>
            <dl className="evp-dados">
              <div>
                <dt>Data</dt>
                <dd>{formatarData(evento.data_inicio)}</dd>
              </div>
              <div>
                <dt>Local</dt>
                <dd>{evento.local}</dd>
              </div>
              <div>
                <dt>Organização</dt>
                <dd>{evento.organizador_nome}</dd>
              </div>
              <div>
                <dt>Inscrição</dt>
                <dd>
                  {evento.taxa_inscricao ? `R$ ${Number(evento.taxa_inscricao).toFixed(2)}` : 'Gratuita'}
                  {evento.limite_vagas ? ` · ${evento.limite_vagas} vagas` : ''}
                </dd>
              </div>
              <div>
                <dt>Janela de inscrições</dt>
                <dd>
                  {formatarDataHora(evento.inscricoes_inicio)} até {formatarDataHora(evento.inscricoes_fim)}
                </dd>
              </div>
              {evento.modalidades.length > 0 && (
                <div>
                  <dt>Modalidades</dt>
                  <dd>{evento.modalidades.map((m) => m.nome).join(', ')}</dd>
                </div>
              )}
              {evento.categorias_peso.length > 0 && (
                <div>
                  <dt>Categorias de peso</dt>
                  <dd>{evento.categorias_peso.map((c) => c.nome).join(', ')}</dd>
                </div>
              )}
            </dl>

            {(evento.telefone_evento || evento.email_evento || evento.redes_sociais_evento) && (
              <div className="evp-contato">
                <h3 className="ff-kicker">Contato do evento</h3>
                <ul>
                  {evento.telefone_evento && <li>Telefone: {evento.telefone_evento}</li>}
                  {evento.email_evento && (
                    <li>
                      E-mail: <a href={`mailto:${evento.email_evento}`}>{evento.email_evento}</a>
                    </li>
                  )}
                  {evento.redes_sociais_evento && (
                    <li>
                      Redes:{' '}
                      <a href={evento.redes_sociais_evento} target="_blank" rel="noreferrer">
                        {evento.redes_sociais_evento}
                      </a>
                    </li>
                  )}
                </ul>
              </div>
            )}
          </section>
        </aside>

        <div className="evp-conteudo">
          <section className="evp-bloco">
            <h2>Card de lutas</h2>

            {!chaveamento && (
              <div className="ff-vazio">
                <p>
                  {chaveamentoProcessando
                    ? 'O chaveamento deste evento está sendo gerado.'
                    : 'O chaveamento deste evento ainda não foi divulgado.'}
                </p>
              </div>
            )}

            {chaveamento && chaveamento.lutas.length === 0 && (
              <div className="ff-vazio">
                <p>Nenhuma luta confirmada ainda. As lutas aparecem aqui conforme o organizador confirma cada uma.</p>
              </div>
            )}

            {chaveamento && chaveamento.lutas.length > 0 && (
              <>
                <p className="evp-chav-nota">
                  {evento.ja_ocorreu
                    ? 'Evento encerrado. Cada luta traz o resultado.'
                    : 'Lutas confirmadas pelo organizador. Os resultados aparecem depois que o evento acontece.'}
                </p>

                <div className="evp-lutas">
                  {chaveamento.lutas.map((luta, indice) => {
                    const casada = luta.origem === 'casada'
                    const venceuA = luta.resultado === 'atleta_a'
                    const venceuB = luta.resultado === 'atleta_b'
                    return (
                      <article className="ff-card chav-luta" key={luta.id}>
                        <div className="chav-luta-topo">
                          <span className={casada ? 'ff-origem ff-origem--casada' : 'ff-origem'}>
                            {casada ? 'Casada' : 'Algoritmo'}
                          </span>
                          <span className="chav-luta-num">#{indice + 1}</span>
                        </div>

                        <div className="ff-confronto">
                          <div className="chav-confronto-lado">
                            <AtletaLink atleta={luta.atleta_a} />
                            <span className="ff-cartel">{cartel(luta.atleta_a)}</span>
                          </div>
                          <span className="ff-vs">vs</span>
                          <div className="chav-confronto-lado chav-confronto-lado--b">
                            <AtletaLink atleta={luta.atleta_b} />
                            <span className="ff-cartel">{cartel(luta.atleta_b)}</span>
                          </div>
                        </div>

                        <p className="chav-luta-meta">
                          {[luta.modalidade?.nome, luta.categoria_peso?.nome].filter(Boolean).join(' · ')}
                        </p>

                        {(venceuA || venceuB) && (
                          <p className="evp-resultado">
                            Venceu{' '}
                            <strong>
                              {nomeCurto(venceuA ? luta.atleta_a?.nome : luta.atleta_b?.nome)}
                            </strong>
                          </p>
                        )}
                        {luta.resultado === 'empate' && <p className="evp-resultado">Empate</p>}
                      </article>
                    )
                  })}
                </div>

                {chaveamento.lista_espera.length > 0 && (
                  <div className="evp-espera">
                    <h3 className="ff-kicker">Lista de espera</h3>
                    <ul>
                      {chaveamento.lista_espera.map((item, indice) => (
                        <li key={item.atleta?.id ?? indice}>
                          <AtletaLink atleta={item.atleta} />
                          <span className="ff-chip">{MOTIVO_ESPERA[item.motivo] || item.motivo}</span>
                          {item.categoria_peso?.nome && (
                            <span className="evp-espera-cat">{item.categoria_peso.nome}</span>
                          )}
                        </li>
                      ))}
                    </ul>
                  </div>
                )}
              </>
            )}
          </section>
        </div>
      </div>

      {inscricao.eventoInscricao && (
        <ModalInscricao
          evento={inscricao.eventoInscricao}
          user={user}
          token={token}
          atletasVinculados={inscricao.atletasVinculados}
          onFechar={() => inscricao.setEventoInscricao(null)}
          onSucesso={inscricao.aoConcluirInscricao}
        />
      )}
    </div>
  )
}
