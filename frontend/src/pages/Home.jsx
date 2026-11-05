import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import CarrosselEventos from '../components/CarrosselEventos'
import CartaoEventoOrganizador from '../components/CartaoEventoOrganizador'
import ModalExcluirEvento from '../components/ModalExcluirEvento'
import { formatarData, hojeEmBrasilia } from '../utils/datas'
import '../styles/home.css'

const CARROSSEL_MAX = 8

const TIPOS_QUE_COMPETEM = ['competidor', 'competidor_responsavel']

const SELO_INSCRICAO = {
  confirmada: { classe: 'ff-selo ff-selo--ok', rotulo: 'Confirmada' },
  pendente: { classe: 'ff-selo ff-selo--espera', rotulo: 'Pendente' },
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

function contagem(quantidade, singular, plural) {
  return `${quantidade} ${quantidade === 1 ? singular : plural}`
}

export default function Home() {
  const { user, token } = useAuth()
  const ehOrganizador = user?.tipo_conta === 'organizador'
  const compete = TIPOS_QUE_COMPETEM.includes(user?.tipo_conta)
  const [inscricoes, setInscricoes] = useState([])
  const [meusEventos, setMeusEventos] = useState([])
  const [eventos, setEventos] = useState([])
  const [cartel, setCartel] = useState(null)
  const [carregado, setCarregado] = useState(false)
  const [eventoParaExcluir, setEventoParaExcluir] = useState(null)
  const [excluindo, setExcluindo] = useState(false)
  const [toast, setToast] = useState(null)

  // Eventos futuros publicados alimentam o carrossel nos dois estados da Home.
  useEffect(() => {
    let vivo = true
    api
      .listarEventosPublicos({ status: 'ativo' })
      .then((resposta) => vivo && setEventos(resposta.data))
      .catch(() => {})
    return () => {
      vivo = false
    }
  }, [])

  useEffect(() => {
    if (!token || !user) return undefined
    let vivo = true

    // O primeiro bloco é "Meus eventos" para o organizador e "Inscrições
    // ativas" para quem compete ou inscreve atletas.
    // A Home mostra só os eventos ativos do organizador: é tela de trabalho, e
    // o que importa aqui é o que ainda vai acontecer. Rascunho, passado e
    // cancelado ficam nas abas do painel. O recorte por dono é do backend.
    const pessoal = ehOrganizador
      ? api.listarEventos(token, 'ativos').then((lista) => vivo && setMeusEventos(lista))
      : api.minhasInscricoes(token).then((dados) => vivo && setInscricoes(dados))

    pessoal
      .catch(() => {})
      .finally(() => vivo && setCarregado(true))

    // O cartel é derivado das lutas e vem do perfil público do atleta, não do
    // objeto do usuário logado.
    if (compete) {
      api
        .perfilAtleta(user.id)
        .then((resposta) => vivo && setCartel(resposta.data.cartel))
        .catch(() => {})
    }
    return () => {
      vivo = false
    }
  }, [token, user, ehOrganizador, compete])

  useEffect(() => {
    if (!toast) return
    const temporizador = setTimeout(() => setToast(null), 3500)
    return () => clearTimeout(temporizador)
  }, [toast])

  async function confirmarExclusao() {
    setExcluindo(true)
    try {
      await api.excluirEvento(eventoParaExcluir.id, token)
      setMeusEventos((prev) => prev.filter((e) => e.id !== eventoParaExcluir.id))
      setToast({ tipo: 'sucesso', texto: `Evento "${eventoParaExcluir.nome}" excluído.` })
    } catch (erro) {
      setToast({ tipo: 'erro', texto: erro.message })
    } finally {
      setExcluindo(false)
      setEventoParaExcluir(null)
    }
  }

  const proximos = [...eventos]
    .sort((a, b) => (a.data_inicio || '').localeCompare(b.data_inicio || ''))
    .slice(0, CARROSSEL_MAX)

  if (!user) {
    return (
      <div className="home">
        <CarrosselEventos eventos={proximos} />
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

  // A Home mostra só o que vem pela frente; o resto fica em Minhas inscrições.
  const hoje = hojeEmBrasilia()
  const inscricoesAtivas = inscricoes
    .filter((i) => i.status !== 'cancelada' && (i.evento?.data_inicio || '').slice(0, 10) >= hoje)
    .sort((a, b) => a.evento.data_inicio.localeCompare(b.evento.data_inicio))

  return (
    <div className="home">
      {toast && (
        <div className={`ff-toast evo-toast ${toast.tipo === 'sucesso' ? 'ff-toast--ok' : 'ff-toast--perigo'}`}>
          {toast.texto}
        </div>
      )}

      <CarrosselEventos eventos={proximos} />
      <section className="home-saudacao">
        <p className="ff-kicker">Painel</p>
        <h1 className="home-titulo">Olá, {user.name}</h1>
        {compete && cartel && (
          <div className="home-cartel">
            <span className="ff-kicker">Seu cartel</span>
            <span className="ff-cartel home-cartel-placa">
              {cartel.vitorias}-{cartel.derrotas}-{cartel.empates}
            </span>
            <span className="home-cartel-legenda">
              {contagem(cartel.vitorias, 'vitória', 'vitórias')},{' '}
              {contagem(cartel.derrotas, 'derrota', 'derrotas')} e{' '}
              {contagem(cartel.empates, 'empate', 'empates')}
            </span>
          </div>
        )}
      </section>

      {ehOrganizador ? (
        <section className="home-bloco">
          <div className="home-bloco-cab">
            <h2>Meus eventos ativos</h2>
            <div className="home-bloco-acoes">
              <Link to="/dashboard" className="ff-btn ff-btn--secundario">
                Ver todos
              </Link>
              <Link to="/eventos/novo" className="ff-btn ff-btn--primario">
                Criar evento
              </Link>
            </div>
          </div>
          {carregado && meusEventos.length === 0 ? (
            <div className="ff-vazio">
              <p>
                Nenhum evento ativo agora. Rascunhos, encerrados e cancelados estão em{' '}
                <Link to="/dashboard">Meus eventos</Link>, ou <Link to="/eventos/novo">crie um evento</Link>.
              </p>
            </div>
          ) : (
            <div className="home-eventos ff-grade">
              {meusEventos.map((evento) => (
                <CartaoEventoOrganizador key={evento.id} evento={evento} onExcluir={setEventoParaExcluir} />
              ))}
            </div>
          )}
        </section>
      ) : (
        <section className="home-bloco">
          <div className="home-bloco-cab">
            <h2>Inscrições ativas</h2>
            <Link to="/minhas-inscricoes">Ver todas</Link>
          </div>
          {carregado && inscricoesAtivas.length === 0 ? (
            <div className="ff-vazio">
              <p>
                Você não tem inscrições em eventos futuros. <Link to="/mural">Ver o mural</Link>.
              </p>
            </div>
          ) : (
            <ul className="home-lista">
              {inscricoesAtivas.map((inscricao, indice) => {
                const selo = SELO_INSCRICAO[inscricao.status]
                return (
                  <li className={`home-item${indice === 0 ? ' home-item--proximo' : ''}`} key={inscricao.id}>
                    <div>
                      {indice === 0 && <span className="ff-kicker home-item-proximo">Próximo evento</span>}
                      <Link to={`/eventos/${inscricao.evento?.id}`} className="home-item-nome">
                        {inscricao.evento?.nome}
                      </Link>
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

      {eventoParaExcluir && (
        <ModalExcluirEvento
          evento={eventoParaExcluir}
          excluindo={excluindo}
          onVoltar={() => setEventoParaExcluir(null)}
          onConfirmar={confirmarExclusao}
        />
      )}
    </div>
  )
}
