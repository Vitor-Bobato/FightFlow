import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import { formatarData, partesData } from '../utils/datas'
import '../styles/home.css'

const TIPOS_QUE_COMPETEM = ['competidor', 'competidor_responsavel']

const SELO_INSCRICAO = {
  confirmada: { classe: 'ff-selo ff-selo--ok', rotulo: 'Confirmada' },
  pendente: { classe: 'ff-selo ff-selo--espera', rotulo: 'Pendente' },
}

const SELO_EVENTO = {
  rascunho: { classe: 'ff-selo', rotulo: 'Rascunho' },
  publicado: { classe: 'ff-selo ff-selo--ok', rotulo: 'Publicado' },
  cancelado: { classe: 'ff-selo ff-selo--perigo', rotulo: 'Cancelado' },
}

const PASSOS = [
  {
    titulo: 'Publica o evento',
    texto: 'O organizador cria o evento no mural, com modalidades, categorias de peso e a janela de inscrições.',
  },
  {
    titulo: 'Atletas se inscrevem',
    texto: 'Cada competidor escolhe a categoria certa e aceita o termo de aptidão. O responsável inscreve os atletas vinculados.',
  },
  {
    titulo: 'O chaveamento é montado',
    texto: 'O sistema pareia as lutas por categoria de peso e cartel, e o organizador confirma cada confronto.',
  },
]

export default function Home() {
  const { user, token } = useAuth()

  const ehOrganizador = user?.tipo_conta === 'organizador'
  const compete = TIPOS_QUE_COMPETEM.includes(user?.tipo_conta)

  const [inscricoes, setInscricoes] = useState([])
  const [meusEventos, setMeusEventos] = useState([])
  const [eventos, setEventos] = useState([])
  const [cartel, setCartel] = useState(null)
  const [carregado, setCarregado] = useState({ pessoal: false, eventos: false })

  useEffect(() => {
    if (!token || !user) return undefined
    let vivo = true

    // O organizador não se inscreve em evento, ele cria. O primeiro bloco da
    // Home é "Meus eventos" para ele e "Inscrições ativas" para os demais.
    const pessoal = ehOrganizador
      ? api
          .listarEventos(token)
          .then((todos) => vivo && setMeusEventos(todos.filter((e) => e.organizador?.id === user.id)))
      : api.minhasInscricoes(token).then((dados) => vivo && setInscricoes(dados))

    pessoal
      .catch(() => {})
      .finally(() => vivo && setCarregado((c) => ({ ...c, pessoal: true })))

    // O cartel não vem mais no usuário logado: é derivado das lutas do
    // FightFlow (RF08) e servido pelo perfil público do atleta.
    if (compete) {
      api
        .perfilAtleta(user.id)
        .then((resposta) => vivo && setCartel(resposta.data.cartel))
        .catch(() => {})
    }

    api
      .listarEventosPublicos({ status: 'ativo' })
      .then((resposta) => vivo && setEventos(resposta.data))
      .catch(() => {})
      .finally(() => vivo && setCarregado((c) => ({ ...c, eventos: true })))

    return () => {
      vivo = false
    }
  }, [token, user, ehOrganizador, compete])

  if (!user) {
    return (
      <div className="home">
        <section className="home-hero">
          <p className="ff-kicker">Gestão e matchmaking para eventos de luta</p>
          <h1 className="home-titulo">
            Chaveamento justo,<br />sem planilha.
          </h1>
          <p className="home-sub">
            O FightFlow monta os confrontos de eventos amadores de Muay Thai, Kickboxing e Boxe
            automaticamente, por categoria de peso e cartel. Gratuito para atletas e organizadores.
          </p>
          <div className="home-acoes">
            <Link to="/mural" className="ff-btn ff-btn--secundario">
              Ver o mural
            </Link>
            <Link to="/cadastro" className="ff-btn ff-btn--primario">
              Criar conta
            </Link>
          </div>
        </section>

        <section className="home-bloco">
          <p className="ff-kicker">Como funciona</p>
          <ol className="home-passos-lista">
            {PASSOS.map((passo, indice) => (
              <li className="home-passo" key={passo.titulo}>
                <span className="home-passo-num ff-num">{indice + 1}</span>
                <h3>{passo.titulo}</h3>
                <p>{passo.texto}</p>
              </li>
            ))}
          </ol>
        </section>
      </div>
    )
  }

  const inscricoesAtivas = inscricoes.filter((i) => i.status !== 'cancelada')
  const eventosAbertos = eventos.filter((e) => e.inscricoes_abertas).slice(0, 4)

  return (
    <div className="home">
      <section className="home-saudacao">
        <p className="ff-kicker">Painel</p>
        <h1 className="home-titulo">Olá, {user.name}</h1>
        {compete && cartel && (
          <p className="home-cartel">
            <span className="ff-kicker">Cartel</span>
            <span className="ff-num home-cartel-num">
              {cartel.vitorias}-{cartel.derrotas}
            </span>
          </p>
        )}
      </section>

      {ehOrganizador ? (
        <section className="home-bloco">
          <div className="home-bloco-cab">
            <h2>Meus eventos</h2>
            <Link to="/dashboard">Ver todos</Link>
          </div>
          {carregado.pessoal && meusEventos.length === 0 ? (
            <div className="ff-vazio">
              <p>
                Você ainda não criou eventos. <Link to="/eventos/novo">Criar evento</Link>.
              </p>
            </div>
          ) : (
            <ul className="home-lista">
              {meusEventos.slice(0, 5).map((evento) => {
                const selo = SELO_EVENTO[evento.status]
                return (
                  <li className="home-item" key={evento.id}>
                    <div>
                      <strong>{evento.nome}</strong>
                      <span className="home-item-meta">
                        {evento.local} · {formatarData(evento.data_inicio)}
                      </span>
                    </div>
                    {selo && <span className={selo.classe}>{selo.rotulo}</span>}
                  </li>
                )
              })}
            </ul>
          )}
        </section>
      ) : (
        <section className="home-bloco">
          <div className="home-bloco-cab">
            <h2>Inscrições ativas</h2>
            <Link to="/minhas-inscricoes">Ver todas</Link>
          </div>
          {carregado.pessoal && inscricoesAtivas.length === 0 ? (
            <div className="ff-vazio">
              <p>
                Você não tem inscrições ativas. <Link to="/mural">Ver o mural</Link>.
              </p>
            </div>
          ) : (
            <ul className="home-lista">
              {inscricoesAtivas.map((inscricao) => {
                const selo = SELO_INSCRICAO[inscricao.status]
                return (
                  <li className="home-item" key={inscricao.id}>
                    <div>
                      <strong>{inscricao.evento?.nome}</strong>
                      <span className="home-item-meta">
                        {inscricao.modalidade?.nome} · {inscricao.categoria_peso?.nome} ·{' '}
                        {formatarData(inscricao.evento?.data_inicio)}
                      </span>
                    </div>
                    {selo && <span className={selo.classe}>{selo.rotulo}</span>}
                  </li>
                )
              })}
            </ul>
          )}
        </section>
      )}

      <section className="home-bloco">
        <div className="home-bloco-cab">
          <h2>Eventos abertos</h2>
          <Link to="/mural">Ver o mural</Link>
        </div>
        {carregado.eventos && eventosAbertos.length === 0 ? (
          <div className="ff-vazio">
            <p>Nenhum evento com inscrições abertas agora.</p>
          </div>
        ) : (
          <ul className="home-trilha">
            {eventosAbertos.map((evento) => {
              const data = partesData(evento.data_inicio)
              return (
                <li key={evento.id}>
                  <Link to="/mural" className="home-trilha-item">
                    {data && (
                      <span className="home-trilha-data">
                        <span className="ff-num home-trilha-dia">{data.dia}</span>
                        <span className="home-trilha-mes">{data.mes}</span>
                      </span>
                    )}
                    <span>
                      <span className="home-trilha-nome">{evento.nome}</span>
                      <span className="home-trilha-sub">
                        {evento.local}
                        {evento.modalidades?.length > 0 &&
                          ` · ${evento.modalidades.map((m) => m.nome).join(', ')}`}
                      </span>
                    </span>
                  </Link>
                </li>
              )
            })}
          </ul>
        )}
      </section>
    </div>
  )
}
