import { useEffect, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import CartaoEventoOrganizador from '../components/CartaoEventoOrganizador'
import ModalExcluirEvento from '../components/ModalExcluirEvento'
import '../styles/dashboard.css'

// As quatro vistas do painel, na ordem em que o organizador precisa delas. Os
// nomes das chaves são os que o backend valida em `?vista=`. Juntas cobrem
// todos os eventos dele sem se sobrepor, então nenhum evento fica sem aba.
const VISTAS = [
  { chave: 'ativos', rotulo: 'Ativos', vazio: 'Nenhum evento ativo. Os que já aconteceram estão na aba "Encerrados".' },
  { chave: 'rascunhos', rotulo: 'Rascunhos', vazio: 'Nenhum rascunho. Rascunho não aparece no mural nem aceita inscrição.' },
  { chave: 'passados', rotulo: 'Encerrados', vazio: 'Nenhum evento seu já aconteceu.' },
  {
    chave: 'cancelados',
    rotulo: 'Cancelados',
    vazio: 'Nenhum evento cancelado.',
    nota: 'Evento cancelado fica aqui por 30 dias e depois é apagado em definitivo. Para desfazer, edite o evento e volte o status para publicado.',
  },
]

export default function Dashboard() {
  const { token } = useAuth()
  const location = useLocation()
  const [vista, setVista] = useState('ativos')
  // Resposta e vista andam no mesmo estado para "carregando" ser derivado, e
  // não um setState solto dentro do efeito: enquanto a vista pedida não for a
  // vista que respondeu, a tela está carregando. Trocar de aba volta ao estado
  // de carregamento sozinho, sem limpar nada à mão.
  const [resultado, setResultado] = useState({ vista: null, eventos: [], erro: '' })
  const [eventoParaExcluir, setEventoParaExcluir] = useState(null)
  const [excluindo, setExcluindo] = useState(false)
  const [toast, setToast] = useState(
    location.state?.mensagem ? { tipo: 'sucesso', texto: location.state.mensagem } : null,
  )

  // O recorte por organizador e por vista é do backend: a tela pede uma vista
  // por vez e mostra o que vier.
  useEffect(() => {
    let vivo = true

    api
      .listarEventos(token, vista)
      .then((lista) => {
        if (vivo) setResultado({ vista, eventos: lista, erro: '' })
      })
      .catch((erro) => {
        if (vivo) setResultado({ vista, eventos: [], erro: erro.message })
      })

    return () => {
      vivo = false
    }
  }, [token, vista])

  const carregando = resultado.vista !== vista
  const eventos = carregando ? [] : resultado.eventos
  const erroCarregamento = carregando ? '' : resultado.erro

  useEffect(() => {
    if (!toast) return
    const temporizador = setTimeout(() => setToast(null), 3500)
    return () => clearTimeout(temporizador)
  }, [toast])

  async function confirmarExclusao() {
    setExcluindo(true)
    try {
      await api.excluirEvento(eventoParaExcluir.id, token)
      setResultado((prev) => ({
        ...prev,
        eventos: prev.eventos.filter((e) => e.id !== eventoParaExcluir.id),
      }))
      setToast({ tipo: 'sucesso', texto: `Evento "${eventoParaExcluir.nome}" excluído.` })
    } catch (erro) {
      setToast({ tipo: 'erro', texto: erro.message })
    } finally {
      setExcluindo(false)
      setEventoParaExcluir(null)
    }
  }

  const atual = VISTAS.find((v) => v.chave === vista)
  const semNada = !carregando && !erroCarregamento && eventos.length === 0

  return (
    <div className="dash-pagina">
      {toast && (
        <div role="status" className={`ff-toast evo-toast ${toast.tipo === 'sucesso' ? 'ff-toast--ok' : 'ff-toast--perigo'}`}>
          {toast.texto}
        </div>
      )}

      <div className="dash-cabecalho">
        <h1>Meus eventos</h1>
        <Link to="/eventos/novo" className="ff-btn ff-btn--primario">
          Criar evento
        </Link>
      </div>

      {/* A faixa rola na horizontal no celular: o segmentado do tema não quebra
          linha, e quatro rótulos em caixa alta não cabem em 390px. */}
      <div className="dash-vistas">
        <div className="ff-seg" role="group" aria-label="Situação dos eventos">
          {VISTAS.map((v) => (
            <button
              key={v.chave}
              type="button"
              aria-pressed={vista === v.chave}
              onClick={() => setVista(v.chave)}
            >
              {v.rotulo}
            </button>
          ))}
        </div>
      </div>

      {atual.nota && !carregando && !erroCarregamento && eventos.length > 0 && (
        <p className="dash-nota">{atual.nota}</p>
      )}

      {carregando && (
        <p className="dash-carregando">
          <span className="ff-spinner" aria-hidden="true" /> Carregando…
        </p>
      )}
      {erroCarregamento && <div className="ff-erro">{erroCarregamento}</div>}

      {semNada && (
        <div className="ff-vazio">
          <p>{atual.vazio}</p>
          {vista === 'ativos' && (
            <Link to="/eventos/novo" className="ff-btn ff-btn--primario">
              Criar evento
            </Link>
          )}
        </div>
      )}

      {!carregando && !erroCarregamento && eventos.length > 0 && (
        <div className="dash-lista ff-grade">
          {eventos.map((evento) => (
            <CartaoEventoOrganizador key={evento.id} evento={evento} onExcluir={setEventoParaExcluir} />
          ))}
        </div>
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
