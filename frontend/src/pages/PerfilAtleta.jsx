import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import BotaoVoltar from '../components/BotaoVoltar'
import HistoricoEventos from '../components/HistoricoEventos'
import { api } from '../services/api'
import '../styles/perfil-atleta.css'

const ROTULO_CONTA = {
  competidor: 'Competidor',
  competidor_responsavel: 'Competidor + Responsável',
}

export default function PerfilAtleta() {
  const { id } = useParams()
  const [atleta, setAtleta] = useState(null)
  const [erro, setErro] = useState(null)

  useEffect(() => {
    let vivo = true
    api
      .perfilAtleta(id)
      .then((resposta) => vivo && setAtleta(resposta.data))
      .catch((e) => {
        if (vivo) setErro({ id, msg: e.status === 404 ? 'Atleta não encontrado.' : e.message })
      })
    return () => {
      vivo = false
    }
  }, [id])

  const erroAtual = erro?.id === id ? erro.msg : null
  const carregando = !erroAtual && String(atleta?.id) !== String(id)

  if (carregando) {
    return (
      <div className="perfil-pagina">
        <p className="perfil-carregando">
          <span className="ff-spinner" aria-hidden="true" /> Carregando...
        </p>
      </div>
    )
  }

  if (erroAtual) {
    return (
      <div className="perfil-pagina">
        <div className="ff-vazio">
          <p>{erroAtual}</p>
          <Link to="/mural" className="ff-btn ff-btn--secundario">
            Ver o mural
          </Link>
        </div>
      </div>
    )
  }

  const { nome, tipo_conta, cartel, eventos } = atleta

  return (
    <div className="perfil-pagina">
      <BotaoVoltar para="/mural" />

      <header className="perfil-cabecalho">
        <p className="ff-kicker">{ROTULO_CONTA[tipo_conta] || 'Atleta'}</p>
        <h1>{nome}</h1>
      </header>

      <div className="ff-layout ff-layout--trilha-esq">
        <aside className="perfil-trilha ff-trilha-fixa">
          <div className="ff-painel perfil-cartel">
            <h2 className="ff-kicker ff-painel-titulo">Cartel</h2>
            <span className="ff-cartel perfil-cartel-placa">
              {cartel.vitorias}-{cartel.derrotas}-{cartel.empates}
            </span>
            <dl className="perfil-cartel-detalhe">
              <div>
                <dd className="ff-num">{cartel.vitorias}</dd>
                <dt className="ff-kicker">Vitórias</dt>
              </div>
              <div>
                <dd className="ff-num">{cartel.derrotas}</dd>
                <dt className="ff-kicker">Derrotas</dt>
              </div>
              <div>
                <dd className="ff-num">{cartel.empates}</dd>
                <dt className="ff-kicker">Empates</dt>
              </div>
            </dl>
            <p className="ff-ajuda">Conta só as lutas registradas no FightFlow, não a carreira inteira do atleta.</p>
          </div>
        </aside>

        <section className="perfil-historico">
          <div className="perfil-secao-titulo">
            <h2>Histórico</h2>
          </div>

          <HistoricoEventos
            eventos={eventos}
            vazio={
              <>
                Aqui aparecem o cartel e as lutas deste atleta no FightFlow. O perfil fica vazio até
                a primeira luta com resultado registrado, <strong>depois que o evento acontece</strong>.
              </>
            }
          />
        </section>
      </div>
    </div>
  )
}
