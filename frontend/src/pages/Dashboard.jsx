import { useEffect, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import CartaoEventoOrganizador from '../components/CartaoEventoOrganizador'
import ModalExcluirEvento from '../components/ModalExcluirEvento'
import '../styles/dashboard.css'

export default function Dashboard() {
  const { user, token } = useAuth()
  const location = useLocation()
  const [eventos, setEventos] = useState([])
  const [carregando, setCarregando] = useState(true)
  const [erroCarregamento, setErroCarregamento] = useState('')
  const [eventoParaExcluir, setEventoParaExcluir] = useState(null)
  const [excluindo, setExcluindo] = useState(false)
  const [toast, setToast] = useState(
    location.state?.mensagem ? { tipo: 'sucesso', texto: location.state.mensagem } : null,
  )

  function carregarEventos() {
    api
      .listarEventos(token)
      .then((todos) => {
        setEventos(todos.filter((evento) => evento.organizador.id === user.id))
      })
      .catch((erro) => setErroCarregamento(erro.message))
      .finally(() => setCarregando(false))
  }

  useEffect(() => {
    carregarEventos()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  useEffect(() => {
    if (!toast) return
    const temporizador = setTimeout(() => setToast(null), 3500)
    return () => clearTimeout(temporizador)
  }, [toast])

  async function confirmarExclusao() {
    setExcluindo(true)
    try {
      await api.excluirEvento(eventoParaExcluir.id, token)
      setEventos((prev) => prev.filter((e) => e.id !== eventoParaExcluir.id))
      setToast({ tipo: 'sucesso', texto: `Evento "${eventoParaExcluir.nome}" excluído.` })
    } catch (erro) {
      setToast({ tipo: 'erro', texto: erro.message })
    } finally {
      setExcluindo(false)
      setEventoParaExcluir(null)
    }
  }

  return (
    <div className="dash-pagina">
      {toast && (
        <div className={`ff-toast evo-toast ${toast.tipo === 'sucesso' ? 'ff-toast--ok' : 'ff-toast--perigo'}`}>
          {toast.texto}
        </div>
      )}

      <div className="dash-cabecalho">
        <h1>Meus eventos</h1>
        <Link to="/eventos/novo" className="ff-btn ff-btn--primario">
          Criar evento
        </Link>
      </div>

      {carregando && (
        <p className="dash-carregando">
          <span className="ff-spinner" aria-hidden="true" /> Carregando...
        </p>
      )}
      {erroCarregamento && <div className="ff-erro">{erroCarregamento}</div>}

      {!carregando && !erroCarregamento && eventos.length === 0 && (
        <div className="ff-vazio">
          <p>Você ainda não criou nenhum evento.</p>
          <Link to="/eventos/novo" className="ff-btn ff-btn--primario">
            Criar evento
          </Link>
        </div>
      )}

      <div className="dash-lista ff-grade">
        {eventos.map((evento) => (
          <CartaoEventoOrganizador key={evento.id} evento={evento} onExcluir={setEventoParaExcluir} />
        ))}
      </div>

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
