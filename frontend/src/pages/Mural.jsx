import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import BotaoVoltar from '../components/BotaoVoltar'
import ModalInscricao from '../components/ModalInscricao'
import { partesData } from '../utils/datas'
import '../styles/forms.css'
import '../styles/eventos.css'
import '../styles/mural.css'

const TIPOS_QUE_COMPETEM = ['competidor', 'competidor_responsavel']
const TIPOS_COM_ATLETAS = ['responsavel', 'competidor_responsavel']

export default function Mural() {
  const { user, token } = useAuth()
  const [eventos, setEventos] = useState([])
  const [modalidades, setModalidades] = useState([])
  const [carregando, setCarregando] = useState(true)
  const [erro, setErro] = useState('')
  const [filtros, setFiltros] = useState({ modalidade_id: '', data: '', status: 'ativo' })
  const [eventoInscricao, setEventoInscricao] = useState(null)
  const [toast, setToast] = useState(null)
  const [atletasVinculados, setAtletasVinculados] = useState([])

  const compete = user && TIPOS_QUE_COMPETEM.includes(user.tipo_conta)
  const gerenciaAtletas = user && TIPOS_COM_ATLETAS.includes(user.tipo_conta)
  const podeInscrever = compete || (gerenciaAtletas && atletasVinculados.length > 0)

  useEffect(() => {
    api.listarModalidades().then(setModalidades).catch(() => setModalidades([]))
  }, [])

  useEffect(() => {
    if (token && TIPOS_COM_ATLETAS.includes(user?.tipo_conta)) {
      api.atletasVinculados(token).then(setAtletasVinculados).catch(() => setAtletasVinculados([]))
    }
  }, [token, user?.tipo_conta])

  useEffect(() => {
    api
      .listarEventosPublicos(filtros)
      .then((resposta) => setEventos(resposta.data))
      .catch((erro) => setErro(erro.message))
      .finally(() => setCarregando(false))
  }, [filtros])

  useEffect(() => {
    if (!toast) return
    const temporizador = setTimeout(() => setToast(null), 3500)
    return () => clearTimeout(temporizador)
  }, [toast])

  function atualizarFiltro(nome, valor) {
    setFiltros((prev) => ({ ...prev, [nome]: valor }))
  }

  function aoConcluirInscricao(inscricao) {
    setEventoInscricao(null)
    setToast({
      tipo: 'sucesso',
      texto:
        inscricao.status === 'confirmada'
          ? 'Inscrição confirmada!'
          : 'Inscrição registrada. Aguardando o organizador confirmar o pagamento.',
    })
  }

  return (
    <div className="mural-pagina">
      {toast && (
        <div className={`ff-toast mural-toast ${toast.tipo === 'sucesso' ? 'ff-toast--ok' : 'ff-toast--perigo'}`}>
          {toast.texto}
        </div>
      )}

      <BotaoVoltar para="/" />

      <div className="mural-cabecalho">
        <h1>Mural de eventos</h1>
        {(compete || gerenciaAtletas) && (
          <Link to="/minhas-inscricoes" className="ff-btn ff-btn--secundario">
            Minhas inscrições
          </Link>
        )}
      </div>

      <div className="ff-layout ff-layout--trilha-esq">
        <aside className="mural-trilha ff-trilha-fixa">
          <h2 className="ff-kicker mural-trilha-titulo">Filtros</h2>
          <div className="ff-filtros">
            <div className="ff-field">
              <label htmlFor="filtro-modalidade">Modalidade</label>
              <select
                id="filtro-modalidade"
                value={filtros.modalidade_id}
                onChange={(e) => atualizarFiltro('modalidade_id', e.target.value)}
              >
                <option value="">Todas</option>
                {modalidades.map((modalidade) => (
                  <option key={modalidade.id} value={modalidade.id}>
                    {modalidade.nome}
                  </option>
                ))}
              </select>
            </div>

            <div className="ff-field">
              <label htmlFor="filtro-data">A partir de</label>
              <input
                id="filtro-data"
                type="date"
                value={filtros.data}
                onChange={(e) => atualizarFiltro('data', e.target.value)}
              />
            </div>

            <div className="ff-field">
              <label htmlFor="filtro-status">Status</label>
              <select
                id="filtro-status"
                value={filtros.status}
                onChange={(e) => atualizarFiltro('status', e.target.value)}
              >
                <option value="ativo">Ativos</option>
                <option value="encerrado">Encerrados</option>
              </select>
            </div>
          </div>
        </aside>

        <div className="mural-conteudo">
          {carregando && (
            <p className="mural-carregando">
              <span className="ff-spinner" aria-hidden="true" /> Carregando...
            </p>
          )}
          {erro && <div className="ff-erro">{erro}</div>}

          {!carregando && !erro && eventos.length === 0 && (
            <div className="ff-vazio">
              <p>Nenhum evento encontrado.</p>
            </div>
          )}

          <div className="mural-lista ff-grade">
            {eventos.map((evento) => {
              const data = partesData(evento.data_inicio)
              // Com inscrições abertas mostra o botão para todo mundo que pode se
              // inscrever (ou o login); fechadas, só o aviso para quem poderia.
              const mostrarAcoes = evento.inscricoes_abertas
                ? !token || podeInscrever
                : token && podeInscrever
              return (
                <article className="ff-card mural-card" key={evento.id}>
                  <Link to={`/eventos/${evento.id}`} className="mural-card-link">
                    {data && (
                      <div className="mural-data">
                        <span className="ff-num mural-data-dia">{data.dia}</span>
                        <span className="mural-data-mes">{data.mes}</span>
                        <span className="mural-data-ano">{data.ano}</span>
                      </div>
                    )}

                    <div className="mural-corpo">
                      <div className="mural-selos">
                        {/* "Encerrado" vem primeiro por ser o fato mais forte do
                            evento, e por ser o selo mais curto: à frente, ele
                            equilibra a quebra de linha dos outros dois. */}
                        {evento.encerrado && <span className="ff-selo ff-selo--encerrado">Encerrado</span>}
                        <span
                          className={
                            evento.inscricoes_abertas
                              ? 'ff-selo ff-selo--ok ff-selo--forte'
                              : 'ff-selo ff-selo--forte'
                          }
                        >
                          {evento.inscricoes_abertas ? 'Inscrições abertas' : 'Inscrições encerradas'}
                        </span>
                        <span
                          className={
                            evento.chaveamento_publicado
                              ? 'ff-selo ff-selo--ok ff-selo--forte'
                              : 'ff-selo ff-selo--forte'
                          }
                        >
                          {evento.chaveamento_publicado
                            ? 'Card de lutas divulgado'
                            : 'Card de lutas não divulgado'}
                        </span>
                      </div>

                      <h3>{evento.nome}</h3>
                      {evento.descricao && <p className="mural-desc">{evento.descricao}</p>}

                      <div className="mural-meta">
                        <span>{evento.local}</span>
                        <span>Organizador: {evento.organizador_nome}</span>
                        {evento.modalidades.length > 0 && (
                          <span>Modalidades: {evento.modalidades.map((modalidade) => modalidade.nome).join(', ')}</span>
                        )}
                        {evento.telefone_evento && <span>Telefone: {evento.telefone_evento}</span>}
                        {evento.email_evento && <span>E-mail: {evento.email_evento}</span>}
                        {evento.redes_sociais_evento && (
                          <span>Redes sociais: {evento.redes_sociais_evento}</span>
                        )}
                      </div>
                    </div>
                  </Link>

                  {mostrarAcoes && (
                    <div className="mural-acoes">
                      {evento.inscricoes_abertas ? (
                        !token ? (
                          <Link to="/login" className="ff-btn ff-btn--primario">
                            Inscrever-se
                          </Link>
                        ) : (
                          <button
                            type="button"
                            className="ff-btn ff-btn--primario"
                            onClick={() => setEventoInscricao(evento)}
                          >
                            Inscrever-se
                          </button>
                        )
                      ) : (
                        <button type="button" className="ff-btn ff-btn--secundario" disabled>
                          Inscrições encerradas
                        </button>
                      )}
                    </div>
                  )}
                </article>
              )
            })}
          </div>
        </div>
      </div>

      {eventoInscricao && (
        <ModalInscricao
          evento={eventoInscricao}
          user={user}
          token={token}
          atletasVinculados={atletasVinculados}
          onFechar={() => setEventoInscricao(null)}
          onSucesso={aoConcluirInscricao}
        />
      )}
    </div>
  )
}
